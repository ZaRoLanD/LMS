<?php
/**
 * Return a book: closes the open `book_loans` row, restores `books.available`
 * and records a fine in `fine_records` when the loan is overdue.
 */
require_once __DIR__ . '/inc/db.php';

session_start();
if (!lms_current_librarian()) {
    header('Location: login.php');
    exit;
}

$id   = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$loan = $id ? q_one("select * from book_loans where id = ?", array($id)) : null;

if ($loan && $loan['returned_at'] === null) {
    $today = date("Y-m-d");

    // Overdue? Record a fixed fine (legacy behaviour: 50 per late return).
    if ($loan['due_date'] !== null && $today > $loan['due_date']) {
        q(
            "insert into fine_records (user_id, book_title, amount, created_at)
             values (?, ?, 50, now())",
            array($loan['user_id'], $loan['book_title'])
        );
    }

    // Close the loan and give the copy back to the shelf atomically.
    db()->beginTransaction();
    try {
        q(
            "update book_loans set returned_at = ? where id = ? and returned_at is null",
            array($today, $id)
        );
        if ($loan['book_id'] !== null) {
            q(
                "update books set available = available + 1
                 where id = ? and available < quantity",
                array((int) $loan['book_id'])
            );
        }
        db()->commit();
    } catch (PDOException $ex) {
        db()->rollBack();
    }
}
?>

 <script type="text/javascript">
 	window.location="issued-books.php";
 </script>
