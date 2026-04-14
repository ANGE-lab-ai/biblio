<?php
/**
 * Middleware d'Authentification
 */
class AuthMiddleware
{
    public static function check(): void
    {
        if (!Session::has('user')) {
            Session::flash('info', 'Veuillez vous connecter pour accéder à cette page.');
            header('Location: ' . APP_URL . '/auth/login');
            exit;
        }
    }
}
