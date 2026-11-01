<?php
    /* Exemple d'envoi SMTP. Les identifiants viennent de inc/config.php
     * (clés smtp_user / smtp_pass, ou variables LMS_SMTP_USER / LMS_SMTP_PASS) :
     * aucun secret n'est stocké dans le code. */
    require_once __DIR__ . '/inc/config.php';
    require "phpmailer/PHPMailerAutoload.php";
    $mail = new PHPMailer;

    $smtp_user = (string) lms_setting('smtp_user', '');
    $smtp_pass = (string) lms_setting('smtp_pass', '');
    if ($smtp_user !== '') {
        $mail->isSMTP();
        $mail->Host       = lms_setting('smtp_host', 'smtp.gmail.com');
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_user;
        $mail->Password   = $smtp_pass;
        $mail->SMTPSecure = 'tls';
        $mail->Port       = (int) lms_setting('smtp_port', 587);
    }

    $mail->setFrom(lms_mail_from(), 'LMS');
    $mail->addAddress(lms_mail_from());     // Destinataire de test
    $mail->addReplyTo(lms_mail_from());

    $mail->isHTML(true);                                  // Set email format to HTML

    $mail->Subject = 'Here is the subject';
    $mail->Body    = 'This is the HTML message body <b>in bold!</b>';


    if(!$mail->send()) {
        echo 'Message could not be sent.';

    } else {
        echo 'Message has been sent';
    }



?>
