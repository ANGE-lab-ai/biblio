<?php
/**
 * Middleware d'Administration
 */
class AdminMiddleware
{
    public static function check(): void
    {
        // 1. D'abord être connecté
        AuthMiddleware::check();

        // 2. Ensuite vérifier le rôle
        $user = Session::get('user');
        if ($user['role'] !== 'admin') {
            http_response_code(403);
            require APP_PATH . '/Views/errors/403.php';
            exit;
        }
    }
}
