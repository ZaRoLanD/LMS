<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$role = lms_require_login(null);
$rcfg = lms_role_config($role);

$page = 'books';
include __DIR__ . '/inc/header.php';

if (isset($_POST["submit1"])) {
    $res = q_all("select * from books where title like concat(?, '%')", array($_POST["search"]));
    echo "<table class='table control-books'>";
} else {
    $res = q_all("select * from books where available > 0");
    echo "<table id='dtBasicExample' class='table control-books'>";
}
?>
	<!--dashboard area-->
	<div class="dashboard-content">
		<div class="dashboard-header">
			<div class="container">
				<div class="row">
					<div class="col-md-6">
						<div class="left">
							<p><span>Tableau de bord</span><?php echo e($rcfg['panel']); ?></p>
						</div>
					</div>
					<div class="col-md-6">
						<div class="right text-right">
							<a href="dashboard.php?role=<?php echo urlencode($role); ?>"><i class="fas fa-home"></i>Accueil</a>
							<span class="disabled">Livres</span>
						</div>
					</div>
				</div>
			</div>
			<div class="books">
				<form action="" method="post" name="form1">
					<table class="table ">
						<tr>
							<td>
								<input type="text" name="search" class="form-control" placeholder="Titre du livre">
							</td>
							<td>
								 <input type="submit" name="submit1" class="btn btn-info" value="Rechercher">
							</td>
						</tr>
					</table>
                </form>
                <?php
                    $i = 0;
                    foreach ($res as $row) {
                        $i = $i + 1;
                        echo "<td>";
                        if ($row["file_path"] !== '') {
                            ?> <a href="../<?php echo $row["file_path"]; ?>" target="_blank"><img src="../<?php echo $row["image_path"]; ?>" alt=""></a> <?php
                        } else {
                            ?> <img src="../<?php echo $row["image_path"]; ?>" alt=""> <?php
                        }
                        echo "</br>";
                        echo "</br>";
                        echo "<b>" . e($row["title"]); "</b>";
                        echo "</br>";
                        echo "<b>" . "Disponibles : " . e($row["available"]); "</b>";
                        echo "</td>";

                        if ($i >= 4) {
                            echo "</tr>";
                            echo "<tr>";
                            $i = 0;
                        }
                    }
                    echo "</tr>";
                    echo "</table>";
                ?>
			</div>
		</div>
	</div>
	<?php
		include __DIR__ . '/inc/footer.php';
	 ?>
 <script>
    $(document).ready(function () {
    $('#dtBasicExample').DataTable();
    $('.dataTables_length').addClass('bs-select');
    });
  </script>
