<?php
/**
 * Membres : liste unique des étudiants et enseignants.
 *
 * Remplace all-student-info.php, all-teacher-info.php et status.php :
 * un seul tableau, un filtre par rôle, les actions courantes
 * (modifier, approuver, bloquer, message, supprimer) et les deux
 * formulaires d'inscription accessibles en un clic.
 */
require_once __DIR__ . '/inc/db.php';

session_start();
if (!lms_current_librarian()) {
    header('Location: login.php');
    exit;
}

$page = 'members';
include 'inc/header.php';

$filter = isset($_GET['role']) ? (string) $_GET['role'] : 'all';
if (!in_array($filter, array('all', 'student', 'teacher'), true)) {
    $filter = 'all';
}

$sql = "select u.id, u.name, u.username, u.email, u.role, u.status,
               sp.regno, tp.idno
        from users u
        left join student_profiles sp on sp.user_id = u.id
        left join teacher_profiles tp on tp.user_id = u.id
        where u.role in ('student', 'teacher')";
$args = array();

if ($filter !== 'all') {
    $sql .= " and u.role = ?";
    $args[] = $filter;
}
$sql .= " order by u.name, u.id";

$rows = q_all($sql, $args);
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
							<span class="disabled">Membres</span>
						</div>
					</div>
				</div>
			</div>
			<div class="container">
				<div class="row">
					<div class="col-md-12">
						<div class="lms-page-actions">
							<a href="add-student.php" class="btn btn-info"><i class="fas fa-user-plus"></i> Inscrire un étudiant</a>
							<a href="add-teacher.php" class="btn btn-info"><i class="fas fa-user-plus"></i> Inscrire un enseignant</a>
						</div>

						<div class="lms-filter">
							<a href="view-users.php" class="<?php echo $filter === 'all' ? 'is-current' : ''; ?>">Tous</a>
							<a href="view-users.php?role=student" class="<?php echo $filter === 'student' ? 'is-current' : ''; ?>">Étudiants</a>
							<a href="view-users.php?role=teacher" class="<?php echo $filter === 'teacher' ? 'is-current' : ''; ?>">Enseignants</a>
						</div>

						<div class="std-info">
							<table id="dtBasicExample" class="table table-dark table-striped text-center">
								<thead>
									<tr>
										<th>Nom</th>
										<th>Nom d'utilisateur</th>
										<th>Type</th>
										<th>Matricule</th>
										<th>E-mail</th>
										<th>Statut</th>
										<th>Actions</th>
									</tr>
								</thead>
								<tbody>
									<?php if (!count($rows)) { ?>
										<tr>
											<td colspan="7" class="lms-muted">Aucun membre enregistré pour le moment.</td>
										</tr>
									<?php } ?>
									<?php foreach ($rows as $row) {
										$value = $row['role'] === 'student' ? (string) $row['regno'] : (string) $row['idno'];
										echo "<tr>";
										echo "<td>"; echo e($row["name"]); echo "</td>";
										echo "<td>"; echo e($row["username"]); echo "</td>";
										echo "<td>"; echo e(lms_role_label($row["role"])); echo "</td>";
										echo "<td>"; echo e($value); echo "</td>";
										echo "<td>"; echo e($row["email"]); echo "</td>";
										echo "<td>"; echo e(lms_status_label($row["status"])); echo "</td>";
										echo "<td>";
										?>
											<a href="edit-user.php?id=<?php echo (int) $row["id"]; ?>" class="lms-icon-btn" title="Modifier ce membre"><i class="fas fa-edit"></i></a>
											<?php if ($row["status"] !== "active") { ?>
												<a href="approve.php?id=<?php echo (int) $row["id"]; ?>" class="lms-icon-btn" title="Approuver ce compte"><i class="fas fa-check"></i></a>
											<?php } ?>
											<?php if ($row["status"] !== "rejected") { ?>
												<a href="notapprove.php?id=<?php echo (int) $row["id"]; ?>" class="lms-icon-btn" title="Bloquer ce compte"><i class="fas fa-ban"></i></a>
											<?php } ?>
											<a href="<?php echo $row["role"] === "student" ? "send-to-student.php" : "send-to-teacher.php"; ?>?username=<?php echo urlencode($row["username"]); ?>" class="lms-icon-btn" title="Envoyer un message"><i class="fas fa-envelope"></i></a>
											<a href="delete-user.php?id=<?php echo (int) $row["id"]; ?>" class="lms-icon-btn" style="color: red" title="Supprimer ce membre" onclick="return confirm('Supprimer définitivement ce compte ? Son profil et ses emprunts seront supprimés, ses amendes et demandes seront conservées sans titulaire.');"><i class="fas fa-trash"></i></a>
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
