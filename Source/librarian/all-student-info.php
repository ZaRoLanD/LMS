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

    $page = 'sinfo';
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
							<span class="disabled">Tous les étudiants</span>
						</div>
					</div>
				</div>
			</div>					
		</div>
        <div class="student-wrapper">
           <div class="container">
                <div class="row">
                    <div class="col-md-12">
                        <div class="std-info">
                            <table id="dtBasicExample" class="table table-dark table-striped text-center">
                                <thead>
                                    <tr>
                                        <th>Matricule</th>
                                        <th>Nom</th>
                                        <th>Nom d'utilisateur</th>
                                        <th>Semestre</th>
                                        <th>Département</th>
                                        <th>Session</th>
                                        <th>E-mail</th>
                                        <th>Téléphone</th>
                                        <th>Adresse</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                   <?php                                         $res = q_all(
                                        "select u.id, u.username, u.name, u.email, u.phone, u.address,
                                                sp.regno, sp.semester, sp.department, sp.session_year
                                         from student_profiles sp
                                         join users u on u.id = sp.user_id
                                         order by u.id desc"
                                     );                                         foreach ($res as $row) {
                                            echo "<tr>";
                                            echo "<td>"; echo e($row["regno"]); echo "</td>";
                                            echo "<td>"; echo e($row["name"]); echo "</td>";
                                            echo "<td>"; echo e($row["username"]); echo "</td>";
                                            echo "<td>"; echo e($row["semester"]); echo "</td>";
                                            echo "<td>"; echo e($row["department"]); echo "</td>";
                                            echo "<td>"; echo e($row["session_year"]); echo "</td>";
                                            echo "<td>"; echo e($row["email"]); echo "</td>";
                                            echo "<td>"; echo e($row["phone"]); echo "</td>";
                                            echo "<td>"; echo e($row["address"]); echo "</td>";
                                            echo "<td>";
                                            ?><a href="edit-user.php?id=<?php echo (int) $row["id"]; ?>" class="lms-icon-btn" title="Modifier ce membre"><i class="fas fa-edit"></i></a><?php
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
	<?php 
		include 'inc/footer.php';
	 ?>
    <script>
        $(document).ready(function () {
            $('#dtBasicExample').DataTable();
            $('.dataTables_length').addClass('bs-select');
        });
    </script>		