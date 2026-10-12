<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$role = lms_require_login(null);
$rcfg = lms_role_config($role);
$user = lms_user_by_username($_SESSION[$rcfg['session_key']]);
$me   = $user['username'];

$page = 'rbook';
include __DIR__ . '/inc/header.php';

$name     = $user['name'];
$username = $user['username'];
$email    = $user['email'];
$utype    = $user['role'];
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
							<span class="disabled">Demander un livre</span>
						</div>
					</div>
				</div>
			</div>
			<div class="st-issuedBook">
				<form action="" method="post" class="issue-content">
					<table class="table table-bordered table-striped">
					<?php
                        if (isset($_POST["submit"])) {
                            $bname = isset($_POST['bname']) ? $_POST['bname'] : '';
                            $burl  = isset($_POST['burl'])  ? $_POST['burl']  : '';
                            if ($bname == "" || $burl == "") {
                                echo "<span style='color: red;'><b>Erreur !</b> Aucun champ ne doit rester vide</span>";
                            } else {
                                q(
                                    "insert into book_requests (user_id, book_title, url, is_read, created_at) values (?, ?, ?, 0, now())",
                                    array($user['id'], $bname, $burl)
                                );
                                echo "<span style='color: green;'><b>Succès !</b> Demande envoyée avec succès.</span>";
                            }
                        }
                    ?>
						<tr>
                            <td>
                              <input type="text" class="form-control" value="<?php echo e($name); ?>" disabled>
                            </td>
                        </tr>
                        <tr>
                            <td>
                              <input type="text" class="form-control" value="<?php echo e($username); ?>" disabled>
                            </td>
                        </tr>
                        <tr>
                            <td>
                              <input type="text" class="form-control bdr" name="bname" value="" placeholder="Titre du livre demandé">
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <input type="text" class="form-control" value="<?php echo e(lms_role_label($utype)); ?>" disabled>
                            </td>
                        </tr>
                        <tr>
                            <td>
                              <input type="text" class="form-control" value="<?php echo e($email); ?>" disabled>
                            </td>
                        </tr>
                        <tr>
                            <td>
                              <input type="text" class="form-control bdr" name="burl" value="" placeholder="Lien (URL) du livre">
                            </td>
                        </tr>
                    </table>
                    <input type="submit" name="submit" value="Envoyer la demande" class="btn">
				</form>
			</div>
		</div>
	</div>
	<?php
		include __DIR__ . '/inc/footer.php';
	 ?>
