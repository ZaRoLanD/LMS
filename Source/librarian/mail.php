<?php
    include 'inc/connection.php';
    $id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
    $row = q_one("select email from users where id = ?", array($id));
    $email = $row ? $row['email'] : '';
    $to = "$email";
    $subject = "Confirmation de compte";
    $message = "Votre compte est approuvé. Vous pouvez maintenant vous connecter à votre compte.";
    if(lms_mail_send($to,$subject,$message)){
        echo "E-mail envoyé avec succès";
    }
	else{
		echo "Échec de l'envoi de l'e-mail";
	}
?>
