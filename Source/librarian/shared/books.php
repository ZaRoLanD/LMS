<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$role = lms_require_login(null);
$rcfg = lms_role_config($role);

$page = 'books';
include __DIR__ . '/inc/header.php';

if (isset($_POST["submit1"])) {
    $res = q_all("select * from books where title like concat(?, '%')", array($_POST["search"]));
} else {
    $res = q_all("select * from books where available > 0");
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
							<span class="disabled">Livres</span>
						</div>
					</div>
				</div>
			</div>
			<div class="books">
				<div class="container">
					<form action="" method="post" name="form1" class="books-search">
						<div class="form-row">
							<div class="col-8">
								<input type="text" name="search" class="form-control" placeholder="Titre du livre">
							</div>
							<div class="col-4">
								<input type="submit" name="submit1" class="btn btn-info" value="Rechercher">
							</div>
						</div>
					</form>

					<?php if (count($res)) { ?>
					<div class="lms-book-grid">
						<?php foreach ($res as $row) { ?>
						<article class="lms-book-card">
							<?php if (!empty($row["file_path"])) { ?>
								<a href="../<?php echo e($row["file_path"]); ?>" target="_blank" rel="noopener">
									<img src="../<?php echo e($row["image_path"]); ?>" alt="<?php echo e($row["title"]); ?>" loading="lazy">
								</a>
							<?php } else { ?>
								<img src="../<?php echo e($row["image_path"]); ?>" alt="<?php echo e($row["title"]); ?>" loading="lazy">
							<?php } ?>
							<h3><?php echo e($row["title"]); ?></h3>
							<p class="lms-book-stock">Disponibles : <b><?php echo (int) $row["available"]; ?></b></p>
						</article>
						<?php } ?>
					</div>
					<?php } else { ?>
						<div class="alert alert-info">Aucun livre ne correspond à votre recherche.</div>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>
	<?php
		include __DIR__ . '/inc/footer.php';
	 ?>
