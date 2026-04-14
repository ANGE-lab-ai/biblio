<?php
// ============================================================
//  Fonctions utilitaires globales
// ============================================================

/** Échappe une chaîne pour l'affichage HTML */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Génère une URL absolue */
function url(string $path = ''): string
{
    return APP_URL . '/' . ltrim($path, '/');
}

/** URL d'un asset (CSS, JS, image) */
function asset(string $path): string
{
    return APP_URL . '/assets/' . ltrim($path, '/');
}

/** URL d'un fichier uploadé */
function upload(string $path): string
{
    return APP_URL . '/uploads/' . ltrim($path, '/');
}

/** Génère un token CSRF et le stocke en session */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Champ hidden CSRF prêt à insérer dans un formulaire */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/** Vérifie le token CSRF (à appeler dans les contrôleurs POST) */
function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit('Action non autorisée (CSRF).');
    }
}

/** Formate une date en français */
function dateFr(string|null $date, string $format = 'd/m/Y'): string
{
    if (!$date)
        return '—';
    return (new DateTime($date))->format($format);
}

/** Tronque un texte */
function truncate(string $text, int $length = 150, string $suffix = '…'): string
{
    if (mb_strlen($text) <= $length)
        return $text;
    return mb_substr($text, 0, $length) . $suffix;
}

/** Retourne le badge HTML d'un statut d'emprunt */
function badgeStatut(string $statut): string
{
    $map = [
        'en_cours' => ['label' => 'En cours', 'class' => 'badge--blue'],
        'rendu' => ['label' => 'Rendu', 'class' => 'badge--green'],
        'en_retard' => ['label' => 'En retard', 'class' => 'badge--red'],
        'perdu' => ['label' => 'Perdu', 'class' => 'badge--gray'],
    ];
    $info = $map[$statut] ?? ['label' => $statut, 'class' => ''];
    return '<span class="badge ' . $info['class'] . '">' . $info['label'] . '</span>';
}
