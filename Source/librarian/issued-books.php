<?php 
     session_start();
    if (!isset($_SESSION["username"])) {
        ?>
            <script type="text/javascript">
                window.location="login.php";
            </script>
        <?php
        exit;
    }
    $page = 'ibook';
    include 'inc/header.php';
    include 'inc/connection.php';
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
							<span class="disabled">Livres prêtés</span>
						</div>
					</div>
				</div>
				<div class="issued-content">
					<div class="lms-page-actions">
						<a href="student-issue-book.php" class="btn btn-info"><i class="fas fa-plus"></i> Prêter à un étudiant</a>
						<a href="teacher-issue-book.php" class="btn btn-info"><i class="fas fa-plus"></i> Prêter à un enseignant</a>
						<a href="return-book.php" class="btn btn-info"><i class="fas fa-undo-alt"></i> Retours</a>
					</div>
					<div class="row">
						<div class="col-md-12">
							<div class="rbook-info status">
                                  <table id="dtBasicExample" class="table table-striped table-dark text-center">
                                       <thead>
                                            <tr>
                                                <th>Titre</th>
                                                <th>Date de prêt</th>
                                                <th>Date de retour</th>
                                                <th>Type d'utilisateur</th>
                                                <th>Nom</th>
                                                <th>Nom d'utilisateur</th>
                                                <th>E-mail</th>
                                                <th>Retour</th>
                                            </tr>
                                       </thead>
                                        <tbody>
                                            <?php 
                                                $res = q_all(
                                                    "select l.*, u.username, u.name, u.email, u.role
                                                     from book_loans l
                                                     join users u on u.id = l.user_id
                                                     order by l.id desc"
                                                );
                                                foreach ($res as $row) {
                                                    echo "<tr>";
                                                    echo "<td>"; echo e($row["book_title"]); echo "</td>";
                                                    echo "<td>"; echo e($row["issue_date"]); echo "</td>";
                                                    echo "<td>"; echo e($row["due_date"]); echo "</td>";
                                                    echo "<td>"; echo e(lms_role_label($row["role"])); echo "</td>";
                                                    echo "<td>"; echo e($row["name"]); echo "</td>";
                                                    echo "<td>"; echo e($row["username"]); echo "</td>";
                                                    echo "<td>"; echo e($row["email"]); echo "</td>";
                                                    echo "<td>";
                                                   ?>
                                                        <ul>
                                                            <?php if ($row["returned_at"] === null) { ?>
                                                                <li><a href="return.php?id=<?php echo $row["id"]; ?>"><i class="fas fa-undo-alt"></i></a></li>
                                                            <?php } ?>
                                                            <li><a href="delete.php?id=<?php echo $row["id"]; ?>"><i class="fas fa-trash"></i></a></li>
                                                        </ul> 
                                                    <?php 
                                                    echo "</td>";
                                                    echo "</tr>";
                                                }
                                             ?>
                                        </tbody>
                                  </table>
							</div>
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