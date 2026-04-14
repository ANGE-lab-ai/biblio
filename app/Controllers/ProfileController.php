<?php

class ProfileController extends Controller
{
    private Profile $profile;
    private LivreProfile $livreProfile;

    public function __construct()
    {
        parent::__construct();
        $this->profile = new Profile();
        $this->livreProfile = new LivreProfile();

        // Vérifier que l'utilisateur est admin
        if (!$this->isAdmin()) {
            http_response_code(403);
            die('Accès refusé');
        }
    }

    /**
     * Liste tous les profils
     */
    public function index(): void
    {
        $profiles = $this->profile->getAllWithPermissions();
        
        $this->render('admin/profiles/index', [
            'profiles' => $profiles,
            'title' => 'Gestion des profils'
        ]);
    }

    /**
     * Affiche le formulaire de création de profil
     */
    public function create(): void
    {
        $this->render('admin/profiles/form', [
            'title' => 'Créer un profil',
            'profile' => null,
            'permissions' => ['visiblite', 'emprunt', 'lecture']
        ]);
    }

    /**
     * Enregistre un nouveau profil
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Méthode non autorisée');
        }

        $nom = $_POST['nom'] ?? '';
        $description = $_POST['description'] ?? '';
        $permissions = $_POST['permissions'] ?? [];

        // Validation
        if (empty($nom)) {
            $this->error('Le nom du profil est requis.');
            return;
        }

        try {
            $this->profile->createWithPermissions(
                [
                    'nom' => $nom,
                    'description' => $description,
                    'est_actif' => 1
                ],
                $permissions
            );

            Security::logAction('profile_created', "Profil créé: $nom");
            $this->redirect('/admin/profiles');
        } catch (\Exception $e) {
            $this->error('Erreur lors de la création du profil: ' . $e->getMessage());
        }
    }

    /**
     * Affiche le formulaire d'édition de profil
     */
    public function edit(int $id): void
    {
        $profile = $this->profile->getWithPermissions($id);
        
        if (!$profile) {
            http_response_code(404);
            die('Profil non trouvé');
        }

        $this->render('admin/profiles/form', [
            'title' => 'Modifier le profil',
            'profile' => $profile,
            'permissions' => ['visiblite', 'emprunt', 'lecture']
        ]);
    }

    /**
     * Met à jour un profil
     */
    public function update(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            die('Méthode non autorisée');
        }

        $profile = $this->profile->find($id);
        if (!$profile) {
            http_response_code(404);
            die('Profil non trouvé');
        }

        $nom = $_POST['nom'] ?? $profile['nom'];
        $description = $_POST['description'] ?? '';
        $permissions = $_POST['permissions'] ?? [];
        $est_actif = isset($_POST['est_actif']) ? 1 : 0;

        try {
            $this->profile->update($id, [
                'nom' => $nom,
                'description' => $description,
                'est_actif' => $est_actif
            ], $permissions);

            Security::logAction('profile_updated', "Profil modifié: $nom");
            $this->redirect('/admin/profiles');
        } catch (\Exception $e) {
            $this->error('Erreur lors de la mise à jour du profil: ' . $e->getMessage());
        }
    }

    /**
     * Supprime un profil
     */
    public function delete(int $id): void
    {
        $profile = $this->profile->find($id);
        if (!$profile) {
            http_response_code(404);
            die('Profil non trouvé');
        }

        try {
            // Vérifier qu'aucun utilisateur n'utilise ce profil
            $utilisateurModel = new Utilisateur();
            $count = $utilisateurModel->count('profile_id = ?', [$id]);

            if ($count > 0) {
                $this->error('Impossible de supprimer ce profil, ' . $count . ' utilisateur(s) l\'utilisent.');
                return;
            }

            $this->profile->delete($id);
            Security::logAction('profile_deleted', "Profil supprimé: " . $profile['nom']);
            $this->redirect('/admin/profiles');
        } catch (\Exception $e) {
            $this->error('Erreur lors de la suppression du profil: ' . $e->getMessage());
        }
    }

    /**
     * Gère les profils autorisés pour un livre
     */
    public function manageLivreProfiles(int $livreId): void
    {
        $livre = (new Livre())->find($livreId);
        if (!$livre) {
            http_response_code(404);
            die('Livre non trouvé');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $profileIds = $_POST['profile_ids'] ?? [];
            
            try {
                $this->livreProfile->setProfilesForLivre($livreId, $profileIds);
                Security::logAction('livre_profiles_updated', 
                    "Profils mis à jour pour le livre: " . $livre['titre']);
                $this->redirect('/admin/livres/' . $livreId);
            } catch (\Exception $e) {
                $this->error('Erreur lors de la mise à jour des profils: ' . $e->getMessage());
            }
        } else {
            $allProfiles = $this->profile->getActive();
            $livreProfiles = $this->livreProfile->getProfilesByLivre($livreId);
            $livreProfileIds = array_map(fn($p) => $p['profile_id'], $livreProfiles);

            $this->render('admin/livres/manage-profiles', [
                'livre' => $livre,
                'profiles' => $allProfiles,
                'livreProfileIds' => $livreProfileIds,
                'title' => 'Gérer les profils autorisés'
            ]);
        }
    }

    /**
     * Affiche une erreur
     */
    private function error(string $message): void
    {
        $this->render('errors/message', [
            'type' => 'error',
            'message' => $message
        ]);
    }
}
