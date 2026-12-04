<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$role = lms_require_login(null);
$rcfg = lms_role_config($role);
$user = lms_user_by_username($_SESSION[$rcfg['session_key']]);
$me   = $user['username'];

$page = 'home';
include __DIR__ . '/inc/header.php';

$res = lms_issued_books($user['id']);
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
							<span class="disabled">Tableau de bord</span>
						</div>
					</div>
				</div>
			</div>
			<div class="container">
				<div class="lms-page-actions">
					<a href="books.php?role=<?php echo urlencode($role); ?>" class="btn btn-info"><i class="fas fa-book"></i> Parcourir les livres</a>
					<a href="request-book.php?role=<?php echo urlencode($role); ?>" class="btn btn-info"><i class="fas fa-book"></i> Demander un livre</a>
					<a href="my-issued-books.php?role=<?php echo urlencode($role); ?>" class="btn btn-info"><i class="fas fa-bookmark"></i> Mes emprunts</a>
					<a href="profile.php?role=<?php echo urlencode($role); ?>" class="btn btn-info"><i class="fas fa-id-card"></i> Mon profil</a>
				</div>
				<div class="row">
					<div class="col-md-12">
						<div class="st-issuedBook">
							<table id="dtBasicExample" class="table table-dark table-striped text-center">							<thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Date de prêt</th>
                                        <th>Date de retour</th>
                                        <th>Statut</th>
							   </tr>
							</thead>
							<tbody>
								<?php if (!count($res)) { ?>
									<tr>
										<td colspan="4" class="lms-muted">Aucun emprunt pour le moment.</td>
									</tr>
								<?php } ?>
								<?php foreach ($res as $row) {
                                    echo "<tr>";
                                    echo "<td>"; echo e($row["book_title"]); echo "</td>";
                                    echo "<td>"; echo e($row["issue_date"]); echo "</td>";
                                    echo "<td>"; echo e($row["due_date"]); echo "</td>";
                                    echo "<td>"; echo e($row["returned_at"] ? 'retourné' : 'prêté'); echo "</td>";
                                    echo "</tr>";
                                } ?>
							  </tbody>
							</table>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
		include __DIR__ . '/inc/footer.php';
	 ?>
 <script>
    $(document).ready(function () {
    $('#dtBasicExample').DataTable();
    $('.dataTables_length').addClass('bs-select');
    });
  </script>
