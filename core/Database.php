<?php
// ============================================================
//  core/Database.php
//  Connexion PDO Singleton — API complète & sécurisée
// ============================================================
declare(strict_types=1);

class Database
{
    // ── Singleton ────────────────────────────────────────────
    private static ?self $instance = null;
    private PDO $pdo;

    /** Statistiques de requêtes (dev uniquement) */
    private static int $queryCount = 0;
    private static array $queryLog = [];

    private function __construct()
    {
        $this->pdo = $this->connect();
    }

    private function __clone()
    {
    }

    /** Retourne l'instance unique */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /** Réinitialise la connexion (tests unitaires) */
    public static function reset(): void
    {
        self::$instance = null;
        self::$queryCount = 0;
        self::$queryLog = [];
    }

    /** Accès direct à l'objet PDO sous-jacent */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    // ── Connexion ────────────────────────────────────────────

    private function connect(): PDO
    {
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER'] as $c) {
            if (!defined($c) || constant($c) === '') {
                throw new \RuntimeException("Constante de base de données manquante : {$c}");
            }
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, DB_OPTIONS);

            // Synchro timezone MySQL ↔ PHP
            $offset = (new \DateTimeZone(APP_TIMEZONE))
                ->getOffset(new \DateTime('now', new \DateTimeZone('UTC')));
            $sign = $offset >= 0 ? '+' : '-';
            $abs = abs($offset);
            $pdo->exec(sprintf(
                "SET time_zone = '%s%02d:%02d'",
                $sign,
                intdiv($abs, 3600),
                ($abs % 3600) / 60
            ));

            return $pdo;

        } catch (\PDOException $e) {
            $this->logError('Connexion échouée', $e);

            if (APP_DEBUG) {
                throw new \RuntimeException(
                    'Connexion DB : ' . $e->getMessage(),
                    (int) $e->getCode(),
                    $e
                );
            }
            http_response_code(500);
            exit('Service temporairement indisponible.');
        }
    }

    // ── API Requêtes ─────────────────────────────────────────

    /**
     * Exécute une requête préparée et retourne le Statement.
     *
     * Usage :
     *   $db->query("SELECT * FROM livres WHERE titre LIKE ?", ['%php%']);
     *
     * @param  string $sql    Requête SQL avec marqueurs ?  ou :nom
     * @param  array  $params Valeurs liées (jamais interpolées)
     * @return \PDOStatement
     */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        $start = hrtime(true);

        try {
            $stmt = $this->pdo->prepare($sql);
            $this->bindParams($stmt, $params);
            $stmt->execute();
        } catch (\PDOException $e) {
            $this->logError("Erreur requête : {$sql}", $e);
            throw new \RuntimeException(
                APP_DEBUG ? "Erreur SQL : {$e->getMessage()}" : 'Erreur base de données.',
                (int) $e->getCode(),
                $e
            );
        }

        // Statistiques en mode dev
        if (APP_DEBUG) {
            self::$queryCount++;
            self::$queryLog[] = [
                'sql' => $sql,
                'params' => $params,
                'ms' => round((hrtime(true) - $start) / 1e6, 2),
            ];
        }

        return $stmt;
    }

    /**
     * Retourne UNE seule ligne (ou false si absente).
     *
     * Usage :
     *   $livre = $db->fetch("SELECT * FROM livres WHERE id = ?", [42]);
     */
    public function fetch(string $sql, array $params = []): array|false
    {
        return $this->query($sql, $params)->fetch();
    }

    /**
     * Retourne TOUTES les lignes.
     *
     * Usage :
     *   $livres = $db->fetchAll("SELECT * FROM livres WHERE est_actif = 1");
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Retourne la valeur de la première colonne de la première ligne.
     * Pratique pour COUNT, SUM, MAX…
     *
     * Usage :
     *   $total = $db->fetchColumn("SELECT COUNT(*) FROM livres");
     */
    public function fetchColumn(string $sql, array $params = [], int $column = 0): mixed
    {
        return $this->query($sql, $params)->fetchColumn($column);
    }

    /**
     * INSERT / UPDATE / DELETE — retourne le nombre de lignes affectées.
     *
     * Usage :
     *   $nb = $db->execute("DELETE FROM emprunts WHERE statut = ?", ['rendu']);
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * INSERT — retourne l'identifiant auto-incrémenté généré.
     *
     * Usage :
     *   $id = $db->insert("INSERT INTO livres (titre) VALUES (?)", ['Le Petit Prince']);
     */
    public function insert(string $sql, array $params = []): int
    {
        $this->query($sql, $params);
        return (int) $this->pdo->lastInsertId();
    }

    // ── Transactions ─────────────────────────────────────────

    /**
     * Démarre une transaction.
     *
     * Usage :
     *   $db->beginTransaction();
     *   try {
     *       $db->execute(...);
     *       $db->execute(...);
     *       $db->commit();
     *   } catch (\Throwable $e) {
     *       $db->rollback();
     *       throw $e;
     *   }
     */
    public function beginTransaction(): void
    {
        if ($this->pdo->inTransaction()) {
            throw new \LogicException('Une transaction est déjà en cours.');
        }
        $this->pdo->beginTransaction();
    }

    public function commit(): void
    {
        if (!$this->pdo->inTransaction()) {
            throw new \LogicException('Aucune transaction active à commiter.');
        }
        $this->pdo->commit();
    }

    public function rollback(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

    /**
     * Exécute un callable dans une transaction et gère automatiquement
     * le commit/rollback.
     *
     * Usage :
     *   $db->transaction(function () use ($db, $livreId, $userId) {
     *       $db->execute("UPDATE livres SET exemplaires_dispo = ...", [...]);
     *       $db->insert("INSERT INTO emprunts ...", [...]);
     *   });
     */
    public function transaction(callable $callback): mixed
    {
        $this->beginTransaction();
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // ── Helpers ──────────────────────────────────────────────

    /**
     * Lie les paramètres avec le bon type PDO.
     * Protège contre les injections SQL en n'interpolant jamais les valeurs.
     */
    private function bindParams(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $key => $value) {
            $placeholder = is_int($key) ? $key + 1 : ':' . ltrim((string) $key, ':');

            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                is_null($value) => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };

            $stmt->bindValue($placeholder, $value, $type);
        }
    }

    /**
     * Journalise une erreur PDO sans exposer les credentials.
     */
    private function logError(string $context, \PDOException $e): void
    {
        $msg = sprintf(
            "[%s] [DB] %s — Code: %s — %s\n",
            date('Y-m-d H:i:s'),
            $context,
            $e->getCode(),
            $e->getMessage()
        );
        error_log($msg, 3, LOG_PATH . '/app_error.log');
    }

    // ── Introspection (dev) ───────────────────────────────────

    /** Nombre total de requêtes exécutées dans la requête HTTP courante */
    public static function getQueryCount(): int
    {
        return self::$queryCount;
    }

    /** Journal des requêtes exécutées (mode debug uniquement) */
    public static function getQueryLog(): array
    {
        return self::$queryLog;
    }
}
