<?php
    include 'inc/connection.php';
    $id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
    $row = q_one("select email from users where id = ?", array($id));
    $email = $row ? $row['email'] : '';
    $to = "$email";
    $subject = "Account Conformation";
    $message = "Your account is approved. Now you can login your account";
    $headers = "From: parttimemail18@gmail.com";
    if(mail($to,$subject,$message,$headers)){
        echo "Mail send successfully";
    }
	else{
		echo "Mail can't send";
	}
?>
