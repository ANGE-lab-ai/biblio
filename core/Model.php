<?php
// ============================================================
//  core/Model.php
//  Modèle de base — utilise l'API complète de Database
// ============================================================
declare(strict_types=1);

abstract class Model
{
    protected Database $db;
    protected string $table = '';
    protected string $pk = 'id';

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── CRUD de base ─────────────────────────────────────────

    /** Retourne tous les enregistrements */
    public function all(string $orderBy = ''): array
    {
        $sql = "SELECT * FROM {$this->table}";
        if ($orderBy)
            $sql .= " ORDER BY {$orderBy}";
        return $this->db->fetchAll($sql);
    }

    /** Trouve un enregistrement par sa clé primaire */
    public function find(int $id): array|false
    {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE {$this->pk} = ?",
            [$id]
        );
    }

    /** Retourne le premier enregistrement correspondant à une condition */
    public function findBy(string $column, mixed $value): array|false
    {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE {$column} = ? LIMIT 1",
            [$value]
        );
    }

    /** Retourne tous les enregistrements correspondant à une condition */
    public function findAllBy(string $column, mixed $value, string $orderBy = ''): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = ?";
        if ($orderBy)
            $sql .= " ORDER BY {$orderBy}";
        return $this->db->fetchAll($sql, [$value]);
    }

    /** Compte les enregistrements (avec condition optionnelle) */
    public function count(string $where = '', array $params = []): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        if ($where)
            $sql .= " WHERE {$where}";
        return (int) $this->db->fetchColumn($sql, $params);
    }

    /** Vérifie si un enregistrement existe */
    public function exists(string $column, mixed $value, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE {$column} = ?";
        $params = [$value];
        if ($excludeId !== null) {
            $sql .= " AND {$this->pk} != ?";
            $params[] = $excludeId;
        }
        return (bool) $this->db->fetchColumn($sql . ' LIMIT 1', $params);
    }

    /** Supprime un enregistrement par sa clé primaire */
    public function delete(int $id): bool
    {
        return $this->db->execute(
            "DELETE FROM {$this->table} WHERE {$this->pk} = ?",
            [$id]
        ) > 0;
    }

    // ── Helpers requêtes ─────────────────────────────────────

    /**
     * Construit et exécute un INSERT à partir d'un tableau associatif.
     * Retourne l'identifiant généré.
     *
     * Usage :
     *   $id = $this->insertRow(['titre' => 'PHP avancé', 'est_actif' => true]);
     */
    protected function insertRow(array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $places = implode(', ', array_fill(0, count($data), '?'));
        return $this->db->insert(
            "INSERT INTO {$this->table} ({$columns}) VALUES ({$places})",
            array_values($data)
        );
    }

    /**
     * Construit et exécute un UPDATE à partir d'un tableau associatif.
     * Retourne le nombre de lignes modifiées.
     *
     * Usage :
     *   $this->updateRow(['titre' => 'Nouveau titre'], 42);
     */
    protected function updateRow(array $data, int $id): int
    {
        $sets = implode(', ', array_map(fn($k) => "{$k} = ?", array_keys($data)));
        return $this->db->execute(
            "UPDATE {$this->table} SET {$sets} WHERE {$this->pk} = ?",
            [...array_values($data), $id]
        );
    }

    // ── Transactions ─────────────────────────────────────────

    /**
     * Exécute plusieurs opérations dans une transaction atomique.
     *
     * Usage :
     *   $this->transact(function () use ($livreId, $userId) {
     *       $this->db->execute("UPDATE livres SET exemplaires_dispo = exemplaires_dispo - 1 WHERE id = ?", [$livreId]);
     *       $this->db->insert("INSERT INTO emprunts (livre_id, utilisateur_id, ...) VALUES (?,?,NOW())", [$livreId, $userId]);
     *   });
     */
    protected function transact(callable $callback): mixed
    {
        return $this->db->transaction($callback);
    }
}
