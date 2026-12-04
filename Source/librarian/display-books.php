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
							<span class="disabled">Lister les livres</span>
						</div>
					</div>
				</div>				
			</div>	
            <div class="container">
                <div class="row">
                    <div class="col-md-12">
                        <div class="dbooks">
                            <table id="dtBasicExample" class="table table-striped table-dark text-center">
                           <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Titre</th>
                                    <th>Auteur</th>
                                    <th>Publication</th>
                                    <th>Date d'achat</th>
                                    <th>Prix</th>
                                    <th>Quantité</th>
                                    <th>Disponibles</th>
                                    <th>Actions</th>
                                </tr>
                           </thead>
                            
                            <tbody>
                             <?php
                                 $res = q_all("select * from books order by id");
                                 foreach ($res as $row) {
                                    echo "<tr>";
                                    echo "<td>"; ?><img src="../<?php echo e($row["image_path"]); ?>" height="100" width="100" alt="" loading="lazy"> <?php echo "</td>";
                                    echo "<td>";
                                    echo e($row["title"]);
                                    echo "</td>";
                                    echo "<td>";
                                    echo e($row["author"]);
                                    echo "</td>";
                                    echo "<td>";
                                    echo e($row["publication"]);
                                    echo "</td>";
                                    echo "<td>";
                                    echo e($row["purchase_date"]);
                                    echo "</td>";
                                    echo "<td>";
                                    echo e($row["price"]);
                                    echo "</td>";
                                    echo "<td>";
                                    echo e($row["quantity"]);
                                    echo "</td>";
                                    echo "<td>";
                                    echo e($row["available"]);
                                    echo "</td>";
                                     echo "<td>";
                                    ?><a href="update-details.php?id=<?php echo (int) $row["id"]; ?>" class="lms-icon-btn" title="Modifier ce livre"><i class="fas fa-edit"></i></a>
                                    <a href="delete-book.php?id=<?php echo (int) $row["id"]; ?>" class="lms-icon-btn" title="Supprimer ce livre"><i class="fas fa-trash"></i></a><?php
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