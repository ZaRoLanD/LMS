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
        array_push($errors, "Your email is required");
        echo implode(" ", $errors);
    } elseif (!$row) {
        array_push($errors, "Sorry, no user exists on our system with that email");
        echo implode(" ", $errors);
    } else {
        // Passwords are hashed and cannot be recovered: generate a new random
        // password, store its hash and email the new plaintext once.
        $newpass  = bin2hex(random_bytes(5));
        q("update users set password = ? where email = ?", array(lms_hash_password($newpass), $email));
        $to       = $email;
        $subject  = "Forgot password";
        $message  = "Your new password is $newpass. Please log in and change it.";
        $headers  = "From: parttimemail18@gmail.com \r\n";
        $headers .= "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
        mail($to, $subject, $message, $headers);
        header('location: index.php?role=' . urlencode($role));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Library Management System</title>
    <link rel="stylesheet" href="inc/css/bootstrap.min.css">
    <link rel="stylesheet" href="inc/css/fontawesome-all.min.css">
    <link rel="stylesheet" href="inc/css/pro1.css">
    <link rel="stylesheet" href="inc/css/lms-modern.css">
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
        body{
            background: lightblue;
            padding: 100px;
        }
        .thankyou-content{
            width: 850px;
            margin: 0 auto;
        }
        img{
            margin-top: 15px;
        }
    </style>
</head>
<body>
<form class="login-form" action="lost-password.php?role=<?php echo urlencode($role); ?>" method="post">
    <h2 class="form-title">Reset password</h2>
    <!-- form validation messages -->

    <div class="form-group">
        <label>Your email address</label> <br>
        <input type="email" name="email">
    </div>
    <div class="form-group">
        <button type="submit" name="reset-password" class="login-btn">Submit</button>
    </div>
</form>

<button type="button" id="lms-theme-toggle" title="Thème clair / sombre" aria-label="Basculer le thème"><i class="fas fa-moon"></i><i class="fas fa-sun"></i></button>
<script src="inc/js/lms-modern.js"></script>
</body>
</html>
