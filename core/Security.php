<?php
// ============================================================
//  core/Security.php — Utilitaires de sécurité avancés
// ============================================================
declare(strict_types=1);

class Security
{
    /**
     * Limite le taux de requêtes pour prévenir le brute-force.
     */
    public static function rateLimit(string $key, int $limit = 5, int $seconds = 60): void
    {
        $sessionKey = "_rate_limit_{$key}";
        $now = time();

        $history = Session::get($sessionKey, []);

        // Nettoyage de l'historique expiré
        $history = array_filter($history, fn($ts) => $ts > ($now - $seconds));

        if (count($history) >= $limit) {
            http_response_code(429);
            exit("Trop de requêtes. Veuillez réessayer dans quelques instants.");
        }

        $history[] = $now;
        Session::set($sessionKey, $history);
    }

    /**
     * Enregistre une action sensible dans les logs d'audit.
     */
    public static function logAction(string $action, ?string $context = null): void
    {
        try {
            $db = Database::getInstance();
            $userId = Session::get('user')['id'] ?? null;
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

            $sql = "INSERT INTO audit_logs (utilisateur_id, action, contexte, ip_address, user_agent) 
                    VALUES (?, ?, ?, ?, ?)";
            $db->execute($sql, [$userId, $action, $context, $ip, $ua]);
        } catch (\Exception $e) {
            // On ne bloque pas l'application si les logs échouent
            error_log("Erreur Audit Log : " . $e->getMessage());
        }
    }

    /**
     * Définit les headers de sécurité HTTP globaux.
     */
    public static function setSecurityHeaders(): void
    {
        if (headers_sent())
            return;

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:;");

        if (APP_ENV === 'production') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
