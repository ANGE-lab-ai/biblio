<?php
// ============================================================
//  public/index.php — Front Controller (point d'entrée unique)
// ============================================================
declare(strict_types=1);

// Constante de sécurité : empêche l'inclusion directe de bootstrap.php
define('ROOT_PATH_DEFINED', true);

// Résolution du chemin racine depuis /public
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');

// Chargement du bootstrap (config + session + autoload + helpers)
require_once ROOT_PATH . '/bootstrap.php';

// ── Définition des routes ────────────────────────────────────
$router = new Router();

// Accueil
$router->get('/', 'LivreController', 'index');
$router->get('/dashboard', 'DashboardController', 'index');

// Catalogue
$router->get('/livres', 'LivreController', 'index');
$router->get('/livres/:id', 'LivreController', 'show');
$router->get('/livres/:id/lire', 'LivreController', 'lire');
$router->get('/api/livres/search', 'LivreController', 'searchAjax');

// Authentification
$router->get('/auth/login', 'AuthController', 'loginForm');
$router->post('/auth/login', 'AuthController', 'login');
$router->get('/auth/register', 'AuthController', 'registerForm');
$router->post('/auth/register', 'AuthController', 'register');
$router->get('/auth/logout', 'AuthController', 'logout');

// Espace utilisateur
$router->get('/profil', 'UtilisateurController', 'profil');
$router->post('/profil', 'UtilisateurController', 'updateProfil');
$router->get('/emprunts', 'BorrowController', 'index');
$router->post('/emprunts/creer', 'BorrowController', 'creer');
$router->post('/emprunts/:id/retour', 'BorrowController', 'retour');
$router->get('/reservations', 'ReservationController', 'mesReservations');
$router->post('/reservations/creer', 'ReservationController', 'creer');
$router->post('/reservations/:id/annuler', 'ReservationController', 'annuler');

// Administration
$router->get('/admin', 'AdminController', 'dashboard');
$router->get('/admin/validations', 'AdminController', 'validations');
$router->post('/admin/clear-cache', 'AdminController', 'clearCache');
$router->get('/admin/livres', 'AdminController', 'livres');
$router->get('/admin/livres/creer', 'AdminController', 'creerLivre');
$router->post('/admin/livres/creer', 'AdminController', 'saveLivre');
$router->get('/admin/livres/:id/edit', 'AdminController', 'editLivre');
$router->post('/admin/livres/:id/edit', 'AdminController', 'updateLivre');
$router->post('/admin/livres/:id/delete', 'AdminController', 'deleteLivre');
$router->get('/admin/utilisateurs', 'AdminController', 'utilisateurs');
$router->get('/admin/utilisateurs/creer', 'AdminController', 'creerUtilisateur');
$router->post('/admin/utilisateurs/creer', 'AdminController', 'saveUtilisateur');
$router->get('/admin/utilisateurs/:id/edit', 'AdminController', 'editUtilisateur');
$router->post('/admin/utilisateurs/:id/edit', 'AdminController', 'updateUtilisateur');
$router->post('/admin/utilisateurs/:id/delete', 'AdminController', 'deleteUtilisateur');
$router->post('/admin/utilisateurs/:id/activer', 'AdminController', 'activerUtilisateur');
$router->post('/admin/utilisateurs/:id/refuser', 'AdminController', 'refuserUtilisateur');
$router->get('/admin/emprunts', 'AdminController', 'emprunts');
$router->get('/admin/emprunts/pending-returns', 'AdminController', 'pendingReturns');
$router->post('/admin/emprunts/:id/valider', 'AdminController', 'validerEmprunt');
$router->post('/admin/emprunts/:id/refuser', 'AdminController', 'refuserEmprunt');
$router->post('/admin/emprunts/:id/retour', 'AdminController', 'forceReturn');
$router->post('/admin/emprunts/:id/prolonger', 'AdminController', 'prolonger');
$router->post('/admin/emprunts/:id/validate-return', 'AdminController', 'validateReturn');
$router->post('/admin/emprunts/:id/reject-return', 'AdminController', 'rejectReturn');
$router->get('/admin/avis', 'AdminController', 'avis');
$router->post('/admin/avis/approuver', 'AdminController', 'approuverAvis');
$router->post('/admin/avis/supprimer', 'AdminController', 'supprimerAvis');

// Favoris
$router->get('/favoris', 'FavoriteController', 'index');
$router->post('/favoris/toggle', 'FavoriteController', 'toggle');

// Exports
$router->get('/admin/export/livres', 'ExportController', 'booksPdf');
$router->get('/admin/export/emprunts', 'ExportController', 'borrowsCsv');
$router->get('/emprunts/:id/recu', 'ExportController', 'receipt');

$router->get('/admin/avis', 'AdminController', 'avis');
$router->post('/admin/avis/approuver', 'AdminController', 'approuverAvis');
$router->post('/admin/avis/supprimer', 'AdminController', 'supprimerAvis');

// Admin - Profils
$router->get('/admin/profiles', 'ProfileController', 'index');
$router->get('/admin/profiles/create', 'ProfileController', 'create');
$router->post('/admin/profiles/store', 'ProfileController', 'store');
$router->get('/admin/profiles/:id/edit', 'ProfileController', 'edit');
$router->post('/admin/profiles/:id/update', 'ProfileController', 'update');
$router->post('/admin/profiles/:id/delete', 'ProfileController', 'delete');

// Admin - Catégories & Auteurs
$router->get('/admin/categories', 'AdminController', 'categories');
$router->post('/admin/categories', 'AdminController', 'saveCategory');
$router->post('/admin/categories/:id/delete', 'AdminController', 'deleteCategory');
$router->get('/admin/auteurs', 'AdminController', 'auteurs');
$router->post('/admin/auteurs', 'AdminController', 'saveAuteur');
$router->post('/admin/auteurs/:id/delete', 'AdminController', 'deleteAuteur');

// Public - Navigation par taxonomie
$router->get('/categories', 'CategoryController', 'index');
$router->get('/categories/:id', 'CategoryController', 'show');
$router->get('/auteurs', 'AuteurController', 'index');
$router->get('/auteurs/:id', 'AuteurController', 'show');

// Audit - Historiques et logs
// Utilisateur
$router->get('/audit/mon-historique', 'AuditController', 'myHistory');
$router->get('/audit/mes-connexions', 'AuditController', 'myLoginHistory');
$router->get('/audit/mes-actions', 'AuditController', 'userActions');

// Admin
$router->get('/admin/audit', 'AuditController', 'allLogs');
$router->get('/admin/audit/connexions', 'AuditController', 'loginHistory');
$router->get('/admin/audit/actions', 'AuditController', 'allActions');
$router->get('/admin/audit/sensibles', 'AuditController', 'sensitiveActions');
$router->get('/admin/audit/utilisateurs', 'AuditController', 'allUsers');
$router->get('/admin/audit/utilisateur/:id', 'AuditController', 'userDetail');
$router->get('/admin/audit/export', 'AuditController', 'exportCsv');

// ── Dispatch ────────────────────────────────────────────────
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$httpMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// Support de _method pour simuler PUT/DELETE depuis les formulaires HTML
if ($httpMethod === 'POST' && isset($_POST['_method'])) {
    $override = strtoupper(trim($_POST['_method']));
    if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
        $httpMethod = $override;
    }
}

$router->dispatch($uri, $httpMethod);
