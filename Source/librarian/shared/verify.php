<?php
require_once __DIR__ . '/inc/connection.php';
require_once __DIR__ . '/config.php';

if (isset($_GET['vkey'])) {
    $vkey = (string) $_GET['vkey'];

    // The verification key is unique in `users`, so the ?role= parameter is
    // no longer needed to locate the account (kept for old links only).
    $updated = q(
        "update users
         set email_verified = 1, verification_key = NULL
         where verification_key = ? and email_verified = 0",
        array($vkey)
    )->rowCount() > 0;

    if ($updated) {
        header('location: verification.php');
        exit;
    }
    echo "Ce compte est invalide ou déjà vérifié.";
    exit;
}
die("Une erreur est survenue");
