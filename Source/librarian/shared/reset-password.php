<?php
/**
 * Réinitialisation du mot de passe à partir du jeton reçu par e-mail.
 *
 * Seul le hachage SHA-256 du jeton est stocké (table `password_resets`) : un
 * jeton volé dans la base ne permet donc pas de réinitialiser un compte. Le
 * lien expire au bout d'une heure, n'est utilisable qu'une seule fois, et une
 * nouvelle demande annule les liens précédents (voir lost-password.php).
 */
session_start();
require_once __DIR__ . '/inc/connection.php';
require_once __DIR__ . '/config.php';

$token = isset($_POST['token']) ? trim((string) $_POST['token']) : (isset($_GET['token']) ? trim((string) $_GET['token']) : '');
$role  = lms_reset_role(isset($_POST['role']) ? $_POST['role'] : (isset($_GET['role']) ? $_GET['role'] : null));
// Librarians sign in on their own portal, not on this shared one.
$login_url = $role === 'librarian' ? '../index.php' : 'index.php?role=' . urlencode($role);

$errors  = array();
$done    = false;
$reset   = null;

if ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $reset = q_one(
        "select r.id as reset_id, r.user_id, u.username, u.role
         from password_resets r
         join users u on u.id = r.user_id
         where r.token_hash = ?
           and r.expires_at > now()
           and u.status = 'active'
           and u.email_verified = 1",
        array(hash('sha256', $token))
    );
}

if (isset($_POST['change-password'])) {
    $npass   = isset($_POST['npassword']) ? (string) $_POST['npassword'] : '';
    $conpass = isset($_POST['conpass'])   ? (string) $_POST['conpass']   : '';

    if (!$reset) {
        $errors[] = "Ce lien est invalide ou a expiré. Demandez-en un nouveau.";
    } elseif (strlen($npass) < 6) {
        $errors[] = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
    } elseif (strlen($npass) > 16) {
        $errors[] = "Le nouveau mot de passe ne doit pas dépasser 16 caractères.";
    } elseif ($npass !== $conpass) {
        $errors[] = "Les deux mots de passe saisis ne correspondent pas.";
    } else {
        q(
            "update users set password = ? where id = ?",
            array(lms_hash_password($npass), $reset['user_id'])
        );
        // Tous les autres liens en attente sont invalidés avec celui-ci.
        q("delete from password_resets where user_id = ?", array($reset['user_id']));

        $role = lms_reset_role($reset['role']);
        $login_url = $role === 'librarian' ? '../index.php' : 'index.php?role=' . urlencode($role);
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>LMS — Système de Gestion de Bibliothèque</title>
    <link rel="stylesheet" href="inc/css/fontawesome-all.min.css">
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
            margin-bottom: 6px;
            color: var(--lms-text);
        }
        .login-form .form-hint{
            color: var(--lms-muted);
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 18px;
        }
        .login-form .form-group{
            margin-bottom: 14px;
        }
        .login-form label{
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            color: var(--lms-text);
        }
        .login-form input[type=password]{
            width: 100%;
            min-height: 46px;
            padding: 10px 14px;
            font: inherit;
            color: var(--lms-text);
            background: var(--lms-bg);
            border: 1px solid var(--lms-border);
            border-radius: 12px;
        }
        .login-form input[type=password]:focus{
            outline: 2px solid var(--lms-primary);
            outline-offset: 1px;
        }
        .login-form .login-btn{
            width: 100%;
            min-height: 46px;
        }
        .login-form .form-alert{
            margin: 0 0 16px;
            padding: 12px 14px;
            font-size: 14px;
            line-height: 1.5;
            border-radius: 12px;
            border: 1px solid var(--lms-border);
            color: var(--lms-text);
            background: var(--lms-bg);
        }
        .login-form .form-alert.error{
            border-color: var(--lms-rose);
        }
        .login-form .form-link{
            display: block;
            margin-top: 16px;
            text-align: center;
            color: var(--lms-muted);
        }
    </style>
</head>
<body>
<form class="login-form" action="reset-password.php" method="post">
    <h2 class="form-title">Nouveau mot de passe</h2>

    <?php if ($done) { ?>
        <div class="form-alert" role="status">
            Votre mot de passe a été modifié. Vous pouvez maintenant vous
            connecter avec votre nouveau mot de passe.
        </div>
        <a class="login-btn" style="display:flex;align-items:center;justify-content:center;text-decoration:none;"
           href="<?php echo e($login_url); ?>">Se connecter</a>
    <?php } elseif (!$reset) { ?>
        <div class="form-alert error" role="alert">
            Ce lien de réinitialisation est invalide, a déjà été utilisé ou a expiré
            (il est valable une heure).
        </div>
        <a class="form-link" href="lost-password.php?role=<?php echo urlencode($role); ?>">Demander un nouveau lien</a>
    <?php } else { ?>
        <p class="form-hint">
            Compte <strong><?php echo e($reset['username']); ?></strong> —
            choisissez un mot de passe de 6 à 16 caractères.
        </p>

        <?php if (!empty($errors)) { ?>
            <div class="form-alert error" role="alert"><?php echo e(implode(' ', $errors)); ?></div>
        <?php } ?>

        <input type="hidden" name="token" value="<?php echo e($token); ?>">
        <input type="hidden" name="role" value="<?php echo e($role); ?>">

        <div class="form-group">
            <label for="reset-npass">Nouveau mot de passe</label>
            <input type="password" id="reset-npass" name="npassword" required
                   minlength="6" maxlength="16" autocomplete="new-password">
        </div>
        <div class="form-group">
            <label for="reset-conpass">Confirmer le mot de passe</label>
            <input type="password" id="reset-conpass" name="conpass" required
                   minlength="6" maxlength="16" autocomplete="new-password">
        </div>
        <div class="form-group">
            <button type="submit" name="change-password" class="login-btn">Changer le mot de passe</button>
        </div>

        <a class="form-link" href="<?php echo e($login_url); ?>">Retour à la connexion</a>
    <?php } ?>
</form>

<button type="button" id="lms-theme-toggle" title="Thème clair / sombre" aria-label="Basculer le thème"><i class="fas fa-moon"></i><i class="fas fa-sun"></i></button>
<script src="../inc/js/lms-modern.js"></script>
</body>
</html>
