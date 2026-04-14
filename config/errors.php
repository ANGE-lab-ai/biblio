<?php
// ============================================================
//  config/errors.php
//  Gestion des erreurs — mode dev vs production
// ============================================================
declare(strict_types=1);

/**
 * Configure l'affichage et la journalisation des erreurs
 * selon l'environnement (APP_ENV).
 */
function initErrorHandling(): void
{
    if (APP_ENV === 'production') {
        // ── Production : cacher, journaliser ──────────────────
        error_reporting(E_ALL);                       // Capturer toutes les erreurs …
        ini_set('display_errors', '0');       // … mais NE PAS les afficher
        ini_set('display_startup_errors', '0');
        ini_set('log_errors', '1');
        ini_set('error_log', LOG_PATH . '/app_error.log');

        // Handler global : page d'erreur générique en 500
        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity))
                return false;
            $entry = sprintf(
                "[%s] [%s] %s in %s:%d\n",
                date('Y-m-d H:i:s'),
                errorSeverityLabel($severity),
                $message,
                $file,
                $line
            );
            error_log($entry, 3, LOG_PATH . '/app_error.log');
            return true;
        });

        set_exception_handler(function (Throwable $e): void {
            error_log(sprintf(
                "[%s] EXCEPTION %s: %s in %s:%d\nTrace:\n%s\n",
                date('Y-m-d H:i:s'),
                get_class($e),
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                $e->getTraceAsString()
            ), 3, LOG_PATH . '/app_error.log');

            // Page d'erreur générique pour l'utilisateur
            if (!headers_sent())
                http_response_code(500);

            $view = 'errors/500';
            $title = 'Erreur Serveur';
            require APP_PATH . '/Views/errors/layout.php';
            exit;
        });

    } else {
        // ── Développement : tout afficher ─────────────────────
        error_reporting(E_ALL);
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        ini_set('log_errors', '1');
        ini_set('error_log', LOG_PATH . '/dev_error.log');

        // En dev, les exceptions non catchées remontent nativement
        set_exception_handler(function (Throwable $e): void {
            echo '<pre style="background:#1e1e2e;color:#cdd6f4;padding:1rem;border-radius:4px;">';
            echo '<strong style="color:#f38ba8;">' . get_class($e) . '</strong>: ';
            echo htmlspecialchars($e->getMessage()) . "\n\n";
            echo '<span style="color:#a6e3a1;">Fichier :</span> ' . $e->getFile() . ':' . $e->getLine() . "\n\n";
            echo '<span style="color:#89b4fa;">Trace :</span>' . "\n";
            echo htmlspecialchars($e->getTraceAsString());
            echo '</pre>';
        });
    }
}

/** Convertit un niveau d'erreur PHP en chaîne lisible */
function errorSeverityLabel(int $severity): string
{
    return match (true) {
        (bool) ($severity & E_ERROR) => 'ERROR',
        (bool) ($severity & E_WARNING) => 'WARNING',
        (bool) ($severity & E_NOTICE) => 'NOTICE',
        (bool) ($severity & E_DEPRECATED) => 'DEPRECATED',
        (bool) ($severity & E_USER_ERROR) => 'USER_ERROR',
        (bool) ($severity & E_USER_WARNING) => 'USER_WARNING',
        (bool) ($severity & E_USER_NOTICE) => 'USER_NOTICE',
        default => 'UNKNOWN',
    };
}
