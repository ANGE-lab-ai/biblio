<?php
// ============================================================
//  app/Controllers/AdminController.php
//  Contrôleur pour l'administration
// ============================================================
declare(strict_types=1);

require_once ROOT_PATH . '/core/Controller.php';

class AdminController extends Controller
{
    private Livre $livres;
    private Category $categories;
    private Auteur $auteurs;
    private Borrow $borrows;
    private Review $reviews;
    private Utilisateur $users;

    public function __construct()
    {
        // Restriction admin globale pour toutes le méthodes
        $this->requireAdmin();

        $this->livres = new Livre();
        $this->categories = new Category();
        $this->auteurs = new Auteur();
        $this->borrows = new Borrow();
        $this->reviews = new Review();
        $this->users = new Utilisateur();
    }

    /** Dashboard admin */
    public function dashboard(): void
    {
        $stats = $this->borrows->getGlobalStats();

        // Données pour les graphiques
        $popularCategories = $this->livres->getPopularCategories(5);
        $popularBooks = $this->borrows->getPopularBooks(5);
        $pendingReturns = $this->borrows->getPendingReturns();

        $this->render('admin/dashboard', [
            'title' => 'Tableau de bord admin',
            'stats' => $stats,
            'popularCategories' => $popularCategories,
            'popularBooks' => $popularBooks,
            'recentActivity' => $this->borrows->getRecentGlobalActivity(10),
            'overdueLoans' => $this->borrows->searchBorrows(['statut' => 'en_retard']),
            'pendingReturnsCount' => count($pendingReturns)
        ]);
    }

    /** Vide le cache des statistiques */
    public function clearCache(): void
    {
        verifyCsrf();

        Cache::delete('global_stats');
        Cache::delete('popular_books_5');
        Cache::delete('popular_categories_5');
        Cache::delete('popular_books_10');
        Cache::delete('popular_categories_10');

        Security::logAction('cache_cleared', 'Cache des statistiques vidé par: ' . $_SESSION['user']['nom']);
        Session::flash('success', '✓ Cache vidé avec succès. Les statistiques seront recalculées.');

        $this->redirect('/admin');
    }

    /** Formulaire d'ajout d'un livre */
    public function creerLivre(): void
    {
        $this->render('admin/livres/creer', [
            'title' => 'Ajouter un livre',
            'categories' => $this->categories->getAllWithCount(),
            'auteurs' => $this->auteurs->getAll(),
            'csrf_token' => csrfToken()
        ]);
    }

    /** Sauvegarde d'un livre */
    public function saveLivre(): void
    {
        verifyCsrf();

        $isbn = trim($_POST['isbn'] ?? '');
        $isbn13 = trim($_POST['isbn13'] ?? '');

        // 1. Récupération & Nettoyage
        $data = [
            'titre' => trim($_POST['titre'] ?? ''),
            'isbn' => $isbn === '' ? null : $isbn,
            'isbn13' => $isbn13 === '' ? null : $isbn13,
            'description' => trim($_POST['description'] ?? ''),
            'categorie_id' => (int) ($_POST['categorie_id'] ?? 0),
            'date_publication' => $_POST['date_publication'] ?? null,
            'editeur' => trim($_POST['editeur'] ?? ''),
            'langue' => trim($_POST['langue'] ?? 'fr'),
            'nombre_pages' => (int) ($_POST['nombre_pages'] ?? 0),
            'exemplaires_total' => (int) ($_POST['exemplaires_total'] ?? 1),
            'exemplaires_dispo' => (int) ($_POST['exemplaires_total'] ?? 1),
            'est_numerique' => isset($_POST['est_numerique']) ? 1 : 0,
            'est_actif' => isset($_POST['est_actif']) ? 1 : 0,
            'fichier_numerique' => null,
            'couverture' => null
        ];

        // Pour les livres numériques, définir une disponibilité illimitée
        if ($data['est_numerique']) {
            $data['exemplaires_total'] = 999;
            $data['exemplaires_dispo'] = 999;
        }

        $auteurIds = $_POST['auteur_ids'] ?? [];
        if (!is_array($auteurIds)) {
            $auteurIds = (array) $auteurIds;
        }

        // --- NOUVEL AUTEUR ---
        $nouvelAuteur = trim($_POST['nouvel_auteur'] ?? '');
        if ($nouvelAuteur !== '') {
            $parts = explode(' ', $nouvelAuteur, 2);
            $prenom = trim($parts[0]);
            $nom = isset($parts[1]) ? trim($parts[1]) : '';

            try {
                $newAuteurId = $this->auteurs->creer([
                    'prenom' => $prenom,
                    'nom' => $nom,
                    'biographie' => null
                ]);
                if ($newAuteurId) {
                    $auteurIds[] = $newAuteurId;
                }
            } catch (\Exception $e) {
                // Si échec de création, on l'ignore (l'erreur d'auteur vide remontera si besoin)
            }
        }
        // ---------------------

        // 2. Validation
        $errors = $this->validerLivre($data, $auteurIds, 'create');
        if (!empty($errors)) {
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            $this->redirect('/admin/livres/creer');
        }

        // 3. Gestion de l'upload de couverture
        $couverture = $this->handleUpload('couverture');
        if ($couverture) {
            $data['couverture'] = $couverture;
        }

        if ($data['est_numerique']) {
            try {
                $fichier_numerique = $this->handleEbookUpload('fichier_numerique');
                if ($fichier_numerique) {
                    $data['fichier_numerique'] = $fichier_numerique;
                }
            } catch (\Exception $e) {
                Session::flash('error', $this->dbFriendlyMessage($e));
                Session::set('old', $_POST);
                $this->redirect('/admin/livres/creer');
            }
        }

        // 4. Enregistrement
        try {
            $livreId = $this->livres->creer($data, $auteurIds);

            // Assigner les profils au livre
            $profileIds = $_POST['profile_ids'] ?? [];
            if (!empty($profileIds)) {
                $livreProfile = new LivreProfile();
                $livreProfile->setProfilesForLivre($livreId, array_map('intval', $profileIds));
            }

            Cache::delete('global_stats');
            Security::logAction('book_created', "Livre: {$data['titre']}");
            Session::flash('success', 'Le livre a été ajouté avec succès.');
            $this->redirect('/admin/livres');
        } catch (\Exception $e) {
            Session::flash('error', "Erreur lors de l'enregistrement : " . $this->dbFriendlyMessage($e));
            Session::set('old', $_POST);
            $this->redirect('/admin/livres/creer');
        }
    }

    private function validerLivre(array $data, array $auteurIds, string $context = 'create', ?array $livre = null): array
    {
        $errors = [];
        if (empty($data['titre']))
            $errors['titre'] = 'Le titre est obligatoire.';
        if (empty($auteurIds))
            $errors['auteur_ids'] = 'Sélectionnez au moins un auteur.';
        if (empty($data['categorie_id']))
            $errors['categorie_id'] = 'La catégorie est obligatoire.';

        // Validation ISBN si rempli
        if (!empty($data['isbn']) && !preg_match('/^[0-9X-]{10,17}$/', $data['isbn'])) {
            $errors['isbn'] = 'Format ISBN invalide.';
        }

        // Validation fichier numérique
        if ($data['est_numerique']) {
            // En création : le fichier est obligatoire
            if ($context === 'create' && empty($_FILES['fichier_numerique']['name'])) {
                $errors['fichier_numerique'] = 'Un fichier numérique (PDF ou EPUB) est obligatoire pour un livre numérique.';
            }
            // En édition : le fichier est obligatoire si le livre n'était pas numérique
            elseif ($context === 'edit' && $livre && !$livre['est_numerique'] && empty($_FILES['fichier_numerique']['name'])) {
                $errors['fichier_numerique'] = 'Un fichier numérique (PDF ou EPUB) est obligatoire pour convertir ce livre en version numérique.';
            }
        }

        return $errors;
    }

    private function handleUpload(string $inputName): ?string
    {
        if (empty($_FILES[$inputName]['name']))
            return null;

        $file = $_FILES[$inputName];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize = 2 * 1024 * 1024; // 2Mo

        if (!in_array($file['type'], $allowedTypes)) {
            throw new \Exception('Type de fichier non autorisé (JPG, PNG, WEBP uniquement).');
        }

        if ($file['size'] > $maxSize) {
            throw new \Exception('Le fichier est trop volumineux (max 2Mo).');
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('book_', true) . '.' . $ext;
        $uploadDir = ROOT_PATH . '/public/uploads/couvertures/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
            return '/uploads/couvertures/' . $filename;
        }

        throw new \Exception("Erreur lors de l'upload de l'image.");
    }

    private function handleEbookUpload(string $inputName): ?string
    {
        if (empty($_FILES[$inputName]['name']))
            return null;

        $file = $_FILES[$inputName];
        $allowedTypes = ['application/pdf', 'application/epub+zip'];
        $maxSize = 20 * 1024 * 1024; // 20Mo

        if (!in_array($file['type'], $allowedTypes)) {
            throw new \Exception('Type de fichier numérique non autorisé (PDF ou EPUB uniquement).');
        }

        if ($file['size'] > $maxSize) {
            throw new \Exception('Le fichier texte est trop volumineux (max 20Mo).');
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('ebook_', true) . '.' . $ext;
        $uploadDir = ROOT_PATH . '/private/ebooks/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
            return '/private/ebooks/' . $filename;
        }

        throw new \Exception("Erreur lors de l'upload du fichier numérique.");
    }

    /** Formulaire d'édition d'un livre */
    public function editLivre(string $id): void
    {
        $livre = $this->livres->find((int) $id);
        if (!$livre) {
            Session::flash('error', 'Livre introuvable.');
            $this->redirect('/admin/livres');
        }

        $this->render('admin/livres/edit', [
            'title' => 'Modifier : ' . $livre['titre'],
            'livre' => $livre,
            'auteurIds' => $this->livres->getAuteurIds((int) $id),
            'categories' => $this->categories->getAllWithCount(),
            'auteurs' => $this->auteurs->getAll()
        ]);
    }

    /** Mise à jour d'un livre */
    public function updateLivre(string $id): void
    {
        verifyCsrf();
        $livre = $this->livres->find((int) $id);
        if (!$livre) {
            Session::flash('error', 'Livre introuvable.');
            $this->redirect('/admin/livres');
        }

        $isbn = trim($_POST['isbn'] ?? '');
        $isbn13 = trim($_POST['isbn13'] ?? '');

        $data = [
            'titre' => trim($_POST['titre'] ?? ''),
            'isbn' => $isbn === '' ? null : $isbn,
            'isbn13' => $isbn13 === '' ? null : $isbn13,
            'description' => trim($_POST['description'] ?? ''),
            'categorie_id' => (int) ($_POST['categorie_id'] ?? 0),
            'date_publication' => $_POST['date_publication'] ?? null,
            'editeur' => trim($_POST['editeur'] ?? ''),
            'langue' => trim($_POST['langue'] ?? 'fr'),
            'nombre_pages' => (int) ($_POST['nombre_pages'] ?? 0),
            'exemplaires_total' => (int) ($_POST['exemplaires_total'] ?? 0),
            'est_numerique' => isset($_POST['est_numerique']) ? 1 : 0,
            'est_actif' => isset($_POST['est_actif']) ? 1 : 0,
            'fichier_numerique' => $livre['fichier_numerique'],
            'couverture' => $livre['couverture']
        ];
        $auteurIds = $_POST['auteur_ids'] ?? [];
        if (!is_array($auteurIds)) {
            $auteurIds = (array) $auteurIds;
        }

        // --- NOUVEL AUTEUR ---
        $nouvelAuteur = trim($_POST['nouvel_auteur'] ?? '');
        if ($nouvelAuteur !== '') {
            $parts = explode(' ', $nouvelAuteur, 2);
            $prenom = trim($parts[0]);
            $nom = isset($parts[1]) ? trim($parts[1]) : '';

            try {
                $newAuteurId = $this->auteurs->creer([
                    'prenom' => $prenom,
                    'nom' => $nom,
                    'biographie' => null
                ]);
                if ($newAuteurId) {
                    $auteurIds[] = $newAuteurId;
                }
            } catch (\Exception $e) {
                // Ignore, validation takes over
            }
        }
        // ---------------------

        $errors = $this->validerLivre($data, $auteurIds, 'edit', $livre);
        if (!empty($errors)) {
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            $this->redirect("/admin/livres/{$id}/edit");
        }

        // Gestion couverture
        $newCouverture = $this->handleUpload('couverture');
        if ($newCouverture) {
            // Supprimer l'ancienne si elle existe
            if ($livre['couverture']) {
                $oldPath = ROOT_PATH . '/public' . $livre['couverture'];
                if (file_exists($oldPath))
                    @unlink($oldPath);
            }
            $data['couverture'] = $newCouverture;
        }

        if ($data['est_numerique']) {
            try {
                $newEbook = $this->handleEbookUpload('fichier_numerique');
                if ($newEbook) {
                    if ($livre['fichier_numerique']) {
                        $oldEbookPath = ROOT_PATH . '/' . ltrim($livre['fichier_numerique'], '/');
                        if (file_exists($oldEbookPath)) {
                            @unlink($oldEbookPath);
                        }
                    }
                    $data['fichier_numerique'] = $newEbook;
                }
            } catch (\Exception $e) {
                Session::flash('error', $this->dbFriendlyMessage($e));
                $this->redirect("/admin/livres/{$id}/edit");
            }
        } else {
            $data['fichier_numerique'] = null;
        }

        // Pour les livres numériques, définir une disponibilité illimitée
        if ($data['est_numerique']) {
            $data['exemplaires_total'] = 999;
            $data['exemplaires_dispo'] = 999;
        } else {
            // Calculer le changement dans exemplaires_total pour ajuster exemplaires_dispo
            $diff = $data['exemplaires_total'] - $livre['exemplaires_total'];
            $data['exemplaires_dispo'] = max(0, $livre['exemplaires_dispo'] + $diff);
        }

        try {
            $this->livres->modifier((int) $id, $data, $auteurIds);

            // Mettre à jour les profils pour le livre
            $profileIds = $_POST['profile_ids'] ?? [];
            if (!empty($profileIds)) {
                $livreProfile = new LivreProfile();
                $livreProfile->setProfilesForLivre((int) $id, array_map('intval', $profileIds));
            }

            Cache::delete('global_stats');
            Security::logAction('book_updated', "ID: $id, Titre: {$data['titre']}");
            Session::flash('success', 'Livre mis à jour avec succès.');
            $this->redirect('/admin/livres');
        } catch (\Exception $e) {
            Session::flash('error', "Erreur lors de la mise à jour : " . $this->dbFriendlyMessage($e));
            Session::set('old', $_POST);
            $this->redirect("/admin/livres/{$id}/edit");
        }
    }

    /** Suppression d'un livre */
    public function deleteLivre(string $id): void
    {
        verifyCsrf();
        $livre = $this->livres->find((int) $id);
        if (!$livre) {
            Session::flash('error', 'Livre introuvable.');
            $this->redirect('/admin/livres');
        }

        try {
            // Tenter la suppression physique
            $this->livres->delete((int) $id);

            // Si réussi, supprimer la couverture
            if ($livre['couverture']) {
                $path = ROOT_PATH . '/public' . $livre['couverture'];
                if (file_exists($path))
                    @unlink($path);
            }

            Security::logAction('book_deleted', "ID: $id, Titre: {$livre['titre']}");
            Session::flash('success', 'Livre supprimé définitivement du catalogue.');
            Cache::delete('global_stats');
        } catch (\Exception $e) {
            // Si la suppression physique échoue (ex: contrainte FK emprunts), on archive
            if ($this->livres->archiver((int) $id)) {
                Cache::delete('global_stats');
                Security::logAction('book_archived', "ID: $id, Titre: {$livre['titre']}");
                Session::flash('warning', 'Le livre ne peut pas être supprimé car il a un historique d\'emprunts. Il a été archivé à la place.');
            } else {
                Session::flash('error', 'Erreur lors de la suppression ou de l\'archivage.');
            }
        }
        $this->redirect('/admin/livres');
    }

    public function livres(): void
    {
        $this->render('admin/livres/index', [
            'title' => 'Gestion des livres',
            'livres' => $this->livres->getAllWithAuthors('l.created_at DESC')
        ]);
    }

    /** Liste tous les emprunts avec filtres */
    public function emprunts(): void
    {
        $filters = [
            'statut' => $_GET['statut'] ?? '',
            'q' => trim($_GET['q'] ?? '')
        ];

        $this->render('admin/emprunts/index', [
            'title' => 'Gestion des emprunts',
            'emprunts' => $this->borrows->searchBorrows($filters),
            'stats' => $this->borrows->getStats(),
            'filters' => $filters
        ]);
    }

    /**
     * Valide une demande d'emprunt en attente
     */
    public function validerEmprunt(string $id): void
    {
        $this->requireRole('admin', 'bibliothecaire');
        verifyCsrf();

        $borrowId = (int) $id;
        $adminId = (int) $_SESSION['user']['id'];

        $borrowModel = new Borrow();
        if ($borrowModel->validerEmprunt($borrowId, $adminId)) {
            Security::logAction('borrow_validated', "Emprunt ID: $borrowId validé par Admin ID: $adminId");
            Session::flash('success', "L'emprunt a été validé avec succès.");
        } else {
            Session::flash('error', "Impossible de valider cet emprunt (il n'est peut-être plus en attente).");
        }

        $this->redirect('/admin/emprunts');
    }

    /**
     * Refuse une demande d'emprunt en attente
     */
    public function refuserEmprunt(string $id): void
    {
        $this->requireRole('admin', 'bibliothecaire');
        verifyCsrf();

        $borrowId = (int) $id;
        $adminId = (int) $_SESSION['user']['id'];

        $borrowModel = new Borrow();
        if ($borrowModel->refuserEmprunt($borrowId, $adminId)) {
            Security::logAction('borrow_refused', "Emprunt ID: $borrowId refusé par Admin ID: $adminId");
            Session::flash('success', "La demande d'emprunt a été refusée.");
        } else {
            Session::flash('error', "Impossible de refuser cet emprunt.");
        }

        $this->redirect('/admin/emprunts');
    }

    /** Force le retour d'un livre */
    public function forceReturn(string $id): void
    {
        verifyCsrf();
        if ($this->borrows->returnBook((int) $id)) {
            Session::flash('success', 'Retour forcé effectué.');
        } else {
            Session::flash('error', 'Erreur lors du retour.');
        }
        $this->redirect('/admin/emprunts');
    }

    /** Prolonge un emprunt */
    public function prolonger(string $id): void
    {
        verifyCsrf();
        $days = (int) ($_POST['days'] ?? 7);
        if ($this->borrows->extendLoan((int) $id, $days)) {
            Session::flash('success', "Emprunt prolongé de {$days} jours.");
        } else {
            Session::flash('error', 'Erreur lors de la prolongation.');
        }
        $this->redirect('/admin/emprunts');
    }

    /** Affiche les retours en attente de validation */
    public function pendingReturns(): void
    {
        $pendingReturns = $this->borrows->getPendingReturns();

        $this->render('admin/emprunts/pending-returns', [
            'title' => 'Validations des retours en attente',
            'pendingReturns' => $pendingReturns,
            'count' => count($pendingReturns)
        ]);
    }

    /** Valide le retour d'un livre */
    public function validateReturn(string $id): void
    {
        verifyCsrf();
        $adminId = (int) $_SESSION['user']['id'];
        $borrowId = (int) $id;

        $borrow = $this->borrows->find($borrowId);
        if (!$borrow) {
            Session::flash('error', 'Emprunt introuvable.');
            $this->redirect('/admin/emprunts/pending-returns');
            return;
        }

        if ($this->borrows->validateReturn($borrowId, $adminId)) {
            Security::logAction('return_validated', "Validation retour ID: $borrowId, Livre: {$borrow['titre']}, Admin: {$_SESSION['user']['nom']}");
            Session::flash('success', "Retour validé pour '{$borrow['titre']}'");
        } else {
            Session::flash('error', 'Erreur lors de la validation du retour.');
        }

        $this->redirect('/admin/emprunts/pending-returns');
    }

    /** Refuse/annule le retour d'un livre */
    public function rejectReturn(string $id): void
    {
        verifyCsrf();
        $borrowId = (int) $id;
        $adminId = (int) $_SESSION['user']['id'];

        $borrow = $this->borrows->find($borrowId);
        if (!$borrow || $borrow['statut'] !== 'retour_demande') {
            Session::flash('error', 'Emprunt introuvable ou retour non en attente.');
            $this->redirect('/admin/emprunts/pending-returns');
            return;
        }

        // Remettre le statut au statut précédent (on suppose que c'était 'en_cours')
        $this->borrows->rejectReturn($borrowId, $adminId);


        Security::logAction('return_rejected', "Refus retour ID: $borrowId, Livre: {$borrow['titre']}, Admin: {$_SESSION['user']['nom']}");
        Session::flash('success', "Retour refusé pour '{$borrow['titre']}'");

        $this->redirect('/admin/emprunts/pending-returns');
    }

    // ── GESTION DES CATÉGORIES ─────────────────────────────────

    public function categories(): void
    {
        $this->render('admin/categories/index', [
            'title' => 'Gestion des catégories',
            'categories' => $this->categories->getAllWithCount()
        ]);
    }

    public function saveCategory(): void
    {
        verifyCsrf();
        $data = [
            'nom' => trim($_POST['nom'] ?? ''),
            'slug' => trim($_POST['slug'] ?? ''),
            'description' => trim($_POST['description'] ?? '')
        ];

        if (empty($data['nom'])) {
            Session::flash('error', 'Le nom est obligatoire.');
            $this->redirect('/admin/categories');
        }

        if (empty($data['slug'])) {
            $data['slug'] = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['nom']), '-'));
        }

        $this->categories->creer($data);
        Security::logAction('category_created', "Nom: {$data['nom']}");
        Session::flash('success', 'Catégorie créée.');
        $this->redirect('/admin/categories');
    }

    public function deleteCategory(string $id): void
    {
        verifyCsrf();
        // Optionnel : vérifier si des livres y sont liés
        $this->categories->delete((int) $id);
        Security::logAction('category_deleted', "ID: $id");
        Session::flash('success', 'Catégorie supprimée.');
        $this->redirect('/admin/categories');
    }

    // ── GESTION DES AUTEURS ────────────────────────────────────

    public function auteurs(): void
    {
        $this->render('admin/auteurs/index', [
            'title' => 'Gestion des auteurs',
            'auteurs' => $this->auteurs->getAllWithCount()
        ]);
    }

    public function saveAuteur(): void
    {
        verifyCsrf();
        $data = [
            'nom' => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
            'biographie' => trim($_POST['biographie'] ?? '')
        ];

        if (empty($data['nom'])) {
            Session::flash('error', 'Le nom est obligatoire.');
            $this->redirect('/admin/auteurs');
        }

        $this->auteurs->creer($data);
        Security::logAction('author_created', "Nom: {$data['nom']}");
        Session::flash('success', 'Auteur ajouté.');
        $this->redirect('/admin/auteurs');
    }

    public function deleteAuteur(string $id): void
    {
        verifyCsrf();
        $this->auteurs->delete((int) $id);
        Security::logAction('author_deleted', "ID: $id");
        Session::flash('success', 'Auteur supprimé.');
        $this->redirect('/admin/auteurs');
    }
    /**
     * Modération des avis
     */
    public function avis(): void
    {
        $pending = $this->reviews->getPending();
        $this->render('admin/avis/index', [
            'title' => 'Modération des avis',
            'pending' => $pending
        ]);
    }

    /**
     * Approuver un avis
     */
    public function approuverAvis(): void
    {
        verifyCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $this->reviews->updateStatus($id, 'approuve');
        Security::logAction('review_approved', "Avis ID: $id");
        Session::flash('success', 'L\'avis a été approuvé.');
        $this->redirect('/admin/avis');
    }

    /**
     * Rejeter ou supprimer un avis
     */
    public function supprimerAvis(): void
    {
        verifyCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $this->reviews->delete($id);
        Security::logAction('review_deleted', "Avis ID: $id");
        Session::flash('success', 'L\'avis a été supprimé.');
        $this->redirect('/admin/avis');
    }

    // ── GESTION DES UTILISATEURS ─────────────────────────────────

    public function utilisateurs(): void
    {
        $this->render('admin/utilisateurs/index', [
            'title' => 'Gestion des utilisateurs',
            'utilisateurs' => $this->users->getAll('created_at DESC')
        ]);
    }

    public function creerUtilisateur(): void
    {
        $this->render('admin/utilisateurs/creer', [
            'title' => 'Ajouter un utilisateur',
            'csrf_token' => csrfToken()
        ]);
    }

    public function saveUtilisateur(): void
    {
        verifyCsrf();

        // Récupérer l'ID du profil 'public' pour le définir par défaut si non spécifié
        $profileModel = new Profile();
        $publicProfileId = $profileModel->getIdByName('public');

        $data = [
            'nom' => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'role' => $_POST['role'] ?? 'utilisateur',
            'est_actif' => isset($_POST['est_actif']) ? 1 : 0,
            'profile_id' => !empty($_POST['profile_id']) ? (int) $_POST['profile_id'] : $publicProfileId
        ];

        $password = $_POST['mot_de_passe'] ?? '';
        $confirm = $_POST['mot_de_passe_confirm'] ?? '';

        $errors = $this->validerUtilisateur($data, $password, $confirm);

        if (!empty($errors)) {
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            $this->redirect('/admin/utilisateurs/creer');
        }

        $data['mot_de_passe'] = password_hash($password, PASSWORD_BCRYPT);
        $data['email_verifie'] = 1;

        try {
            $this->users->creer($data);
            Cache::delete('global_stats');
            Security::logAction('user_created', "Email: {$data['email']}");
            Session::flash('success', 'Utilisateur créé avec succès.');
            $this->redirect('/admin/utilisateurs');
        } catch (\Exception $e) {
            Session::flash('error', "Erreur lors de la création : " . $this->dbFriendlyMessage($e));
            Session::set('old', $_POST);
            $this->redirect('/admin/utilisateurs/creer');
        }
    }

    public function editUtilisateur(string $id): void
    {
        $user = $this->users->find((int) $id);
        if (!$user) {
            Session::flash('error', 'Utilisateur introuvable.');
            $this->redirect('/admin/utilisateurs');
        }

        $this->render('admin/utilisateurs/edit', [
            'title' => 'Modifier utilisateur',
            'utilisateur' => $user,
            'csrf_token' => csrfToken()
        ]);
    }

    public function updateUtilisateur(string $id): void
    {
        verifyCsrf();

        $user = $this->users->find((int) $id);
        if (!$user) {
            Session::flash('error', 'Utilisateur introuvable.');
            $this->redirect('/admin/utilisateurs');
        }

        $data = [
            'nom' => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'role' => $_POST['role'] ?? 'utilisateur',
            'est_actif' => isset($_POST['est_actif']) ? 1 : 0,
            'profile_id' => isset($_POST['profile_id']) ? (int) $_POST['profile_id'] : null
        ];

        $password = $_POST['mot_de_passe'] ?? '';
        $confirm = $_POST['mot_de_passe_confirm'] ?? '';

        $errors = $this->validerUtilisateur($data, $password, $confirm, (int) $id);

        if (!empty($errors)) {
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            $this->redirect("/admin/utilisateurs/{$id}/edit");
        }

        if (!empty($password)) {
            $data['mot_de_passe'] = password_hash($password, PASSWORD_BCRYPT);
        }

        try {
            $this->users->modifier((int) $id, $data);
            Cache::delete('global_stats');
            Security::logAction('user_updated', "ID: $id, Email: {$data['email']}");
            Session::flash('success', 'Utilisateur mis à jour.');
            $this->redirect('/admin/utilisateurs');
        } catch (\Exception $e) {
            Session::flash('error', "Erreur lors de la mise à jour : " . $e->getMessage());
            Session::set('old', $_POST);
            $this->redirect("/admin/utilisateurs/{$id}/edit");
        }
    }

    public function deleteUtilisateur(string $id): void
    {
        verifyCsrf();

        // Empêcher de se supprimer soi-même
        if ((int) $id === (int) $_SESSION['user']['id']) {
            Session::flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            $this->redirect('/admin/utilisateurs');
        }

        try {
            $this->users->delete((int) $id);
            Cache::delete('global_stats');
            Security::logAction('user_deleted', "ID: $id");
            Session::flash('success', 'Utilisateur supprimé.');
        } catch (\Exception $e) {
            Session::flash('error', "Erreur lors de la suppression. L'utilisateur a peut-être des emprunts liés.");
        }

        $this->redirect('/admin/utilisateurs');
    }

    /**
     * Centre de validation unifié (Emprunts, Retours, Avis)
     */
    public function validations(): void
    {
        $this->requireRole('admin', 'bibliothecaire');

        $pendingBorrows = $this->borrows->getPendingBorrows();
        $pendingReturns = $this->borrows->getPendingReturns();
        $pendingReviews = $this->reviews->getPending();
        $pendingUsers = $this->users->getPendingActivations();

        $this->render('admin/validations/index', [
            'title' => 'Centre de validation',
            'pendingBorrows' => $pendingBorrows,
            'pendingReturns' => $pendingReturns,
            'pendingReviews' => $pendingReviews,
            'pendingUsers' => $pendingUsers,
            'totalCount' => count($pendingBorrows) + count($pendingReturns) + count($pendingReviews) + count($pendingUsers)
        ]);
    }

    /**
     * Active un compte utilisateur en attente
     */
    public function activerUtilisateur(string $id): void
    {
        verifyCsrf();
        $userId = (int) $id;

        if ($this->users->activer($userId)) {
            $user = $this->users->find($userId);
            Security::logAction('user_activated', "Compte activé ID: $userId, Email: " . ($user['email'] ?? 'inconnu'));
            Session::flash('success', "Le compte de " . ($user['prenom'] ?? '') . " a été activé avec succès.");
        } else {
            Session::flash('error', "Erreur lors de l'activation du compte.");
        }

        $this->redirect('/admin/validations');
    }

    /**
     * Refuse (supprime) une inscription en attente
     */
    public function refuserUtilisateur(string $id): void
    {
        verifyCsrf();
        $userId = (int) $id;

        $user = $this->users->find($userId);
        if ($user && !$user['est_actif'] && empty($user['dernier_connexion'])) {
            $this->users->delete($userId);
            Security::logAction('user_registration_rejected', "Inscription refusée ID: $userId, Email: {$user['email']}");
            Session::flash('info', "La demande d'inscription de {$user['email']} a été supprimée.");
        } else {
            Session::flash('error', "Impossible de refuser cette inscription.");
        }

        $this->redirect('/admin/validations');
    }

    private function validerUtilisateur(array $data, string $password = '', string $confirm = '', ?int $id = null): array
    {
        $errors = [];

        if (empty($data['nom']))
            $errors['nom'] = 'Le nom est obligatoire.';
        if (empty($data['prenom']))
            $errors['prenom'] = 'Le prénom est obligatoire.';
        if (empty($data['email'])) {
            $errors['email'] = 'L\'email est obligatoire.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format d\'email invalide.';
        } else {
            // Vérifier unicité email
            $existing = $this->users->findByEmail($data['email']);
            if ($existing && $existing['id'] !== $id) {
                $errors['email'] = 'Cet email est déjà utilisé.';
            }
        }

        if ($id === null) { // Creation
            if (empty($password)) {
                $errors['mot_de_passe'] = 'Le mot de passe est obligatoire.';
            } elseif (strlen($password) < 6) {
                $errors['mot_de_passe'] = 'Le mot de passe doit faire au moins 6 caractères.';
            }
        } elseif (!empty($password) && strlen($password) < 6) {
            $errors['mot_de_passe'] = 'Le mot de passe doit faire au moins 6 caractères.';
        }

        if (!empty($password) && $password !== $confirm) {
            $errors['mot_de_passe_confirm'] = 'Les mots de passe ne correspondent pas.';
        }

        return $errors;
    }
}
