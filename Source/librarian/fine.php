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
							<span class="disabled">Amendes</span>
						</div>
					</div>
				</div>
				<div class="issued-content">
					<div class="row">
						<div class="col-md-12">
							<div class="rbook-info status">
                                 <table id="dtBasicExample" class="table table-striped table-dark text-center">
                                       <thead>
                                            <tr>
                                                <th>Nom d'utilisateur</th>
                                                <th>Type d'utilisateur</th>
                                                <th>E-mail</th>
                                                <th>Titre</th>
                                                <th>Montant</th>
                                                <th>Action</th>
                                            </tr>
                                       </thead>
                                       <tbody>
                                           <?php
                                                $res = q_all(
                                                    "select fr.*, u.username, u.role, u.email
                                                     from fine_records fr
                                                     left join users u on u.id = fr.user_id
                                                     order by fr.id desc"
                                                );
                                                foreach ($res as $row) {
                                                    echo "<tr>";
                                                    echo "<td>"; echo e($row["username"]); echo "</td>";
                                                    echo "<td>"; echo e(lms_role_label($row["role"])); echo "</td>";
                                                    echo "<td>"; echo e($row["email"]); echo "</td>";
                                                    echo "<td>"; echo e($row["book_title"]); echo "</td>";
                                                    echo "<td>"; echo e($row["amount"]); echo "</td>";
													echo "<td>";
													?><a href="edit-fine.php?id=<?php echo (int) $row["id"]; ?>" class="lms-icon-btn" title="Modifier cette amende"><i class="fas fa-edit"></i></a> <a href="delete-fine.php?id=<?php echo (int) $row["id"]; ?>" class="lms-icon-btn" style="color: red" title="Supprimer cette amende"><i class="fas fa-trash"></i></a><?php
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