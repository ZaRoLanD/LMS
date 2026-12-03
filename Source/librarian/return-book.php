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
							<span class="disabled">Retour de livre</span>
						</div>
					</div>
				</div>
				<div class="rBook">
					<form action="" method="post" name="form1">
                       <table class="table table-bordered">
                           <tr>
                               <td>
                                   <select name="enr" class="form-control">
                                        <option value="">14502000020</option>
                                        <option value="">14502000007</option>
                                        <option value="">14502000008</option>
                                   </select>
                               </td>
                               <td>
                                   <input type="submit" name="submit1" class="btn btn-info form-control" value="Rechercher">
                               </td>
                           </tr>
                       </table>
                   </form>
                   <div class="row">
						<div class="col-md-12">
							<div class="rbook-info">
								<table class="table  table-striped table-dark text-center">
									<thead>
										<tr>
											<th>Matricule</th>
											<th>Nom</th>
											<th>Nom d'utilisateur</th>
											<th>Semestre</th>
											<th>Département</th>
											<th>Titre</th>
											<th>Date de prêt</th>
											<th>E-mail</th>
											<th>Téléphone</th>
											<th>Retour</th>
										</tr>
									</thead>
									<tbody>
										<tr>
											<td>14502000020</td>
											<td>Mostafizur Rahman</td>
											<td>utter333</td>
											<td>8th</td>
											<td>CSE</td>
											<td>Computer Network & Secutity</td>
											<td>22/03/19</td>
											<td>mamun@gmail.com</td>
											<td>01721585268</td>
											<td ><a href="return.php" class="link">Retourner</a></td>
										</tr>
										<tr>
											<td>14502000020</td>
											<td>Mostafizur Rahman</td>
											<td>utter333</td>
											<td>8th</td>
											<td>CSE</td>
											<td>Computer Network & Secutity</td>
											<td>22/03/19</td>
											<td>mamun@gmail.com</td>
											<td>01721585268</td>
											<td><a href="return.php" .std-info>Retourner</a></td>
										</tr>
										<tr>
											<td>14502000020</td>
											<td>Mostafizur Rahman</td>
											<td>utter333</td>
											<td>8th</td>
											<td>CSE</td>
											<td>Designing for Safe Use</td>
											<td>22/03/19</td>
											<td>mamun@gmail.com</td>
											<td>01721585268</td>
											<td><a href="return.php" .std-info>Retourner</a></td>
										</tr>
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