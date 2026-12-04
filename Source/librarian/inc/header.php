<?php
    include 'inc/connection.php';
    $page = isset($page) ? $page : '';   // pages may not define an active menu key
    $not = (int) q_val("select count(*) from book_requests where is_read = 0");
    $lib = lms_current_librarian();
 ?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>LMS — Système de Gestion de Bibliothèque</title>
	<link rel="stylesheet" href="inc/css/bootstrap.min.css">
	<link rel="stylesheet" href="inc/css/bootstrap-select.min.css">
	<link rel="stylesheet" href="inc/css/fontawesome-all.min.css">
	<link rel="stylesheet" href="inc/css/datatables.min.css">
	<link rel="stylesheet" href="inc/css/pro1.css">
	<link rel="stylesheet" href="inc/css/lms-modern.css">
	<link rel="stylesheet" href="inc/css/lms-avatar.css">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
	<script>
		/* Anti-flash : applique le thème enregistré avant la première peinture. */
		(function () {
			var t = null;
			try { t = localStorage.getItem('lms-theme'); } catch (e) {}
			if (!t) { t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light'; }
			document.documentElement.setAttribute('data-lms-theme', t);
		})();
	</script>
</head>
<body>
	<div class="main-content">
		<div class="wrapper">
			<div class="left-sidebar">
				<div class="p-title">
                    <h3><a href="dashboard.php"><i class="fas fa-book"></i><span>lms</span></a></h3>
				</div>
				<div class="gap-40"></div>
				<div class="profile">
					<div class="profile-pic">
                        <?php
                            if ($lib) {
                                echo lms_avatar($lib["name"], 'lms-avatar-sidebar');
                            }
                        ?>
					</div>
					<div class="profile-info text-center">
						<span>Bienvenue !</span>
						<h2>
              <?php
                if ($lib) {
                  echo $lib["name"];
                }
              ?>
              
            </h2>
					</div>
				</div>
				<div class="gap-30"></div>
				<div class="sidebar-menu">
					<h3>Navigation</h3>
					<div class="border"></div>
	                <ul>
	                    <li class="menu <?php if($page=='home'){ echo 'active';} ?>">
      						<a href="dashboard.php"><i class="fas fa-home"></i>Tableau de bord</a>
    					</li>
	                    <li class="menu <?php if($page=='books'){ echo 'active';} ?>">
      						<a href="display-books.php"><i class="fas fa-book"></i>Livres</a>
    					</li>
	                    <li class="menu <?php if($page=='addbook'){ echo 'active';} ?>">
      						<a href="add-book.php"><i class="fas fa-plus-circle"></i>Ajouter un livre</a>
    					</li>
	                    <li class="menu <?php if($page=='ibook'){ echo 'active';} ?>">
      						<a href="issued-books.php"><i class="fas fa-bookmark"></i>Prêts</a>
    					</li>
	                    <li class="menu <?php if($page=='return'){ echo 'active';} ?>">
      						<a href="return-book.php"><i class="fas fa-undo-alt"></i>Retours</a>
    					</li>
	                    <li class="menu <?php if($page=='members'){ echo 'active';} ?>">
      						<a href="view-users.php"><i class="fas fa-users"></i>Membres</a>
    					</li>
	                    <li class="menu <?php if($page=='rbook'){ echo 'active';} ?>">
      						<a href="requested-books.php"><i class="fas fa-inbox"></i>Demandes de livres<?php if ($not > 0) { ?><span class="lms-menu-badge"><?php echo $not; ?></span><?php } ?></a>
    					</li>
	                    <li class="menu <?php if($page=='fine'){ echo 'active';} ?>">
      						<a href="fine.php"><i class="fas fa-dollar-sign"></i>Amendes</a>
    					</li>
    				</ul>
					<h3>Compte</h3>
					<div class="border"></div>
					<ul>
	                    <li class="menu <?php if($page=='profile'){ echo 'active';} ?>">
      						<a href="profile.php"><i class="fas fa-id-card"></i>Profil</a>
    					</li>
	                    <li class="menu">
      						<a href="logout.php"><i class="fas fa-sign-out-alt"></i>Déconnexion</a>
    					</li>
    				</ul>
				</div>
			</div>
			<div class="content">
				<div class="inner">
					<div class="heading text-center">
						<h3>Panneau du bibliothécaire</h3>
					</div>
					<div class="header-profile text-right">
						<ul>
                            <li class="icon">
                                <a href="requested-books.php" title="Demandes de livres non lues"><i class="fas fa-bell"></i></a>
                                <?php if ($not > 0) { ?>
                                    <span class="count" onclick="window.location='requested-books.php'"><b><?php echo $not; ?></b></span>
                                <?php } ?>
                            </li>
							<li class="dropdown">
                                <?php
                                     if ($lib) {
                                         echo '<a href="profile.php" class="dropdown-toggle" data-toggle="dropdown">'
                                             . lms_avatar($lib["name"], 'lms-avatar-header')
                                             . '<span>' . e($_SESSION["username"]) . '</span></a>';
                                     }
                                ?>
								<ul class="dropdown-menu">
									<li class="user-header text-center">                                        <?php
                                        if ($lib) {
                                            echo lms_avatar($lib["name"], 'lms-avatar-dropdown');
                                        }
                                        ?>
										<p><?php echo e($_SESSION["username"]); ?> — Bibliothécaire</p>
									</li>
									<li class="user-footer">
										<ul>
											<li>
												<a href="profile.php">Profil</a>
											</li>
											<li>
												<a href="logout.php">Déconnexion</a>
											</li>
										</ul>
									</li>
								</ul>
							</li>
						</ul>
					</div>
				</div>
