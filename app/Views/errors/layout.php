<?php
// ============================================================
//  app/Views/errors/layout.php
//  Layout minimaliste pour les erreurs (utilise main.php)
// ============================================================
$title = $title ?? 'Erreur';
ob_start();
require APP_PATH . '/Views/' . $view . '.php';
$content = ob_get_clean();

require APP_PATH . '/Views/layouts/main.php';
