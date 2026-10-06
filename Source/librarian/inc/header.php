<?php
    include 'inc/connection.php';
    $page = isset($page) ? $page : '';   // pages may not define an active menu key
    $not = q_val("select count(*) from book_requests where is_read = 0");
    $lib = lms_current_librarian();
 ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Library Management System</title>
	<link rel="stylesheet" href="inc/css/bootstrap.min.css">
	<link rel="stylesheet" href="inc/css/bootstrap-select.min.css">
	<link rel="stylesheet" href="inc/css/fontawesome-all.min.css">
	<link rel="stylesheet" href="inc/css/datatables.min.css">
	<link rel="stylesheet" href="inc/css/pro1.css">
	<link rel="stylesheet" href="inc/css/lms-modern.css">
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
                    <h3><a href=""><i class="fas fa-book"></i><span>lms</span></a></h3>
				</div>
				<div class="gap-40"></div>
				<div class="profile">
					<div class="profile-pic">
                        <?php
                            if ($lib) {
                                ?><img src="<?php echo $lib["photo"]; ?> " height="" width="" alt="something wrong" class="rounded-circle"></a> <?php
                            }
                        ?>
					</div>
					<div class="profile-info text-center">
						<span>Welcome!</span>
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
					<h3>General</h3>
					<div class="border"></div>
	                <ul>
	                    <li class="menu <?php if($page=='home'){ echo 'active';} ?>">
      						<a href="dashboard.php"><i class="fas fa-home"></i>Dashboard</a>
    					</li>
    					
    					  <li class="menu <?php if($page=='profile'){ echo 'active';} ?>">
      						<a href="profile.php"><i class="fas fa-id-card"></i>profile</a>
    					</li>
	                    <li class="menu <?php if($page=='sinfo'){ echo 'active';} ?>">
      						<a href="all-student-info.php"><i class="fas fa-desktop"></i>all student information</a>
    					</li>
    					<li class="menu <?php if($page=='tinfo'){ echo 'active';} ?>">
      						<a href="all-teacher-info.php"><i class="fas fa-desktop"></i>all teacher information</a>
    					</li>
    					<li class="menu menu-toggle2">
      						<a href="#"><i class="fas fa-location-arrow"></i>manage book <span class="fa fa-chevron-down"></span></a>
      						<ul class="menus2">
      							<li><a href="add-book.php">add book</a></li>
      							<li><a href="display-books.php">display books</a></li>
      						</ul>
    					</li>
	                   <li class="menu menu-toggle1">
      						<a href="#"><i class="fas fa-list-alt"></i>issue book <span class="fa fa-chevron-down"></span></a>
      						<ul class="menus1">
      							<li><a href="student-issue-book.php">student issue book</a></li>
      							<li><a href="teacher-issue-book.php">teacher issue book</a></li>
      						</ul>
    					</li>
    					<li class="menu menu-toggle3">
      						<a href="#"><i class="fas fa-users"></i>manage users <span class="fa fa-chevron-down"></span></a>
      						<ul class="menus3">
      							<li><a href="add-student.php">add student</a></li>
      							<li><a href="add-teacher.php">add teacher</a></li>
      						</ul>
    					</li>
    					 <li class="menu <?php if($page=='ibook'){ echo 'active';} ?>">
      						<a href="issued-books.php"><i class="fas fa-bookmark"></i>issued books</a>
    					</li>
    					<li class="menu <?php if($page=='rbook'){ echo 'active';} ?>">
      						<a href="requested-books.php"><i class="fas fa-book"></i>view requested books</a>
    					</li>
    					<li class="menu menu-toggle4">
      						<a href="#"><i class="far fa-share-square"></i>send message to user <span class="fa fa-chevron-down"></span></a>
      						<ul class="menus4">
      							<li><a href="send-to-student.php">send to student</a></li>
      							<li><a href="send-to-teacher.php">send to teacher</a></li>
      						</ul>
    					</li>
    				</ul>
				</div>
			</div>
			<div class="content">
				<div class="inner">
					<div class="heading text-center">
						<h3>Librarian control panel</h3>
					</div>
					<div class="header-profile text-right">
						<ul>
                            <li class="icon">
                                <a href="requested-books.php" ><i class="fas fa-bell"></i></a>
                                <span class="count" onclick="window.location='requested-books.php'"><b><?php echo $not; ?></b></span>
                            </li>
							<li class="dropdown">
                                <?php
                                     if ($lib) {
                                         ?><a href="" class="dropdown-toggle" data-toggle="dropdown"><img src="<?php echo $lib["photo"]; ?>" alt=""><span><?php echo $_SESSION["username"]; ?></span></a> <?php
                                     }
                                ?>
								<ul class="dropdown-menu">
									<li class="user-header text-center">                                        <?php
                                        if ($lib) {
                                            ?><img src="<?php echo $lib["photo"]; ?>" alt=""> <?php
                                        }
                                        ?>
										<p><?php echo $_SESSION["username"]; ?> - Librarian</p>
									</li>
									<li class="user-footer">
										<ul>
											<li>
												<a href="profile.php">profile</a>
											</li>
											<li>
												<a href="logout.php">logout</a>
											</li>
										</ul>
									</li>														
								</ul>
							</li>
						</ul>
					</div>															
				</div>