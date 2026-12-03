<?php
    session_start();
    include 'inc/connection.php';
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
        .login{
            background-image: url(inc/img/3.jpg);
            margin-bottom: 30px;
            padding: 50px;
            padding-bottom: 70px;
        }
        .reg-header h2{
            color: #DDDDDD;
            z-index: 999999;
        }
        .login-body h4{
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="login registration">
        <div class="wrapper">
            <div class="reg-header text-center">
                <h2>Système de Gestion de Bibliothèque</h2>
                <div class="gap-30"></div>
                <div class="gap-30"></div>
            </div>
            <div class="gap-30"></div>
            <div class="login-content">
                <div class="login-body">
                    <h4>Connexion — Bibliothécaire</h4>
                    <form action="" method="post">
                        <div class="mb-20">
                            <input type="text" name="username" class="form-control" placeholder="Nom d'utilisateur" required=""/>
                        </div>
                        <div class="mb-20">
                            <input type="password" name="password" class="form-control" placeholder="Mot de passe" required=""/>
                        </div>
                        <div class="mb-20">
                            <input class="btn btn-info submit" type="submit" name="login" value="Se connecter">
                            
                        </div>
                        <div class="text-center">
                            <a class="reset_pass" href="shared/lost-password.php?role=librarian" style="color:#fff;text-decoration:underline;">Mot de passe oublié ?</a>
                        </div>
                    </form>
                </div>                 <?php 
                    if (isset($_POST["login"])) {
                        $row = q_one(
                            "select * from users where username = ? and role = 'librarian'",
                            array($_POST["username"])
                        );
                        if (!$row || !lms_verify_password($_POST["password"], $row["password"])) {
                        ?>
                        <div class="alert alert-warning">
                            <strong style="color:#333">Échec !</strong> <span style="color: red;font-weight: bold; ">Nom d'utilisateur ou mot de passe incorrect.</span>
                        </div>
                    <?php
                    }
                    else{
                    // Transparent migration of legacy plaintext passwords.
                    lms_upgrade_password('users', 'username', $_POST["username"], $_POST["password"], $row["password"]);
                    $_SESSION["username"]      = $row["username"];
                    $_SESSION["librarian_id"] = (int) $row["id"];
                    ?>
                        <script type="text/javascript">
                            window.location="dashboard.php";
                        </script>
                        <?php
                    }
                }
                ?>
            </div>
        </div>
    </div>
    <div class="footer text-center">
        <p>&copy; Tous droits réservés</p>
    </div>

<script src="inc/js/jquery-2.2.4.min.js"></script>
<script src="inc/js/bootstrap.min.js"></script>
<button type="button" id="lms-theme-toggle" title="Thème clair / sombre" aria-label="Basculer le thème"><i class="fas fa-moon"></i><i class="fas fa-sun"></i></button>

<script src="inc/js/custom.js"></script>
<script src="inc/js/lms-modern.js"></script>
</body>
</html>