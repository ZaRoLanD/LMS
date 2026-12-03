<?php
/**
 * Exemple de configuration de production.
 *
 * Copier ce fichier en `config.local.php` (même dossier) sur le serveur, puis
 * renseigner les valeurs fournies par cPanel (MySQL® Databases). Le fichier
 * `config.local.php` est ignoré par Git : les identifiants ne sont jamais
 * versionnés.
 *
 * Les clés omises gardent leur valeur par défaut (voir inc/config.php).
 */

return array(
    // --- Base de données (cPanel : « Bases de données MySQL ») ---
    'db_host' => 'localhost',            // presque toujours « localhost » sur cPanel
    'db_name' => 'compte_lms',           // ex. utilisateur cPanel + nom de base
    'db_user' => 'compte_lms',           // ex. utilisateur cPanel + nom d'utilisateur
    'db_pass' => 'mot-de-passe-de-la-base',

    // --- URL publique (facultatif) ---
    // Vide = détectée automatiquement depuis la requête. À fixer si le site
    // est derrière un proxy ou servi sur plusieurs domaines.
    'base_url' => '',

    // --- E-mails ---
    // Doit appartenir au domaine hébergé, sinon les messages partent en spam
    // ou sont rejetés (SPF/DKIM).
    'mail_from' => 'no-reply@exemple.com',

    // Envoi par API HTTPS ('brevo' par défaut, ou 'resend'). L'hébergeur
    // refuse le SMTP sortant (25/465/587), donc sans cette clé aucune
    // adresse e-mail ne peut être livrée : seuls mail() et le journal local
    // restent, ce qui ne suffit pas en production.
    'mail_api'     => 'brevo',
    'mail_api_key' => '',
);
