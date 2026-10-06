<?php 
     session_start();
    if (!isset($_SESSION["username"])) {
        ?>
            <script type="text/javascript">
                window.location="login.php";
            </script>
        <?php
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
							<p><span>dashboard</span>Control panel</p>
						</div>
					</div>
					<div class="col-md-6">
						<div class="right text-right">
							<a href="dashboard.php"><i class="fas fa-home"></i>home</a>
							<span class="disabled">issued books</span>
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
                                                <th>Books Name</th>
                                                <th>Issue Date</th>
                                                <th>Return Date</th>
                                                <th>User Type</th>
                                                <th>Name</th>
                                                <th>Username</th>
                                                <th>Email</th>
                                                <th>Return Book</th>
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
                                                    echo "<td>"; echo e($row["role"]); echo "</td>";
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