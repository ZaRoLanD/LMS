<?php
/**
 * Retours : la liste des prêts encore ouverts, avec un bouton de retour
 * par ligne. Remplace l'ancienne page de démonstration (données figées)
 * et sert de point d'entrée « Retours » du menu.
 */
require_once __DIR__ . '/inc/db.php';

session_start();
if (!lms_current_librarian()) {
    header('Location: login.php');
    exit;
}

$page = 'return';
include 'inc/header.php';

$today = date('Y-m-d');
$rows  = q_all(
    "select l.*, u.name, u.username, u.role, u.email
     from book_loans l
     join users u on u.id = l.user_id
     where l.returned_at is null
     order by l.due_date, l.id"
);

$late = 0;
foreach ($rows as $row) {
    if ($row['due_date'] !== null && $today > $row['due_date']) {
        $late++;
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
							<span class="disabled">Retours</span>
						</div>
					</div>
				</div>
			</div>
			<div class="container">
				<div class="row">
					<div class="col-md-12">
						<div class="lms-page-actions">
							<a href="issued-books.php" class="btn btn-info"><i class="fas fa-list"></i> Tous les prêts</a>
							<a href="student-issue-book.php" class="btn btn-info"><i class="fas fa-plus"></i> Prêter à un étudiant</a>
							<a href="teacher-issue-book.php" class="btn btn-info"><i class="fas fa-plus"></i> Prêter à un enseignant</a>
						</div>

						<?php if ($late > 0) { ?>
							<div class="alert alert-warning">
								<strong><?php echo $late; ?></strong> prêt(s) en retard : le retour enregistre automatiquement une amende de 50.
							</div>
						<?php } ?>

						<div class="rbook-info">
							<table id="dtBasicExample" class="table table-striped table-dark text-center">
								<thead>
									<tr>
										<th>Titre</th>
										<th>Membre</th>
										<th>Type</th>
										<th>Date de prêt</th>
										<th>Date d'échéance</th>
										<th>État</th>
										<th>Action</th>
									</tr>
								</thead>
								<tbody>
									<?php if (!count($rows)) { ?>
										<tr>
											<td colspan="7" class="lms-muted">Aucun livre n'est actuellement prêté.</td>
										</tr>
									<?php } ?>
									<?php foreach ($rows as $row) {
										$is_late = $row['due_date'] !== null && $today > $row['due_date'];
										echo "<tr>";
										echo "<td>"; echo e($row["book_title"]); echo "</td>";
										echo "<td>"; echo e($row["name"]); echo " ("; echo e($row["username"]); echo ")"; echo "</td>";
										echo "<td>"; echo e(lms_role_label($row["role"])); echo "</td>";
										echo "<td>"; echo e($row["issue_date"]); echo "</td>";
										echo "<td>"; echo e($row["due_date"]); echo "</td>";
										echo "<td>"; echo $is_late ? "<b>En retard</b>" : "À rendre"; echo "</td>";
										echo "<td>";
										?>
											<a href="return.php?id=<?php echo (int) $row["id"]; ?>"
											   class="btn btn-info btn-sm"
											   onclick="return confirm('Enregistrer le retour de « <?php echo e(addslashes($row["book_title"])); ?> » ?');">
												<i class="fas fa-undo-alt"></i> Retourner
											</a>
										<?php
										echo "</td>";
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
		include 'inc/footer.php';
	 ?>
    <script>
        $(document).ready(function () {
            $('#dtBasicExample').DataTable();
            $('.dataTables_length').addClass('bs-select');
        });
    </script>
