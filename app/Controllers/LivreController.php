<?php
require_once ROOT_PATH . '/core/Controller.php';

class LivreController extends Controller
{
    private Livre $livres;

    public function __construct()
    {
        $this->livres = new Livre();
    }

    public function index(): void
    {
        $limit = 10; // Demandé par l'utilisateur (10 par page)
        $filtres = [
            'q' => trim($_GET['q'] ?? ''),
            'categorie_id' => (int) ($_GET['categorie'] ?? 0),
            'disponible' => isset($_GET['disponible']),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $total = $this->livres->compter($filtres);
        $livres = $this->livres->rechercher($filtres, $page, $limit);

        // 🔐 FILTRER LES LIVRES SELON LES PERMISSIONS DE L'UTILISATEUR
        if (!empty($_SESSION['user']['id'])) {
            $permissionService = new PermissionService();
            $userId = (int) $_SESSION['user']['id'];
            $livres = array_filter($livres, function($livre) use ($permissionService, $userId) {
                return $permissionService->canViewBook($userId, (int) $livre['id']);
            });
        } else {
            // Utilisateur non connecté : aucun livre visible
            $livres = [];
        }

        // Récupérer les catégories pour le filtre
        $categoryModel = new Category();
        $categories = $categoryModel->getAllWithCount();

        $this->render('livres/index', [
            'title' => 'Catalogue des livres',
            'livres' => $livres,
            'categories' => $categories,
            'filtres' => $filtres,
            'page' => $page,
            'totalPages' => (int) ceil($total / $limit),
        ]);
    }

    public function show(string $id): void
    {
        $livre = $this->livres->findWithDetails((int) $id);
        if (!$livre) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'Livre introuvable']);
            return;
        }

        // 🔐 VÉRIFIER QUE L'UTILISATEUR PEUT VOIR CE LIVRE
        $permissionService = new PermissionService();
        if (!empty($_SESSION['user']['id'])) {
            $userId = (int) $_SESSION['user']['id'];
            if (!$permissionService->canViewBook($userId, (int) $id)) {
                http_response_code(403);
                $this->render('errors/403', ['title' => 'Accès refusé', 'livre' => $livre]);
                return;
            }
        } else {
            // Utilisateur non connecté : accès refusé
            http_response_code(403);
            $this->render('errors/403', ['title' => 'Accès refusé', 'livre' => $livre]);
            return;
        }

        // Récupérer les livres similaires (même catégorie)
        $similaires = [];
        if (!empty($livre['categorie_id'])) {
            $similaires = $this->livres->getSimilaires((int) $livre['id'], (int) $livre['categorie_id'], 4);
        }

        // Récupérer les avis
        $reviewModel = new Review();
        $avis = $reviewModel->getApprovedByLivre((int) $id);
        $moyenne = $reviewModel->getAverageNote((int) $id);

        // Vérifier si l'utilisateur a déjà ce livre ou une réservation
        $hasActiveBorrow = false;
        $hasActiveReservation = false;
        if (!empty($_SESSION['user']['id'])) {
            require_once APP_PATH . '/Models/Borrow.php';
            require_once APP_PATH . '/Models/Reservation.php';
            
            $borrowModel = new Borrow();
            $hasActiveBorrow = $borrowModel->hasActiveBorrow((int) $_SESSION['user']['id'], (int) $id);
            
            $resModel = new Reservation();
            $hasActiveReservation = $resModel->isReservedByUser((int) $_SESSION['user']['id'], (int) $id);
        }

        $this->render('livres/show', [
            'title' => $livre['titre'],
            'livre' => $livre,
            'similaires' => $similaires,
            'avis' => $avis,
            'moyenne' => $moyenne,
            'hasActiveBorrow' => $hasActiveBorrow,
            'hasActiveReservation' => $hasActiveReservation
        ]);
    }

    /**
     * API de recherche AJAX
     */
    public function searchAjax(): void
    {
        if (empty($_SESSION['user']['id'])) {
            header('Content-Type: application/json');
            echo json_encode([]);
            exit;
        }

        $filters = [
            'q' => trim($_GET['q'] ?? ''),
            'categorie_id' => (int) ($_GET['categorie'] ?? 0),
            'disponible' => $_GET['disponible'] ?? 'false',
            'sort' => $_GET['sort'] ?? 'titre'
        ];

        $results = $this->livres->searchAdvanced($filters);

        // On formate un peu pour le JSON (notamment l'URL des images)
        foreach ($results as &$r) {
            $r['url_detail'] = APP_URL . '/livres/' . $r['id'];
            if (!$r['couverture']) {
                $r['couverture'] = APP_URL . '/assets/img/default-book.webp';
            } else {
                $r['couverture'] = APP_URL . $r['couverture'];
            }
        }

        header('Content-Type: application/json');
        echo json_encode($results);
        exit;
    }

    /**
     * Sert un livre numérique en lecture seule (inline PDF) pour les utilisateurs connectés.
     */
    public function lire(string $id): void
    {
        // 1. Authentification obligatoire
        if (empty($_SESSION['user'])) {
            Session::flash('error', 'Vous devez être connecté pour lire un livre numérique.');
            $this->redirect('/auth/login');
        }

        // 2. Récupérer le livre
        $livre = $this->livres->findWithDetails((int) $id);
        if (!$livre) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'Livre introuvable']);
            return;
        }

        // 3. 🔐 VÉRIFIER QUE L'UTILISATEUR PEUT LIRE CET EBOOK
        $permissionService = new PermissionService();
        $userId = (int) $_SESSION['user']['id'];
        if (!$permissionService->canReadEbook($userId, (int) $id)) {
            http_response_code(403);
            $this->render('errors/403', ['title' => 'Accès refusé', 'livre' => $livre]);
            return;
        }

        // 4. Vérifier que c'est bien un livre numérique avec un fichier
        if (!$livre['est_numerique'] || empty($livre['fichier_numerique'])) {
            Session::flash('error', 'Ce livre n\'est pas disponible en version numérique.');
            $this->redirect('/livres/' . $id);
        }

        // 5. Résoudre le chemin absolu du fichier (stocké hors /public)
        $filePath = ROOT_PATH . '/' . ltrim($livre['fichier_numerique'], '/');

        if (!file_exists($filePath) || !is_readable($filePath)) {
            Session::flash('error', 'Le fichier numérique est temporairement indisponible.');
            $this->redirect('/livres/' . $id);
        }

        // 6. Journaliser l'accès
        Security::logAction('ebook_read', "Lecture ebook livre ID: $id par user ID: " . $_SESSION['user']['id']);

        // 6. Streamer le fichier en mode lecture seule dans le navigateur
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'epub' => 'application/epub+zip',
            default => 'application/octet-stream',
        };

        // Headers de sécurité : inline = lecture navigateur, pas de téléchargement
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . filesize($filePath));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        // Empêcher l'embedding dans des iframes externes
        header('X-Frame-Options: SAMEORIGIN');

        readfile($filePath);
        exit;
    }
}
