<?php
/**
 * Modifier une amende : seul le montant est éditable (le titulaire et
 * le livre sont un historique, pas une saisie). Ouvert depuis fine.php.
 */
require_once __DIR__ . '/inc/db.php';

session_start();
if (!lms_current_librarian()) {
    header('Location: login.php');
    exit;
}

$page = 'fine';
include 'inc/header.php';

$id   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$fine = $id ? q_one(
    "select fr.*, u.username, u.name, u.role
     from fine_records fr
     left join users u on u.id = fr.user_id
     where fr.id = ?",
    array($id)
) : null;

$done  = false;
$error = '';

if ($fine && isset($_POST['submit'])) {
    $amount_raw = trim(isset($_POST['amount']) ? $_POST['amount'] : '');
    $amount     = (float) str_replace(',', '.', $amount_raw);

    if (!is_numeric(str_replace(',', '.', $amount_raw)) || $amount < 0) {
        $error = 'Le montant doit être un nombre positif.';
    } else {
        q("update fine_records set amount = ? where id = ?", array($amount, $fine['id']));
        $fine = q_one(
            "select fr.*, u.username, u.name, u.role
             from fine_records fr
             left join users u on u.id = fr.user_id
             where fr.id = ?",
            array($fine['id'])
        );
        $done = true;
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
							<p><span>Tableau de bord</span>Panneau de contrôle</p>
						</div>
					</div>
					<div class="col-md-6">
						<div class="right text-right">
							<a href="dashboard.php"><i class="fas fa-home"></i>Accueil</a>
							<a href="fine.php"><i class="fas fa-dollar-sign"></i>Amendes</a>
							<span class="disabled">Modifier une amende</span>
						</div>
					</div>
				</div>
				<div class="addUser">
					<?php if (!$fine) { ?>
						<div class="alert alert-danger">
							<strong>Amende introuvable.</strong>
							<a href="fine.php">Retour aux amendes</a>
						</div>
					<?php } ?>

					<?php if ($error !== '') { ?>
						<div class="alert alert-danger"><strong>Erreur !</strong> <?php echo e($error); ?></div>
					<?php } ?>

					<?php if ($done) { ?>
						<div class="alert alert-success">
							<strong>Succès !</strong> L'amende a été mise à jour.
							<a href="fine.php">Retour aux amendes</a>
						</div>
					<?php } ?>

					<?php if ($fine) { ?>
						<form action="edit-fine.php?id=<?php echo (int) $fine['id']; ?>" method="post">
							<table class="table table-bordered">
								<tr>
									<td>Nom d'utilisateur</td>
									<td><input type="text" class="form-control" value="<?php echo e($fine['username']); ?>" disabled=""></td>
								</tr>
								<tr>
									<td>Type d'utilisateur</td>
									<td><input type="text" class="form-control" value="<?php echo e(lms_role_label($fine['role'])); ?>" disabled=""></td>
								</tr>
								<tr>
									<td>Titre du livre</td>
									<td><input type="text" class="form-control" value="<?php echo e($fine['book_title']); ?>" disabled=""></td>
								</tr>
								<tr>
									<td>Montant</td>
									<td><input type="text" class="form-control" name="amount" value="<?php echo e($fine['amount']); ?>" required=""></td>
								</tr>
							</table>
							<div class="submit mt-20">
								<input type="submit" name="submit" class="btn btn-info submit" value="Enregistrer le montant">
							</div>
						</form>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>

	<?php
		include 'inc/footer.php';
	?>
