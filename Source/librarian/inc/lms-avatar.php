<?php
/**
 * Avatar « initiale » : remplace la photo de profil par un cercle coloré
 * portant la première lettre du nom de l'utilisateur.
 *
 * La couleur est déterministe : dérivée d'un hachage du nom, l'avatar d'un
 * utilisateur donné est toujours identique d'une page à l'autre.
 */

if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'] ?? '')) {
    http_response_code(403);
    exit;
}

/** Retourne la première lettre affichable d'un nom (gestion des accents). */
function lms_avatar_initial($name)
{
    $name = trim((string) $name);
    if ($name === '') {
        return '?';
    }

    // Décompose les caractères accentués (« É » -> « E » + accent) pour
    // récupérer une lettre ASCII : pas besoin de l'extension mbstring.
    if (function_exists('iconv')) {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        if (is_string($ascii) && $ascii !== '') {
            $name = $ascii;
        }
    }

    // Retire guillemets/diérèses résiduels laissés par TRANSLIT (« 'E », « :e »…)
    // puis saute espaces et ponctuation de début avant de prendre l'initiale.
    $letter = strtoupper($name);
    $letter = preg_replace('/^[^A-Za-z0-9]+/', '', $letter);
    $letter = substr($letter, 0, 1);
    if ($letter === false || $letter === null || $letter === '' || !preg_match('/[A-Z0-9]/', $letter)) {
        return '?';
    }

    return $letter;
}

/** Couleur de fond de l'avatar, déterministe pour un nom donné. */
function lms_avatar_color($name)
{
    $palette = array(
        '#4f7cff', // bleu
        '#18a877', // vert
        '#f0654f', // corail
        '#e8983a', // orange
        '#a06ff2', // violet
        '#1fb6c9', // turquoise
        '#e05a92', // rose
        '#7a86eb', // indigo
    );

    $index = hexdec(substr(md5((string) $name), 0, 8)) % count($palette);

    return $palette[$index];
}

/**
 * HTML de l'avatar d'un utilisateur.
 *
 * @param string $name  Nom complet ou identifiant affiché.
 * @param string $class Classes CSS supplémentaires.
 */
function lms_avatar($name, $class = '')
{
    $initial = lms_avatar_initial($name);
    $color   = lms_avatar_color($name);
    $class   = trim('lms-avatar ' . (string) $class);

    return '<span class="' . e($class) . '" style="background-color:' . e($color) . '">'
        . e($initial)
        . '</span>';
}
