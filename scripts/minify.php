<?php
/**
 * scripts/minify.php
 * Script de minification simple pour CSS et JS
 */

define('ROOT_PATH', dirname(__DIR__));

function minifyCSS(string $css): string
{
    // Supprimer les commentaires
    $css = preg_replace('!/\*[^*]*\*+([^/*][^*]*\*+)*/!', '', $css);
    // Supprimer les espaces inutiles
    $css = str_replace(["\r\n", "\r", "\n", "\t", '  ', '    ', '    '], '', $css);
    $css = str_replace([' {', '{ '], '{', $css);
    $css = str_replace([' }', '} '], '}', $css);
    $css = str_replace([' :', ': '], ':', $css);
    $css = str_replace([' ;', '; '], ';', $css);
    $css = str_replace([' ,', ', '], ',', $css);
    return trim($css);
}

function minifyJS(string $js): string
{
    // Minification JS très basique (regex simple)
    // Note: un vrai minifier comme Terser est préférable, mais ici on fait du "vanilla"
    $js = preg_replace('!/\*[^*]*\*+([^/*][^*]*\*+)*/!', '', $js); // Commentaires multi-lignes
    $js = preg_replace('!//.*!', '', $js); // Commentaires mono-ligne
    $js = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $js);
    $js = preg_replace('!\s+!', ' ', $js);
    return trim($js);
}

// Minification du CSS
$cssFile = ROOT_PATH . '/public/assets/css/app.css';
if (file_exists($cssFile)) {
    $minified = minifyCSS(file_get_contents($cssFile));
    file_put_contents(ROOT_PATH . '/public/assets/css/app.min.css', $minified);
    echo "CSS minifié avec succès.\n";
}

// Minification du JS
$jsFile = ROOT_PATH . '/public/assets/js/app.js';
if (file_exists($jsFile)) {
    $minified = minifyJS(file_get_contents($jsFile));
    file_put_contents(ROOT_PATH . '/public/assets/js/app.min.js', $minified);
    echo "JS minifié avec succès.\n";
}
