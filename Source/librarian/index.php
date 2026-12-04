<?php
/**
 * Page d'accueil du dossier /lms/ : l'unique formulaire de connexion est
 * login.php. Cet ancien doublon envoyait le formulaire vers lui-même sans
 * aucun traitement PHP, donc « Se connecter » ne faisait rien.
 */
header('Location: login.php');
exit;
