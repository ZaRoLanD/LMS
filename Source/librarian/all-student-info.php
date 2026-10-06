<?php 		 
    session_start();
    if (!isset($_SESSION["username"])) {
        ?>
            <script type="text/javascript">
                window.location="login.php";
            </script>
        <?php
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
							<p><span>dashboard</span>Control panel</p>
						</div>
					</div>
					<div class="col-md-6">
						<div class="right text-right">
							<a href="dashboard.php"><i class="fas fa-home"></i>home</a>
							<span class="disabled">all student info</span>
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
                                        <th>Reg no</th>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Semester</th>
                                        <th>Dept</th>
                                        <th>Session</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Address</th>
                                    </tr>
                                </thead>
                                <tbody>
                                   <?php                                         $res = q_all(
                                        "select u.username, u.name, u.email, u.phone, u.address,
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