<?php
// ============================================================
//  bootstrap.php — Chargeur central de l'application
//  Inclus en premier depuis public/index.php
// ============================================================
declare(strict_types=1);

// ── Garde : ne pas exécuter en dehors du projet ────────────
if (!defined('ROOT_PATH_DEFINED')) {
    http_response_code(403);
    exit('Accès interdit.');
}

// ── Chargement des fichiers .env (si présents) ─────────────
$dotenv = ROOT_PATH . '/.env';
if (file_exists($dotenv)) {
    $lines = file($dotenv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '='))
            continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        // Uniquement si pas déjà défini par le serveur
        if ($key && !getenv($key)) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}

// ── Autoload PSR-style (sans Composer) ────────────────────
spl_autoload_register(function (string $class): void {
    static $map = [
    'Database' => '/core/Database.php',
    'Router' => '/core/Router.php',
    'Model' => '/core/Model.php',
    'Controller' => '/core/Controller.php',
    'Session' => '/core/Session.php',
    'Security' => '/core/Security.php',
    'Cache' => '/core/Cache.php',
    'MiddlewareInterface' => '/core/MiddlewareInterface.php',
    'AuthMiddleware' => '/app/Middlewares/AuthMiddleware.php',
    'AdminMiddleware' => '/app/Middlewares/AdminMiddleware.php',
    'Book' => '/app/Models/Book.php',
    'Category' => '/app/Models/Category.php',
    'Livre' => '/app/Models/Livre.php',
    'Auteur' => '/app/Models/Auteur.php',
    'Borrow' => '/app/Models/Borrow.php',
    'Review' => '/app/Models/Review.php',
    'Favorite' => '/app/Models/Favorite.php',
    'Profile' => '/app/Models/Profile.php',
    'LivreProfile' => '/app/Models/LivreProfile.php',
    'AuditLog' => '/app/Models/AuditLog.php',
    'Utilisateur' => '/app/Models/Utilisateur.php',
    'PermissionService' => '/app/Services/PermissionService.php',
    'AdminController' => '/app/Controllers/AdminController.php',
    'BorrowController' => '/app/Controllers/BorrowController.php',
    'ReviewController' => '/app/Controllers/ReviewController.php',
    'FavoriteController' => '/app/Controllers/FavoriteController.php',
    'CategoryController' => '/app/Controllers/CategoryController.php',
    'AuteurController' => '/app/Controllers/AuteurController.php',
    'DashboardController' => '/app/Controllers/DashboardController.php',
    'ExportController' => '/app/Controllers/ExportController.php',
    'ProfileController' => '/app/Controllers/ProfileController.php',
    ];

    if (isset($map[$class])) {
        require_once ROOT_PATH . $map[$class];
        return;
    }

    $dirs = ['/app/Models/', '/app/Controllers/'];
    foreach ($dirs as $dir) {
        $file = ROOT_PATH . $dir . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
}, prepend: false);

// ── Configuration (ordre important) ───────────────────────
require_once CONFIG_PATH . '/app.php';       // 1. Constantes & locale
require_once CONFIG_PATH . '/database.php';  // 2. Constantes DB
require_once CONFIG_PATH . '/errors.php';    // 3. Gestionnaire d'erreurs

// ── Activation des gestionnaires ──────────────────────────
initErrorHandling();   // Handlers d'erreur/exception
Session::init();       // Démarrage sécurisé de la session
Security::setSecurityHeaders(); // Applique les politiques CSP, HSTS, etc.

// ── Auto-connexion via Cookie (Remember Me) ─────────────────
if (empty($_SESSION['user']) && !empty($_COOKIE['remember_me'])) {
    [$selector, $validator] = explode(':', $_COOKIE['remember_me'] . ':');
    if ($selector && $validator) {
        $userModel = new Utilisateur();
        $token = $userModel->findTokenRappel($selector);

        if ($token && hash_equals($token['hashed_validator'], hash('sha256', $validator))) {
            $user = $userModel->find((int) $token['utilisateur_id']);
            if ($user && $user['est_actif']) {
                // Connexion automatique
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'nom' => $user['nom'],
                    'prenom' => $user['prenom'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                ];
                $userModel->enregistrerConnexion((int) $user['id']);
            }
        } else {
            // Token invalide ou expiré : on nettoie
            setcookie('remember_me', '', time() - 3600, '/');
            if ($token)
                $userModel->supprimerTokenRappelBySelector($selector);
        }
    }
}

// ── Includes globaux ──────────────────────────────────────
require_once ROOT_PATH . '/includes/helpers.php';
