<?php
// ============================================================
//  Contrôleur de base
// ============================================================

abstract class Controller
{
    /**
     * Constructeur vide
     */
    public function __construct()
    {
        // Le constructeur parent vide permet aux enfants d'appeler parent::__construct()
    }

    /**
     * Rend une vue avec ses données et un layout.
     *
     * @param string $view   Ex: 'livres/index'
     * @param array  $data   Variables injectées dans la vue
     * @param string $layout Layout à utiliser (défaut : 'main')
     */
    protected function render(string $view, array $data = [], string $layout = 'main'): void
    {
        // Ajouter les notifications persistantes si admin
        if (!isset($pending_validations_count) && Session::has('user')) {
            $user = Session::get('user');
            if ($user['role'] === 'admin') {
                require_once APP_PATH . '/Models/Borrow.php';
                require_once APP_PATH . '/Models/Review.php';
                require_once APP_PATH . '/Models/Utilisateur.php';
                
                $borrowModel = new Borrow();
                $reviewModel = new Review();
                $userModel = new Utilisateur();
                
                $pending_borrows = $borrowModel->getPendingBorrows();
                $pending_returns = $borrowModel->getPendingReturns();
                $pending_reviews = $reviewModel->getPending();
                $pending_users = $userModel->getPendingActivations();
                
                $data['pending_borrows'] = $pending_borrows;
                $data['pending_validations_count'] = count($pending_borrows) + count($pending_returns) + count($pending_reviews) + count($pending_users);
            }
        }

        // Rend les clés du tableau accessibles comme variables (Après injection de données globales)
        extract($data, EXTR_SKIP);

        // Capture le contenu de la vue
        ob_start();
        require APP_PATH . '/Views/' . $view . '.php';
        $content = ob_get_clean();

        // Injecte le contenu dans le layout
        require APP_PATH . '/Views/layouts/' . $layout . '.php';
    }

    /** Traduit les erreurs PDO brutes en messages conviviaux pour l'utilisateur */
    protected function dbFriendlyMessage(\Exception $e): string
    {
        $msg = $e->getMessage();
        
        // Si ce n'est pas une erreur SQL/PDO, on retourne le message tel quel
        if (!($e instanceof \PDOException) && !str_contains($msg, 'SQLSTATE')) {
            return $msg;
        }

        if (str_contains($msg, '1062 Duplicate entry')) {
            return "Cette information existe déjà dans la base de données (doublon).";
        }
        if (str_contains($msg, '1451 Cannot delete or update a parent row')) {
            return "Impossible de supprimer cet élément car il est lié à d'autres données dans le système (ex: emprunts, avis).";
        }
        if (str_contains($msg, 'Invalid parameter number') || str_contains($msg, 'HY093')) {
            return "Une erreur technique est survenue lors de la soumission de vos données.";
        }
        if (str_contains($msg, 'Integrity constraint violation')) {
            return "Certaines informations obligatoires sont manquantes ou invalides.";
        }
        
        // Remplacement générique pour ne pas exposer la structure de la BDD
        return "Une erreur est survenue lors de l'accès à la base de données.";
    }

    /** Redirection HTTP */
    protected function redirect(string $url, int $code = 302): void
    {
        http_response_code($code);
        header('Location: ' . APP_URL . $url);
        exit;
    }

    /** Vérifie si l'utilisateur est connecté */
    protected function requireAuth(): void
    {
        AuthMiddleware::check();
    }

    /** Vérifie si l'utilisateur est admin */
    protected function requireAdmin(): void
    {
        AdminMiddleware::check();
    }

    /** Retourne true si l'utilisateur est admin */
    protected function isAdmin(): bool
    {
        if (!Session::has('user')) {
            return false;
        }
        $user = Session::get('user');
        return isset($user['role']) && in_array($user['role'], ['admin', 'bibliothecaire'], true);
    }

    /** Vérifie si l'utilisateur a l'un des rôles requis */
    protected function requireRole(string ...$roles): void
    {
        $this->requireAuth();
        $user = Session::get('user');
        if (!in_array($user['role'], $roles, true)) {
            http_response_code(403);
            require APP_PATH . '/Views/errors/403.php';
            exit;
        }
    }

    /** Réponse JSON (pour les appels AJAX) */
    protected function json(mixed $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
