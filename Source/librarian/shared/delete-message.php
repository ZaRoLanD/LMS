<?php
/**
 * Supprimer un message reçu. Seul le destinataire peut retirer son
 * propre message : la requête vérifie receiver_id avant l'effacement.
 */
require_once __DIR__ . '/../inc/db.php';

session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$role = lms_require_login(null);
$rcfg = lms_role_config($role);
$user = lms_user_by_username($_SESSION[$rcfg['session_key']]);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id > 0) {
    q(
        "delete from messages where id = ? and receiver_id = ?",
        array($id, $user['id'])
    );
}

header('Location: notifications.php?role=' . urlencode($role));
exit;
