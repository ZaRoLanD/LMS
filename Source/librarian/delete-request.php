<?php
/**
 * Supprimer une demande de livre (traitée ou non). Ouvert depuis
 * requested-books.php.
 */
require_once __DIR__ . '/inc/db.php';

session_start();
if (!lms_current_librarian()) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id > 0) {
    q("delete from book_requests where id = ?", array($id));
}

header('Location: requested-books.php');
exit;
