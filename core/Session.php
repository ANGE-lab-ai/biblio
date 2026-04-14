<?php
// ============================================================
//  Gestionnaire de session & messages flash
// ============================================================

class Session
{
    /**
     * Initialise la session avec des paramètres de sécurité renforcés.
     * Appelé au démarrage du framework.
     */
    public static function init(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        // --- Paramètres INI ---
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_cookies', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);
        ini_set('session.sid_length', '64');
        ini_set('session.sid_bits_per_character', '6');

        if (APP_ENV === 'production') {
            ini_set('session.cookie_secure', '1');
        }

        session_name('BIBLIO_SESSION');
        session_set_cookie_params([
            'lifetime' => 0, // Session-only cookie
            'path' => '/',
            'domain' => NULL,
            'secure' => APP_ENV === 'production',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!session_start()) {
            throw new \RuntimeException("Impossible de démarrer la session.");
        }

        // --- Protections ---
        self::checkFingerprint();
        self::checkActivity();

        // Initialisation si nouvelle session
        if (empty($_SESSION['_initiated'])) {
            session_regenerate_id(true);
            $_SESSION['_initiated'] = true;
        }
    }

    /**
     * Vérifie si l'utilisateur a changé (IP / UA) pour prévenir le vol de session.
     */
    private static function checkFingerprint(): void
    {
        $fingerprint = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . SESSION_SECRET);

        if (isset($_SESSION['_fingerprint'])) {
            if ($_SESSION['_fingerprint'] !== $fingerprint) {
                self::destroy();
                self::init();
            }
        } else {
            $_SESSION['_fingerprint'] = $fingerprint;
        }
    }

    /**
     * Gère l'expiration automatique après inactivité.
     */
    private static function checkActivity(): void
    {
        if (isset($_SESSION['_last_activity'])) {
            if (time() - $_SESSION['_last_activity'] > SESSION_LIFETIME) {
                self::destroy();
                self::init();
            }
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function delete(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
            // Nettoyer le cookie côté client
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    // --- Messages flash ---

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][$type][] = $message;
    }

    public static function getFlash(string $type): array
    {
        $messages = $_SESSION['_flash'][$type] ?? [];
        unset($_SESSION['_flash'][$type]);
        return $messages;
    }

    public static function hasFlash(string $type): bool
    {
        return !empty($_SESSION['_flash'][$type]);
    }
}
