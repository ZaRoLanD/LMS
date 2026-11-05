<?php 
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
        .registration{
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
    <div class="registration">
        <div class="reg-wrapper">
            <div class="reg-header text-center">
                <h2>Système de Gestion de Bibliothèque</h2>
            </div>
            <div class="gap-40"></div>
            <div class="reg-body">
                <h4 style="text-align: center; margin-bottom: 25px;">Inscription — Bibliothécaire</h4>
                <form action="" class="form-inline" method="post">
                    <div class="form-group">
                        <label for="name" class="text-right">Nom <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Votre nom" name="name" required=""/>
                    </div>
                    <div class="form-group">
                         <label for="username">Nom d'utilisateur <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Nom d'utilisateur" name="username" required=""/>
                    </div>
                    <div class="form-group">
                         <label for="password">Mot de passe <span>*</span></label>
                        <input type="password" class="form-control custom" placeholder="Mot de passe" name="password" required=""/>
                    </div>
                    <div class="form-group">
                         <label for="email">E-mail <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="E-mail" name="email" required=""/>
                    </div>
                    <div class="form-group">
                         <label for="phone">Téléphone <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Téléphone" name="phone" required=""/>
                    </div>
                    <div class="form-group">
                         <label for="address">Adresse <span>*</span></label>
                        <textarea name="address" id="address"  class="form-control custom" placeholder="Votre adresse"></textarea>
                    </div>
                    <div class="submit">
                        <input type="submit" value="S'inscrire" class="btn change" name="submit">
                    </div>
                </form>
            </div>
			<?php 
                if (isset($_POST["submit"])) {
                    $photo = "upload/avatar.jpg";
                    q(
                        "insert into users (username, password, role, name, email, phone, address, photo, status, email_verified, created_at)
                         values (?, ?, 'librarian', ?, ?, ?, ?, ?, 'active', 1, now())",
                         array($_POST['username'], lms_hash_password($_POST['password']), $_POST['name'], $_POST['email'], $_POST['phone'], $_POST['address'], $photo)
                    );
                    ?>
                        <div class="alert alert-success col-lg-6">
                            Inscription réussie. Vous recevrez un e-mail lorsque votre compte sera approuvé.
                        </div>
                    <?php
                }
             ?>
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