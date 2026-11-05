<?php
require_once __DIR__ . '/inc/connection.php';
require_once __DIR__ . '/config.php';

$role = isset($_GET['role']) ? $_GET['role'] : 'student';
if (isset($_POST['role'])) {
    $role = $_POST['role'];
}
$rcfg = lms_role_config($role);

$errors = array();

if (isset($_POST["reset-password"])) {
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    $row   = q_one("SELECT * FROM users WHERE email = ?", array($email));

    if (empty($email)) {
        array_push($errors, "Votre adresse e-mail est requise");
        echo implode(" ", $errors);
    } elseif (!$row) {
        array_push($errors, "Désolé, aucun compte n'existe avec cette adresse e-mail");
        echo implode(" ", $errors);
    } else {
        // Passwords are hashed and cannot be recovered: generate a new random
        // password, store its hash and email the new plaintext once.
        $newpass  = bin2hex(random_bytes(5));
        q("update users set password = ? where email = ?", array(lms_hash_password($newpass), $email));
        $to       = $email;
        $subject  = "Mot de passe oublié";
        $message  = "Votre nouveau mot de passe est $newpass. Connectez-vous puis changez-le.";
        $headers  = lms_mail_headers();
        mail($to, $subject, $message, $headers);
        header('location: index.php?role=' . urlencode($role));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>LMS — Système de Gestion de Bibliothèque</title>
    <link rel="stylesheet" href="inc/css/bootstrap.min.css">
    <link rel="stylesheet" href="inc/css/fontawesome-all.min.css">
    <link rel="stylesheet" href="inc/css/pro1.css">
    <link rel="stylesheet" href="../inc/css/lms-modern.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script>
        /* Anti-flash : applique le thème enregistré avant la première peinture. */
        (function () {
            var t = null;
            try { t = localStorage.getItem('lms-theme'); } catch (e) {}
            if (!t) { t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light'; }
            document.documentElement.setAttribute('data-lms-theme', t);
        })();
    </script>
    <style>
        /* Page volontairement minimale : carte centrée, pleine largeur sur mobile. */
        body{
            background: var(--lms-bg);
            padding: 6vh 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .login-form{
            width: 100%;
            max-width: 440px;
            padding: 30px 24px;
            background: var(--lms-surface);
            border: 1px solid var(--lms-border);
            border-radius: 20px;
            box-shadow: var(--lms-shadow);
        }
        .login-form .form-title{
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 18px;
            color: var(--lms-text);
        }
        .login-form .form-group{
            margin-bottom: 14px;
        }
        .login-form input[type=email]{
            width: 100%;
        }
        .login-form .login-btn{
            width: 100%;
            min-height: 46px;
        }
    </style>
</head>
<body>
<form class="login-form" action="lost-password.php?role=<?php echo urlencode($role); ?>" method="post">
    <h2 class="form-title">Réinitialiser le mot de passe</h2>
    <!-- form validation messages -->

    <div class="form-group">
        <label>Votre adresse e-mail</label> <br>
        <input type="email" name="email">
    </div>
    <div class="form-group">
        <button type="submit" name="reset-password" class="login-btn">Envoyer</button>
    </div>
</form>

<button type="button" id="lms-theme-toggle" title="Thème clair / sombre" aria-label="Basculer le thème"><i class="fas fa-moon"></i><i class="fas fa-sun"></i></button>
<script src="../inc/js/lms-modern.js"></script>
</body>
</html>
