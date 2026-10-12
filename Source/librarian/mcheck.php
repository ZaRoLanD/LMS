<?php

    $to = "utterpompously@gmail.com";
    $subject = "Confirmation de compte";
    $message = "Votre compte est approuvé. Vous pouvez maintenant vous connecter à votre compte.";
    $header = "From: parttimemail18@gmail.com";
    $result = mail ($to,$subject,$message,$header);
//    if(mail($to,$subject,$message,$header)){
////        echo "Mail send successfully";
////    }
////	else{
////		echo "Mail can't send";
////	}
     if( $result == true){
         echo "Message envoyé avec succès.";
     }
     else{
         echo "Échec de l'envoi du message";
     }
  
  

?>
