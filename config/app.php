<?php
// ============================================================
//  config/app.php
//  Constantes globales de l'application
// ============================================================
declare(strict_types=1);

// ── Environnement ──────────────────────────────────────────
define('APP_ENV', (string) (getenv('APP_ENV') ?: 'development'));
define('APP_DEBUG', APP_ENV !== 'production');

// ── Identité de l'application ──────────────────────────────
define('APP_NAME', 'Bibliothèque Numérique');
define('APP_VERSION', '1.0.0');
define('APP_LOCALE', 'fr_FR');
define('APP_TIMEZONE', 'Europe/Paris');

date_default_timezone_set(APP_TIMEZONE);
setlocale(LC_TIME, APP_LOCALE . '.UTF-8', APP_LOCALE);

// ── URL & chemins absolus ─────────────────────────────────
// APP_URL : base publique accessible par le navigateur
define('APP_URL', rtrim((string) (getenv('APP_URL') ?: 'http://localhost/biblio'), '/'));

// ROOT_PATH : racine du projet (parent de /public)
if (!defined('ROOT_PATH'))
    define('ROOT_PATH', dirname(__DIR__));
if (!defined('APP_PATH'))
    define('APP_PATH', ROOT_PATH . '/app');
if (!defined('CONFIG_PATH'))
    define('CONFIG_PATH', ROOT_PATH . '/config');
if (!defined('PUBLIC_PATH'))
    define('PUBLIC_PATH', ROOT_PATH . '/public');
if (!defined('UPLOAD_PATH'))
    define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');
if (!defined('LOG_PATH'))
    define('LOG_PATH', ROOT_PATH . '/logs');

// ── Clé secrète (sessions, CSRF, tokens) ─────────────────
// En production, définir APP_SECRET dans .env avec une valeur forte et aléatoire :
//   php -r "echo bin2hex(random_bytes(32));"
define('APP_SECRET', (string) (getenv('APP_SECRET') ?: 'change-me-in-production'));
define('SESSION_SECRET', hash_hmac('sha256', 'session', APP_SECRET));
define('CSRF_SECRET', hash_hmac('sha256', 'csrf', APP_SECRET));

// ── Sessions ──────────────────────────────────────────────
define('SESSION_LIFETIME', 7200);      // 2 heures d'inactivité max

// ── Règles métier — Emprunts ──────────────────────────────
define('DUREE_EMPRUNT_JOURS', 14);
define('MAX_RENOUVELLEMENTS', 2);
define('MAX_EMPRUNTS_SIMULTANES', 5);
define('DELAI_RESERVATION_JOURS', 3);  // Délai pour venir chercher le livre
define('AMENDE_PAR_JOUR', 0.20);  // En euros

// ── Uploads ──────────────────────────────────────────────
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);  // 5 Mo
define('ALLOWED_IMG_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_DOC_TYPES', ['application/pdf', 'application/epub+zip']);

// ── Pagination ────────────────────────────────────────────
define('ITEMS_PER_PAGE', 12);

// ── En-têtes de sécurité HTTP ─────────────────────────────
// Envoyés via Apache (.htaccess) ; ici en fallback PHP
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    if (APP_ENV === 'production') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
