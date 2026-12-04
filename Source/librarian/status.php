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
							<span class="disabled">Statut des utilisateurs</span>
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
                                                <th>Nom</th>
                                                <th>Nom d'utilisateur</th>
                                                <th>Type d'utilisateur</th>
                                                <th>E-mail</th>
                                                <th>Statut</th>
                                                <th>Action</th>
                                            </tr>
                                       </thead>
                                       <tbody>
                                           <?php
                                                $res = q_all("select * from users where role in ('student','teacher') ORDER BY id DESC");
                                                foreach ($res as $row) {
                                                    echo "<tr>";
                                                    echo "<td>"; echo e($row["name"]); echo "</td>";
                                                    echo "<td>"; echo e($row["username"]); echo "</td>";
                                                    echo "<td>"; echo e(lms_role_label($row["role"])); echo "</td>";
                                                    echo "<td>"; echo e($row["email"]); echo "</td>";
                                                    echo "<td>"; echo e(lms_status_label($row["status"])); echo "</td>";
                                                    echo "<td>";
                                                    ?>
                                                        <ul>
                                                            <li><a href="approve.php?id=<?php echo $row["id"]; ?>"><i class="fas fa-location-arrow"></i></a></li>
                                                            <li><a href="notapprove.php?id=<?php echo $row["id"]; ?>"><i class="fas fa-allergies"></i></a></li>
                                                            <li><a href="edit-user.php?id=<?php echo (int) $row["id"]; ?>" title="Modifier ce compte"><i class="fas fa-edit"></i></a></li>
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