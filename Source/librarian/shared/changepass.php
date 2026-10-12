<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$role = lms_require_login(null);
$rcfg = lms_role_config($role);
$user = lms_user_by_username($_SESSION[$rcfg['session_key']]);
$me   = $user['username'];

$page = '';
include __DIR__ . '/inc/header.php';

if (isset($_POST["submit"])) {
    $cpass   = isset($_POST['cpassword']) ? $_POST['cpassword'] : '';
    $npass   = isset($_POST['npassword']) ? $_POST['npassword'] : '';
    $conpass = isset($_POST['conpass'])   ? $_POST['conpass']   : '';

    $pass = $user['password'];

    if (!lms_verify_password($cpass, $pass)) {
        $pass_alert = 'warning';
        $pass_msg   = '<strong style="color:#333">Échec !</strong> <span style="color: red;font-weight: bold; ">Le mot de passe actuel est incorrect</span>';
    } elseif ($npass == $conpass) {
        q("update users set password = ? where id = ?", array(lms_hash_password($npass), $user['id']));
        $pass_alert = 'success';
        $pass_msg   = '<strong style="color:#333">Succès !</strong> <span style="color: green;font-weight: bold; ">Votre mot de passe a été modifié.</span>';
    } else {
        $pass_alert = 'warning';
        $pass_msg   = '<strong style="color:#333">Non concordants !</strong> <span style="color: red;font-weight: bold; ">Les mots de passe saisis</span>';
    }
}
?>
	<!--dashboard area-->
	<div class="dashboard-content">
		<div class="dashboard-header">
			<div class="container">
				<div class="row">
					<div class="col-md-6">
						<div class="left">
							<p><span>Tableau de bord</span><?php echo e($rcfg['panel']); ?></p>
						</div>
					</div>
					<div class="col-md-6">
						<div class="right text-right">
							<a href="dashboard.php?role=<?php echo urlencode($role); ?>"><i class="fas fa-home"></i>Accueil</a>
							<span class="disabled">Changer le mot de passe</span>
						</div>
					</div>
				</div>
			</div>
			<div class="row">
				<div class="col-md-12">
					<form action="" class="pass-content" method="post">

						<b>Mot de passe actuel :</b>
						<input type="password" class="form-control mt-10" name="cpassword" placeholder="Mot de passe actuel">
						<br>
						<b>Nouveau mot de passe :</b>
						<input type="password" class="form-control mt-10" name="npassword" placeholder="Nouveau mot de passe">
						<br>
						<b>Confirmer le mot de passe :</b>
						<input type="password" class="form-control mt-10" name="conpass" placeholder="Confirmez le mot de passe">
						<br>
						<input type="submit" name="submit" class="btn" value="Changer le mot de passe">
					</form>
					<?php if (!empty($pass_alert)) { ?>
						<div class="alert alert-<?php echo $pass_alert; ?>">
							<?php echo $pass_msg; ?>
						</div>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>
	<?php
		include __DIR__ . '/inc/footer.php';
	 ?>
