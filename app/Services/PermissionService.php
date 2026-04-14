<?php

class PermissionService
{
    private $profile;
    private $livreProfile;

    public function __construct()
    {
        $this->profile = new Profile();
        $this->livreProfile = new LivreProfile();
    }

    /**
     * Vérifie si un utilisateur peut voir un livre
     * @param int $userId ID de l'utilisateur
     * @param int $livreId ID du livre
     * @return bool
     */
    public function canViewBook(int $userId, int $livreId): bool
    {
        $utilisateur = (new Utilisateur())->find($userId);
        if (!$utilisateur || !$utilisateur['profile_id']) {
            return false;
        }

        // Vérifier la permission de visibilité
        if (!$this->profile->hasPermission($utilisateur['profile_id'], 'visiblite')) {
            return false;
        }

        // Vérifier que le profil a accès au livre
        return $this->livreProfile->isAccessible($livreId, $utilisateur['profile_id']);
    }

    /**
     * Vérifie si un utilisateur peut emprunter un livre physique
     * @param int $userId ID de l'utilisateur
     * @param int $livreId ID du livre
     * @return bool
     */
    public function canBorrowBook(int $userId, int $livreId): bool
    {
        $utilisateur = (new Utilisateur())->find($userId);
        if (!$utilisateur || !$utilisateur['profile_id']) {
            return false;
        }

        $livre = (new Livre())->find($livreId);
        if (!$livre || $livre['est_numerique']) {
            return false; // Peut pas emprunter un ebook
        }

        // Vérifier les permissions
        if (!$this->profile->hasPermission($utilisateur['profile_id'], 'emprunt')) {
            return false;
        }

        // Vérifier l'accès au livre
        return $this->livreProfile->isAccessible($livreId, $utilisateur['profile_id']);
    }

    /**
     * Vérifie si un utilisateur peut lire un ebook
     * @param int $userId ID de l'utilisateur
     * @param int $livreId ID du livre
     * @return bool
     */
    public function canReadEbook(int $userId, int $livreId): bool
    {
        $utilisateur = (new Utilisateur())->find($userId);
        if (!$utilisateur || !$utilisateur['profile_id']) {
            return false;
        }

        $livre = (new Livre())->find($livreId);
        if (!$livre || !$livre['est_numerique']) {
            return false; // Ce n'est pas un ebook
        }

        // Vérifier les permissions
        if (!$this->profile->hasPermission($utilisateur['profile_id'], 'lecture')) {
            return false;
        }

        // Vérifier l'accès au livre
        return $this->livreProfile->isAccessible($livreId, $utilisateur['profile_id']);
    }

    /**
     * Obtient tous les livres visibles pour un utilisateur
     * @param int $userId ID de l'utilisateur
     * @return array
     */
    public function getVisibleBooks(int $userId): array
    {
        $utilisateur = (new Utilisateur())->find($userId);
        if (!$utilisateur || !$utilisateur['profile_id']) {
            return [];
        }

        if (!$this->profile->hasPermission($utilisateur['profile_id'], 'visiblite')) {
            return [];
        }

        return $this->livreProfile->getLivresAccessibles($utilisateur['profile_id'], 'visiblite');
    }

    /**
     * Obtient tous les livres pouvant être empruntés pour un utilisateur
     * @param int $userId ID de l'utilisateur
     * @return array
     */
    public function getBorrowableBooks(int $userId): array
    {
        $utilisateur = (new Utilisateur())->find($userId);
        if (!$utilisateur || !$utilisateur['profile_id']) {
            return [];
        }

        if (!$this->profile->hasPermission($utilisateur['profile_id'], 'emprunt')) {
            return [];
        }

        // Récupérer les livres accessibles au profil
        $livres = $this->livreProfile->getLivresAccessibles($utilisateur['profile_id'], 'emprunt');
        
        // Filtrer pour garder que les livres physiques
        return array_filter($livres, fn($l) => !$l['est_numerique']);
    }

    /**
     * Obtient tous les ebooks pouvant être lus pour un utilisateur
     * @param int $userId ID de l'utilisateur
     * @return array
     */
    public function getReadableEbooks(int $userId): array
    {
        $utilisateur = (new Utilisateur())->find($userId);
        if (!$utilisateur || !$utilisateur['profile_id']) {
            return [];
        }

        if (!$this->profile->hasPermission($utilisateur['profile_id'], 'lecture')) {
            return [];
        }

        // Récupérer les livres accessibles au profil
        $livres = $this->livreProfile->getLivresAccessibles($utilisateur['profile_id'], 'lecture');
        
        // Filtrer pour garder que les ebooks
        return array_filter($livres, fn($l) => $l['est_numerique']);
    }

    /**
     * Récupère les messages d'erreur pour un utilisateur qui n'a pas accès
     * @param int $userId ID de l'utilisateur
     * @param int $livreId ID du livre
     * @param string $action Action demandée (view, borrow, read)
     * @return string|null Message d'erreur ou null si l'action est autorisée
     */
    public function getAccessError(int $userId, int $livreId, string $action = 'view'): string|null
    {
        $utilisateur = (new Utilisateur())->find($userId);
        if (!$utilisateur) {
            return "Utilisateur non trouvé.";
        }

        if (!$utilisateur['profile_id']) {
            return "Votre profil n'a pas été configuré. Contactez l'administrateur.";
        }

        $livre = (new Livre())->find($livreId);
        if (!$livre) {
            return "Livre non trouvé.";
        }

        // Vérifier l'accès au livre
        if (!$this->livreProfile->isAccessible($livreId, $utilisateur['profile_id'])) {
            return "Vous n'avez pas accès à ce livre avec votre profil (" . $utilisateur['profile_id'] . ").";
        }

        match ($action) {
            'view' => $this->profile->hasPermission($utilisateur['profile_id'], 'visiblite')
                ? null
                : "Votre profil n'a pas la permission de voir les livres.",
            
            'borrow' => $livre['est_numerique']
                ? "Ce livre est numérique, vous ne pouvez que le lire, pas l'emprunter."
                : ($this->profile->hasPermission($utilisateur['profile_id'], 'emprunt')
                    ? null
                    : "Votre profil n'a pas la permission d'emprunter des livres."),
            
            'read' => !$livre['est_numerique']
                ? "Ce livre n'est pas numérique, vous ne pouvez que l'emprunter."
                : ($this->profile->hasPermission($utilisateur['profile_id'], 'lecture')
                    ? null
                    : "Votre profil n'a pas la permission de lire des ebooks."),
            
            default => "Action non reconnue."
        };

        return null;
    }
}
