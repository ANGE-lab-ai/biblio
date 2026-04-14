<?php
require_once ROOT_PATH . '/core/Controller.php';
require_once APP_PATH . '/Models/AuditLog.php';
require_once APP_PATH . '/Models/Utilisateur.php';

class AuditController extends Controller
{
    private AuditLog $auditLog;
    private Utilisateur $utilisateurs;

    public function __construct()
    {
        $this->auditLog = new AuditLog();
        $this->utilisateurs = new Utilisateur();
    }

    /**
     * Affiche l'historique des actions de l'utilisateur connecté
     */
    public function myHistory(): void
    {
        $this->requireAuth();
        
        $currentUser = Session::get('user');
        $userId = $currentUser['id'];
        
        // Pagination
        $page = (int)($_GET['page'] ?? 1);
        $limit = 30;
        $offset = ($page - 1) * $limit;
        
        // Récupérer les logs
        $logs = $this->auditLog->getUserLogs($userId, $limit, $offset);
        $total = $this->auditLog->countUserLogs($userId);
        $pages = ceil($total / $limit);
        
        // Filtre optionnel par type d'action
        $actionFilter = $_GET['action'] ?? null;
        
        $data = [
            'title' => 'Mon historique d\'actions',
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'actionFilter' => $actionFilter,
            'isAdmin' => $currentUser['role'] === 'admin'
        ];
        
        $this->render('audit/my-history', $data);
    }

    /**
     * Affiche tous les logs (réservé aux admins)
     */
    public function allLogs(): void
    {
        $this->requireAdmin();
        
        // Pagination
        $page = (int)($_GET['page'] ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;
        
        // Filtres optionnels
        $actionFilter = $_GET['action'] ?? null;
        $userFilter = $_GET['user'] ?? null;
        
        // Récupérer les logs
        $logs = $this->auditLog->getAllLogs(
            $limit, 
            $offset, 
            $actionFilter,
            $userFilter ? (int)$userFilter : null
        );
        
        $total = $this->auditLog->countAllLogs(
            $actionFilter,
            $userFilter ? (int)$userFilter : null
        );
        
        $pages = ceil($total / $limit);
        
        // Récupérer les utilisateurs pour le filtre
        $utilisateurs = $this->utilisateurs->getAll('nom ASC');
        
        // Statistiques
        $stats = $this->auditLog->getActionStats();
        
        $data = [
            'title' => 'Audit - tous les logs',
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'actionFilter' => $actionFilter,
            'userFilter' => $userFilter,
            'utilisateurs' => $utilisateurs,
            'stats' => $stats
        ];
        
        $this->render('audit/all-logs', $data);
    }

    /**
     * Affiche l'historique de connexion de l'utilisateur
     */
    public function myLoginHistory(): void
    {
        $this->requireAuth();
        
        $currentUser = Session::get('user');
        $userId = $currentUser['id'];
        
        // Pagination
        $page = (int)($_GET['page'] ?? 1);
        $limit = 30;
        $offset = ($page - 1) * $limit;
        
        // Récupérer les logs de connexion
        $logs = $this->auditLog->getLoginHistory($userId, $limit);
        
        $data = [
            'title' => 'Mon historique de connexion',
            'logs' => $logs,
            'currentUser' => $currentUser
        ];
        
        $this->render('audit/my-login-history', $data);
    }

    /**
     * Affiche l'historique de connexion de tous les utilisateurs (admin)
     */
    public function loginHistory(): void
    {
        $this->requireAdmin();
        
        // Pagination
        $page = (int)($_GET['page'] ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;
        
        // Récupérer les logs de connexion
        $logs = $this->auditLog->getAllLoginHistory($limit, $offset);
        $total = $this->auditLog->count('action IN ("login_success", "login_failed", "logout")');
        $pages = ceil($total / $limit);
        
        $data = [
            'title' => 'Historique de connexion - audit',
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'pages' => $pages
        ];
        
        $this->render('audit/login-history', $data);
    }

    /**
     * Affiche les actions CRUD d'un utilisateur
     */
    public function userActions(): void
    {
        $this->requireAuth();
        
        $currentUser = Session::get('user');
        $userId = $currentUser['id'];
        
        // Pagination
        $page = (int)($_GET['page'] ?? 1);
        $limit = 30;
        $offset = ($page - 1) * $limit;
        
        // Récupérer les actions CRUD
        $logs = $this->auditLog->getCrudActions($userId, $limit, $offset);
        
        $data = [
            'title' => 'Mes actions (CRUD)',
            'logs' => $logs,
            'page' => $page,
            'currentUser' => $currentUser
        ];
        
        $this->render('audit/user-actions', $data);
    }

    /**
     * Affiche les actions CRUD de tous les utilisateurs (admin)
     */
    public function allActions(): void
    {
        $this->requireAdmin();
        
        // Pagination
        $page = (int)($_GET['page'] ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;
        
        // Filtres
        $userFilter = $_GET['user'] ?? null;
        
        // Récupérer les logs
        $logs = $this->auditLog->getAllCrudActions(
            $limit,
            $offset,
            $userFilter ? (int)$userFilter : null
        );
        
        $total = $this->auditLog->countAllCrudActions(
            $userFilter ? (int)$userFilter : null
        );
        $pages = ceil($total / $limit);
        
        // Récupérer les utilisateurs
        $utilisateurs = $this->utilisateurs->getAll('nom ASC');
        
        $data = [
            'title' => 'Actions CRUD - audit',
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'userFilter' => $userFilter,
            'utilisateurs' => $utilisateurs
        ];
        
        $this->render('audit/all-actions', $data);
    }

    /**
     * Affiche les actions sensibles (admin)
     */
    public function sensitiveActions(): void
    {
        $this->requireAdmin();
        
        // Pagination
        $page = (int)($_GET['page'] ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;
        
        // Récupérer les logs sensibles
        $logs = $this->auditLog->getSensitiveActions($limit, $offset);
        $total = $this->auditLog->countSensitiveActions();
        $pages = ceil($total / $limit);
        
        $data = [
            'title' => 'Actions sensibles - audit',
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'pages' => $pages
        ];
        
        $this->render('audit/sensitive-actions', $data);
    }

    /**
     * Liste des utilisateurs avec leurs stats d'audit (admin)
     */
    public function allUsers(): void
    {
        $this->requireAdmin();
        
        // Récupérer tous les utilisateurs
        $utilisateurs = $this->utilisateurs->all();
        
        // Ajouter les stats d'audit pour chaque utilisateur
        foreach ($utilisateurs as &$user) {
            $user['total_logs'] = $this->auditLog->countUserLogs($user['id']);
            $user['last_action'] = $this->auditLog->getLastAction($user['id']);
        }
        
        // Trier par activité récente
        usort($utilisateurs, function ($a, $b) {
            $lastA = strtotime($a['last_action']['created_at'] ?? '1970-01-01');
            $lastB = strtotime($b['last_action']['created_at'] ?? '1970-01-01');
            return $lastB - $lastA;
        });
        
        $data = [
            'title' => 'Utilisateurs - audit',
            'utilisateurs' => $utilisateurs
        ];
        
        $this->render('audit/all-users', $data);
    }

    /**
     * Export des logs en CSV (admin)
     */
    public function exportCsv(): void
    {
        $this->requireAdmin();
        
        $logs = $this->auditLog->getAllLogs(10000, 0);
        
        // Headers pour le téléchargement
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="audit_logs_' . date('Y-m-d_H-i-s') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
        
        // En-têtes
        fputcsv($output, ['ID', 'Utilisateur', 'Email', 'Action', 'Contexte', 'IP', 'Date'], ';');
        
        // Données
        foreach ($logs as $log) {
            fputcsv($output, [
                $log['id'],
                $log['nom'] ?? 'Anonyme',
                $log['email'] ?? '',
                $log['action'],
                $log['contexte'] ?? '',
                $log['ip_address'],
                date('d/m/Y H:i:s', strtotime($log['created_at']))
            ], ';');
        }
        
        fclose($output);
        exit;
    }

    /**
     * Voir les logs d'un utilisateur spécifique (admin)
     */
    public function userDetail(int $id): void
    {
        $this->requireAdmin();
        
        $user = $this->utilisateurs->find($id);
        if (!$user) {
            http_response_code(404);
            $this->render('errors/404');
            return;
        }
        
        // Pagination
        $page = (int)($_GET['page'] ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;
        
        // Récupérer les logs de cet utilisateur
        $logs = $this->auditLog->getUserLogs($id, $limit, $offset);
        $total = $this->auditLog->countUserLogs($id);
        $pages = ceil($total / $limit);
        
        $data = [
            'title' => 'Audit de ' . $user['nom'],
            'user' => $user,
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'pages' => $pages
        ];
        
        $this->render('audit/user-detail', $data);
    }
}
