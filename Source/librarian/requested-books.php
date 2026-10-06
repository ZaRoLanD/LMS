<?php 
     session_start();
    if (!isset($_SESSION["username"])) {
        ?>
            <script type="text/javascript">
                window.location="login.php";
            </script>
        <?php
    }
    $page = 'rbook';
    include 'inc/header.php';
    include 'inc/connection.php';
    q("update book_requests set is_read = 1");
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
							<span class="disabled">requested books</span>
						</div>
					</div>
				</div>
				<div class="issued-content">
					<div class="row">
						<div class="col-md-12">
							<div class="rbook-info status">
								<table id="dtBasicExample" class="table  table-striped table-dark text-center">
									<thead>
										<tr>
											<th>Name</th>
											<th>Username</th>
											<th>User Type</th>								
											<th>Email</th>
											<th>Book Name</th>
											<th>Book Url</th>										
										</tr>
									</thead>
									<tbody>
                                    <?php
                                        $res = q_all(
                                            "select br.*, u.name, u.username, u.role, u.email
                                             from book_requests br
                                             left join users u on u.id = br.user_id
                                             order by br.id desc"
                                        );
                                        foreach ($res as $row) {
                                            echo "<tr>";
                                            echo "<td>"; echo e($row["name"]); echo "</td>";
                                            echo "<td>"; echo e($row["username"]); echo "</td>";
                                            echo "<td>"; echo e($row["role"]); echo "</td>";
                                            echo "<td>"; echo e($row["email"]); echo "</td>";
                                            echo "<td>"; echo e($row["book_title"]); echo "</td>";
                                            echo "<td>";
                                            ?><a href="<?php echo e($row['url']); ?>" target="_blank">View</a><?php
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