<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/inc/connection.php';
$role = lms_role(isset($_GET['role']) ? $_GET['role'] : 'student');
require_once __DIR__ . '/function.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<title>LMS — Système de Gestion de Bibliothèque</title>
	<link rel="stylesheet" href="inc/css/bootstrap.min.css">
	<link rel="stylesheet" href="inc/css/fontawesome-all.min.css">    <link rel="stylesheet" href="inc/css/pro1.css">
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
                <div class="gap-20"></div>
                <div class="role-switch text-center">
                    <a href="registration.php?role=student" style="color:#fff;<?php echo $role === 'student' ? 'font-weight:bold;text-decoration:underline;' : ''; ?>">Inscription étudiant</a>
                    &nbsp;|&nbsp;
                    <a href="registration.php?role=teacher" style="color:#fff;<?php echo $role === 'teacher' ? 'font-weight:bold;text-decoration:underline;' : ''; ?>">Inscription enseignant</a>
                </div>
			</div>
			<div class="gap-40"></div>
			<div class="reg-body">
				<h4 style="text-align: center; margin-bottom: 25px;">Inscription — <?php echo e(lms_role_config($role)['label']); ?></h4>
				<form action="" class="form-inline" method="post">
				<?php if (isset($s_msg)): ?>
                    <span class="success"> <?php echo $s_msg; ?></span>
                <?php endif ?>
                <?php if (isset($error_m)): ?>
					<span class="error"> <?php echo $error_m; ?></span>
				<?php endif ?>
					 <div class="form-group">
					 	 <label for="name" class="text-right">Nom <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Votre nom" name="name"/>
                    </div>
                    <div class="form-group">
                    	 <label for="username">Nom d'utilisateur <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Nom d'utilisateur" name="username" />
                    </div>
                     <?php if (isset($error_ua)): ?>
                     <span class="error"> <?php echo $error_ua; ?></span>
                      <?php endif ?>
                      <?php if (isset($error_uname)): ?>
                     <span class="error"> <?php echo $error_uname; ?></span>
                      <?php endif ?>
                    <div class="form-group">
                    	 <label for="password">Mot de passe <span>*</span></label>
                        <input type="password" class="form-control custom" placeholder="Mot de passe" name="password"/>
                    </div>
					<?php if (isset($error_pw)): ?>
                     <span class="error"> <?php echo $error_pw; ?></span>
                      <?php endif ?>
<?php if ($role === 'teacher') { ?>
                    <div class="form-group">
                    	 <label for="lecturer">Matière enseignée <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="matière / département" name="lecturer"/>
                    </div>
<?php } ?>
                    <div class="form-group">
                    	 <label for="email">E-mail <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="E-mail (Gmail)" name="email"/>
                    </div>
                    <?php if (isset($e_msg)): ?>
                    <span class="error"><?php echo $e_msg; ?> </span>
                    <?php endif ?>
                    <?php if (isset($error_email)): ?>
                    <span class="error"><?php echo $error_email; ?> </span>
                    <?php endif ?>
                    <div class="form-group">
                    	 <label for="phone">Téléphone <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Téléphone" name="phone"/>
                    </div>
                    <?php if (isset($error_phone)): ?>
                    <span class="error"><?php echo $error_phone; ?></span>
                      <?php endif ?>
<?php if ($role === 'student') { ?>
					<div class="form-group">
					    <label for="sem">Choisir le semestre <span>*</span></label>
					    <select class="form-control custom" name="sem">
							<option>1er</option>
							<option>2e</option>
							<option>3e</option>
							<option>4e</option>
							<option>5e</option>
							<option>6e</option>
							<option>7e</option>
							<option>8e</option>
					    </select>
					</div>
                    <div class="form-group">
					    <label for="dept">Département <span>*</span></label>
					    <select class="form-control custom" name="dept">
							<option>CSE</option>
							<option>EEE</option>
							<option>ECE</option>
							<option>BBA</option>
							<option>Autres</option>
					    </select>
					</div>
                    <div class="form-group">
                    	 <label for="session">Session <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="14/15" name="session"/>
                    </div>
                    <div class="form-group">
                    	 <label for="regno">Matricule <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Matricule" name="regno"/>
                    </div>
<?php } else { ?>
                    <div class="form-group">
                    	 <label for="idno">Matricule <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Matricule" name="idno"/>
                    </div>
<?php } ?>
<?php if ($role === 'student' && isset($error_reg)): ?>
                    <span class="error"><?php echo $error_reg; ?></span>
<?php endif ?>
                    <div class="form-group">
                    	 <label for="address">Adresse <span>*</span></label>
                        <textarea name="address" id="address" class="form-control custom" placeholder="Votre adresse"></textarea>
                    </div>
                    <div class="submit">
                    	<input type="submit" value="S'inscrire" name="submit" class="btn change text-center">
                    </div>
				</form>
			</div>
		</div>
	</div>

    <div class="footer text-center">
        <p>&copy; Tous droits réservés</p>
    </div>

	<script src="inc/js/jquery-2.2.4.min.js"></script>
	<script src="inc/js/bootstrap.min.js"></script>
	<script src="inc/js/custom.js"></script>
</body>
</html>
