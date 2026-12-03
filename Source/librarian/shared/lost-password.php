<?php
/**
 * Mot de passe oublié — demande d'un lien de réinitialisation.
 *
 * Le mot de passe n'est jamais envoyé par e-mail (les hachages ne sont pas
 * réversibles) et n'est plus remplacé par un mot de passe aléatoire : un jeton
 * aléatoire à usage unique est créé, seul son hachage SHA-256 est stocké dans
 * `password_resets` (valable une heure), et le lien reçu par e-mail ouvre
 * `reset-password.php` où l'utilisateur choisit lui-même son nouveau mot de
 * passe. La réponse est toujours la même, que le compte existe ou non, pour ne
 * pas révéler quelles adresses sont enregistrées.
 */
session_start();
require_once __DIR__ . '/inc/connection.php';
require_once __DIR__ . '/config.php';

$roles = lms_reset_roles();
$role  = lms_reset_role(isset($_POST['role']) ? $_POST['role'] : (isset($_GET['role']) ? $_GET['role'] : null));
$rcfg  = $roles[$role];
// Librarians sign in on their own portal, not on this shared one.
$login_url = $role === 'librarian' ? '../index.php' : 'index.php?role=' . urlencode($role);

$errors = array();
$sent   = false;

if (isset($_POST['reset-password'])) {
    $email = isset($_POST['email']) ? trim((string) $_POST['email']) : '';

    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = "Veuillez saisir une adresse e-mail valide.";
    } else {
        $user = q_one(
            "select id, username, name from users
             where email = ? and role = ? and status = 'active' and email_verified = 1",
            array($email, $rcfg['role_value'])
        );

        if ($user) {
            // Limite à une demande par minute et par compte : sans cela, la
            // page permettrait d'inonder la boîte aux lettres d'un utilisateur.
            $recent = q_one(
                "select id from password_resets where user_id = ? and created_at > ?",
                array($user['id'], date('Y-m-d H:i:s', time() - 60))
            );

            if (!$recent) {
                $token      = bin2hex(random_bytes(32));
                $token_hash = hash('sha256', $token);

                // Un seul lien actif à la fois : une nouvelle demande annule
                // les liens précédents, jamais encore utilisés ou non.
                q("delete from password_resets where user_id = ?", array($user['id']));
                q(
                    "insert into password_resets (user_id, token_hash, expires_at, created_at)
                     values (?, ?, ?, ?)",
                    array($user['id'], $token_hash, date('Y-m-d H:i:s', time() + 3600), date('Y-m-d H:i:s'))
                );

                $link = lms_url(
                    'shared/reset-password.php?token=' . $token . '&role=' . urlencode($role)
                );
                $message = "<p>Bonjour " . e($user['name']) . ",</p>"
                    . "<p>Vous avez demandé à réinitialiser le mot de passe de votre compte LMS.</p>"
                    . "<p><a href=\"" . e($link) . "\">Choisir un nouveau mot de passe</a></p>"
                    . "<p>Ce lien est valable pendant une heure et ne peut servir qu'une seule fois.</p>"
                    . "<p>Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail :"
                    . " votre mot de passe reste inchangé.</p>";

                if (!lms_mail_send($email, "Réinitialisation de votre mot de passe", $message)) {
                    error_log('LMS password reset: e-mail non envoyé pour l\'utilisateur ' . $user['id']);
                }
            }
        }

        // Message identique dans tous les cas (compte inconnu, trop récent ou
        // e-mail parti) : aucune information sur l'existence du compte.
        $sent = true;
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
        .login-form input[type=email]{
            width: 100%;
            min-height: 46px;
            padding: 10px 14px;
            font: inherit;
            color: var(--lms-text);
            background: var(--lms-bg);
            border: 1px solid var(--lms-border);
            border-radius: 12px;
        }
        .login-form input[type=email]:focus{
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
<form class="login-form" action="lost-password.php?role=<?php echo urlencode($role); ?>" method="post">
    <h2 class="form-title">Mot de passe oublié</h2>

    <?php if ($sent) { ?>
        <div class="form-alert" role="status">
            Si un compte actif correspond à cette adresse, un e-mail contenant un lien
            de réinitialisation vient d'être envoyé. Pensez à vérifier vos courriers
            indésirables ; le lien est valable une heure.
        </div>
        <a class="form-link" href="<?php echo e($login_url); ?>">Retour à la connexion</a>
    <?php } else { ?>
        <p class="form-hint">
            Saisissez l'adresse e-mail de votre compte : vous recevrez un lien
            permettant de choisir un nouveau mot de passe.
        </p>

        <?php if (!empty($errors)) { ?>
            <div class="form-alert error" role="alert"><?php echo e(implode(' ', $errors)); ?></div>
        <?php } ?>

        <input type="hidden" name="role" value="<?php echo e($rcfg['role_value']); ?>">

        <div class="form-group">
            <label for="reset-email">Votre adresse e-mail</label>
            <input type="email" id="reset-email" name="email" required
                   autocomplete="email" placeholder="nom@exemple.com">
        </div>
        <div class="form-group">
            <button type="submit" name="reset-password" class="login-btn">Envoyer le lien</button>
        </div>

        <a class="form-link" href="<?php echo e($login_url); ?>">Retour à la connexion</a>
    <?php } ?>
</form>

<button type="button" id="lms-theme-toggle" title="Thème clair / sombre" aria-label="Basculer le thème"><i class="fas fa-moon"></i><i class="fas fa-sun"></i></button>
<script src="../inc/js/lms-modern.js"></script>
</body>
</html>
