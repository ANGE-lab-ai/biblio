<?php
// ============================================================
//  config/database.php
//  Configuration PDO — connexion MySQL sécurisée
// ============================================================
declare(strict_types=1);

// Lecture des variables d'environnement avec valeurs par défaut
define('DB_HOST', (string) (getenv('DB_HOST') ?: 'localhost'));
define('DB_PORT', (string) (getenv('DB_PORT') ?: '3306'));
define('DB_NAME', (string) (getenv('DB_NAME') ?: 'biblio'));
define('DB_USER', (string) (getenv('DB_USER') ?: 'root'));
define('DB_PASS', (string) (getenv('DB_PASS') ?: ''));
define('DB_CHARSET', 'utf8mb4');

/**
 * Options PDO appliquées à chaque connexion :
 *  - ERRMODE_EXCEPTION  → toute erreur SQL lance une PDOException
 *  - FETCH_ASSOC        → tableaux associatifs par défaut
 *  - EMULATE_PREPARES   → false : vraies requêtes préparées côté serveur
 *  - MYSQL_ATTR_FOUND_ROWS → retourne le nb de lignes trouvées (pas juste affectées)
 */
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_PERSISTENT => false,       // Pas de connexions persistantes
    PDO::MYSQL_ATTR_FOUND_ROWS => true,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'",
]);
