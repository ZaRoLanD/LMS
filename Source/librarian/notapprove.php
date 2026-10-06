<?php
require_once __DIR__ . '/inc/db.php';
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

q("update users set status = 'rejected' where id = ? and role in ('student','teacher')", array($id));

$row = q_one("select email from users where id = ?", array($id));
$email = $row ? $row['email'] : '';

if ($email != '') {
    $to      = $email;
    $subject = "Account Approve problem";
    $message = "We can't approve your account. Might be your information is not correct. Please register with real information <br> Thanks";
    $headers = "From: parttimemail18@gmail.com";
    mail($to, $subject, $message, $headers);
}
?>
<script type="text/javascript">
	window.location="status.php";
</script>
