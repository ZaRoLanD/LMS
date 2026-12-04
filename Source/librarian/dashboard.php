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
    $page = 'home';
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
							<span class="disabled">Tableau de bord</span>
						</div>
					</div>
				</div>
				<div class="row counterup">
					<div class="col-md-3 col-sm-3 col-xs-12 control">
						<div class="box">
							<div class="icon">
								<i class="fa fa-users"></i>
							</div>
							<div class="text">
								<h3><span class="counter">
                                    <?php
                                         $count = q_val("select count(*) from users where role in ('student','teacher')");
                                         echo $count;
                                    ?>
                                    </span></h3>
								<h4><a href="view-users.php">Membres</a></h4>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-3 col-xs-12 control">
						<div class="box box2">
							<div class="icon">
								<i class="fa fa-rocket"></i>
							</div>
							<div class="text">
								<h3><span class="counter">
                                    <?php
                                         $count = q_val("select count(*) from book_loans where returned_at is null");
                                         echo $count;
                                    ?>
                                    </span></h3>
								<h4><a href="issued-books.php">Livres prêtés</a></h4>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-3 col-xs-12 control">
						<div class="box box3">
							<div class="icon">
								<i class="fa fa-book"></i>
							</div>
							<div class="text">
								<h3><span class="counter">
                                    <?php
                                         $count = q_val("select count(*) from books");
                                         echo $count;
                                    ?>
                                    </span></h3>
								<h4><a href="display-books.php">Livres</a></h4>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-3 col-xs-12 control">
						<div class="box box4">
							<div class="icon">
								<i class="fas fa-dollar-sign"></i>
							</div>
							<div class="text">
								<h3><span class="counter">
                                     <?php
                                         $count = q_val("select coalesce(sum(amount), 0) from fine_records");
                                         echo $count;
                                    ?>
                                    </span></h3>
								<h4><a href="fine.php">Amendes</a></h4>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-3 col-xs-12 control">
						<div class="box box3">
							<div class="icon">
								<i class="fas fa-book"></i>
							</div>
							<div class="text">
								<h4 class="mt-20"><a href="display-books.php">Gérer les livres</a></h4>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-3 col-xs-12 control">
						<div class="box box4">
							<div class="icon">
								<i class="fas fa-user"></i>
							</div>
							<div class="text">
								<h4 class="mt-20"><a href="view-users.php">Gérer les membres</a></h4>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-3 col-xs-12 control">
						<div class="box">
							<div class="icon">
								<i class="fas fa-undo-alt"></i>
							</div>
							<div class="text">
								<h4 class="mt-20"><a href="return-book.php">Retours</a></h4>
							</div>
						</div>
					</div>
					<div class="col-md-3 col-sm-3 col-xs-12 control">
						<div class="box box2">
							<div class="icon">
								<i class="fas fa-book"></i>
							</div>
							<div class="text">
								<h4 class="mt-10"><a href="requested-books.php">Demandes de livres</a></h4>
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