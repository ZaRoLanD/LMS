<?php
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/inc/db.php';
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

q("update users set status = 'active' where id = ? and role in ('student','teacher')", array($id));

$row = q_one("select email from users where id = ?", array($id));
$email = $row ? $row['email'] : '';

if ($email != '') {
    $to      = $email;
    $subject = "Account Conformation";
    $message = "Your account is approved. Now you can login your account";
    $headers = "From: parttimemail18@gmail.com";
    mail($to, $subject, $message, $headers);
}
?>
<script type="text/javascript">
	window.location="status.php";
</script>
