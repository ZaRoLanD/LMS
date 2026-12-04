<?php
/**
 * Supprimer un membre (étudiant ou enseignant).
 *
 * Les tables liées suivent les clés étrangères du schéma unifié :
 * profil et emprunts supprimés en cascade, amendes / messages /
 * demandes conservés avec un titulaire NULL.
 */
require_once __DIR__ . '/inc/db.php';

session_start();
if (!lms_current_librarian()) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id > 0) {
    // Open loans disappear with the account (cascade): give their copies
    // back to the shelf first, exactly like a return without a fine.
    $open = q_all(
        "select book_id from book_loans where user_id = ? and returned_at is null",
        array($id)
    );

    db()->beginTransaction();
    try {
        foreach ($open as $loan) {
            if ($loan['book_id'] !== null) {
                q(
                    "update books set available = available + 1
                     where id = ? and available < quantity",
                    array((int) $loan['book_id'])
                );
            }
        }
        q("delete from users where id = ? and role in ('student','teacher')", array($id));
        db()->commit();
    } catch (PDOException $ex) {
        db()->rollBack();
    }
}

header('Location: view-users.php');
exit;
