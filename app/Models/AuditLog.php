<?php
require_once ROOT_PATH . '/core/Model.php';

class AuditLog extends Model
{
    protected string $table = 'audit_logs';

    /**
     * Récupère tous les logs d'un utilisateur avec pagination
     */
    public function getUserLogs(int $userId, int $limit = 50, int $offset = 0): array
    {
        $sql = "SELECT al.*, u.nom, u.email 
                FROM {$this->table} al
                LEFT JOIN utilisateurs u ON al.utilisateur_id = u.id
                WHERE al.utilisateur_id = ?
                ORDER BY al.created_at DESC
                LIMIT ? OFFSET ?";
        return $this->db->fetchAll($sql, [$userId, $limit, $offset]);
    }

    /**
     * Compte les logs d'un utilisateur
     */
    public function countUserLogs(int $userId): int
    {
        return $this->count('utilisateur_id = ?', [$userId]);
    }

    /**
     * Récupère tous les logs avec pagination (pour admin)
     */
    public function getAllLogs(int $limit = 50, int $offset = 0, ?string $action = null, ?int $userId = null): array
    {
        $where = [];
        $params = [];

        if ($action) {
            $where[] = "al.action = ?";
            $params[] = $action;
        }

        if ($userId) {
            $where[] = "al.utilisateur_id = ?";
            $params[] = $userId;
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT al.*, u.nom, u.email 
                FROM {$this->table} al
                LEFT JOIN utilisateurs u ON al.utilisateur_id = u.id
                {$whereClause}
                ORDER BY al.created_at DESC
                LIMIT ? OFFSET ?";

        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Compte tous les logs (avec filtres optionnels)
     */
    public function countAllLogs(?string $action = null, ?int $userId = null): int
    {
        $where = [];
        $params = [];

        if ($action) {
            $where[] = "action = ?";
            $params[] = $action;
        }

        if ($userId) {
            $where[] = "utilisateur_id = ?";
            $params[] = $userId;
        }

        $whereClause = $where ? implode(' AND ', $where) : '';
        return $this->count($whereClause, $params);
    }

    /**
     * Récupère l'historique de connexion d'un utilisateur
     */
    public function getLoginHistory(int $userId, int $limit = 20): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE utilisateur_id = ? AND action IN ('login_success', 'login_failed', 'logout')
                ORDER BY created_at DESC
                LIMIT ?";
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }

    /**
     * Récupère l'historique de connexion de tous les utilisateurs
     */
    public function getAllLoginHistory(int $limit = 100, int $offset = 0): array
    {
        $sql = "SELECT al.*, u.nom, u.email 
                FROM {$this->table} al
                LEFT JOIN utilisateurs u ON al.utilisateur_id = u.id
                WHERE al.action IN ('login_success', 'login_failed', 'logout')
                ORDER BY al.created_at DESC
                LIMIT ? OFFSET ?";
        return $this->db->fetchAll($sql, [$limit, $offset]);
    }

    /**
     * Récupère les actions CRUD d'un utilisateur
     */
    public function getCrudActions(int $userId, int $limit = 50, int $offset = 0): array
    {
        $crudTypes = ['%_created', '%_updated', '%_deleted'];
        $where = ['utilisateur_id = ?'];
        $params = [$userId];

        // Construction dynamique pour les LIKE
        $crudConditions = array_map(fn() => 'action LIKE ?', $crudTypes);
        $where[] = '(' . implode(' OR ', $crudConditions) . ')';
        array_push($params, ...$crudTypes);

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT * FROM {$this->table}
                WHERE {$whereClause}
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Récupère les actions CRUD de tous les utilisateurs avec filtres
     */
    public function getAllCrudActions(int $limit = 50, int $offset = 0, ?int $userId = null): array
    {
        $crudTypes = ['%_created', '%_updated', '%_deleted'];
        $where = [];
        $params = [];

        // Actions de type CRUD
        $crudConditions = array_map(fn() => 'al.action LIKE ?', $crudTypes);
        $where[] = '(' . implode(' OR ', $crudConditions) . ')';
        array_push($params, ...$crudTypes);

        if ($userId) {
            $where[] = 'al.utilisateur_id = ?';
            $params[] = $userId;
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT al.*, u.nom, u.email 
                FROM audit_logs al
                LEFT JOIN utilisateurs u ON al.utilisateur_id = u.id
                WHERE {$whereClause}
                ORDER BY al.created_at DESC
                LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Compte les actions CRUD avec filtres optionnels
     */
    public function countAllCrudActions(?int $userId = null): int
    {
        $crudTypes = ['%_created', '%_updated', '%_deleted'];
        $where = [];
        $params = [];

        // Actions de type CRUD
        $crudConditions = array_map(fn() => 'action LIKE ?', $crudTypes);
        $where[] = '(' . implode(' OR ', $crudConditions) . ')';
        array_push($params, ...$crudTypes);

        if ($userId) {
            $where[] = 'utilisateur_id = ?';
            $params[] = $userId;
        }

        $whereClause = implode(' AND ', $where);
        return $this->count($whereClause, $params);
    }

    /**
     * Récupère les actions sensibles (login failed, account locked, etc.)
     */
    public function getSensitiveActions(int $limit = 100, int $offset = 0): array
    {
        $sensitiveActions = ['login_failed', 'login_blocked', 'login_inactive', 'logout', 'login_success'];
        $placeholders = implode(',', array_fill(0, count($sensitiveActions), '?'));

        $sql = "SELECT al.*, u.nom, u.email 
                FROM {$this->table} al
                LEFT JOIN utilisateurs u ON al.utilisateur_id = u.id
                WHERE al.action IN ({$placeholders})
                ORDER BY al.created_at DESC
                LIMIT ? OFFSET ?";

        $params = array_merge($sensitiveActions, [$limit, $offset]);
        return $this->db->fetchAll($sql, $params);
    }
    /**
     * Compte les actions sensibles
     */
    public function countSensitiveActions(): int
    {
        $sensitiveActions = ['login_failed', 'login_blocked', 'login_inactive', 'logout', 'login_success'];
        $placeholders = implode(',', array_fill(0, count($sensitiveActions), '?'));

        $sql = "SELECT COUNT(*) FROM {$this->table}
                WHERE action IN ({$placeholders})";

        return (int) $this->db->fetchColumn($sql, $sensitiveActions);
    }
    /**
     * Enregistre une action (wrapper pour Security::logAction)
     */
    public static function log(string $action, ?string $context = null): void
    {
        Security::logAction($action, $context);
    }

    /**
     * Récupère les statistiques des actions
     */
    public function getActionStats(?\DateTime $from = null, ?\DateTime $to = null): array
    {
        $where = [];
        $params = [];

        if ($from) {
            $where[] = "created_at >= ?";
            $params[] = $from->format('Y-m-d H:i:s');
        }

        if ($to) {
            $where[] = "created_at <= ?";
            $params[] = $to->format('Y-m-d H:i:s');
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT action, COUNT(*) as count 
                FROM {$this->table}
                {$whereClause}
                GROUP BY action
                ORDER BY count DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Supprime les logs anciens (pour la maintenance)
     */
    public function deleteOldLogs(int $daysOld = 90): int
    {
        $date = date('Y-m-d H:i:s', strtotime("-{$daysOld} days"));
        return $this->db->execute(
            "DELETE FROM {$this->table} WHERE created_at < ?",
            [$date]
        );
    }

    /**
     * Récupère la dernière action d'un utilisateur
     */
    public function getLastAction(int $userId): ?array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE utilisateur_id = ?
                ORDER BY created_at DESC
                LIMIT 1";
        
        $result = $this->db->fetchAll($sql, [$userId]);
        return $result[0] ?? null;
    }
}
