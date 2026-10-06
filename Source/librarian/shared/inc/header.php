<?php
/**
 * Shared header/sidebar for the user portal.
 * Expects: $role (string), $page (active menu key).
 */

require_once dirname(__DIR__, 2) . '/inc/db.php';

$rcfg = lms_role_config($role);
$user = lms_user_by_username($_SESSION[$rcfg['session_key']]);

if (!$user) {
    // Account deleted while the session was alive.
    header('Location: ../logout.php');
    exit;
}
$me = $user['username'];

$not = q_val(
    "select count(*) from messages where receiver_id = ? and is_read = 0",
    array($user['id'])
);

$user_row = $user;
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
						<?php if ($user_row) { ?>
							<img src="<?php echo e($user_row["photo"]); ?>" alt="profile" class="rounded-circle">
						<?php } ?>
					</div>
					<div class="profile-info text-center">
						<span>Welcome!</span>
						<h2><?php echo e($me); ?></h2>
					</div>
				</div>
				<div class="gap-30"></div>
				<div class="sidebar-menu">
					<h3>General</h3>
					<div class="border"></div>
	                <ul>
	                    <li class="menu <?php if ($page == 'home') { echo 'active'; } ?>">
     						<a href="dashboard.php?role=<?php echo urlencode($role); ?>"><i class="fas fa-home"></i>Dashboard</a>
   						</li>
					    <li class="menu menu-toggle1">
     						<a href="#"><i class="fas fa-id-card"></i>My profile <span class="fa fa-chevron-down"></span></a>
                            <ul class="menus1">
                                <li><a href="changepass.php?role=<?php echo urlencode($role); ?>">change password</a></li>
                                <li><a href="profile.php?role=<?php echo urlencode($role); ?>">profile</a></li>
                            </ul>
   						</li>
    					<li class="menu <?php if ($page == 'ibook') { echo 'active'; } ?>">
     						<a href="my-issued-books.php?role=<?php echo urlencode($role); ?>"><i class="fas fa-book"></i>my issued books</a>
   						</li>
   						<li class="menu <?php if ($page == 'books') { echo 'active'; } ?>">
     						<a href="books.php?role=<?php echo urlencode($role); ?>"><i class="fas fa-book"></i>books</a>
   						</li>
   						<li class="menu <?php if ($page == 'rbook') { echo 'active'; } ?>">
     						<a href="request-book.php?role=<?php echo urlencode($role); ?>"><i class="fas fa-book"></i>request book</a>
   						</li>
                    </ul>
				</div>
			</div>
			<div class="content">
				<div class="inner">
					<div class="heading text-center">
						<h3>Library Management System</h3>
					</div>
					<div class="header-profile text-right">
						<ul>
							<li class="icon">
								<a href="notifications.php?role=<?php echo urlencode($role); ?>"><i class="fas fa-bell"></i></a>
								<span class="count" onclick="window.location='notifications.php?role=<?php echo urlencode($role); ?>'"><b><?php echo $not; ?></b></span>
							</li>
							<li class="dropdown">
								 <a href="" class="dropdown-toggle" data-toggle="dropdown"><img src="<?php echo e($user_row ? $user_row["photo"] : ''); ?>" alt=""><span><?php echo e($me); ?></span></a>
								<ul class="dropdown-menu">
									<li class="user-header text-center">
										<img src="<?php echo e($user_row ? $user_row["photo"] : ''); ?>" alt="">
										<p><?php echo e($me); ?> - <?php echo e($rcfg['label']); ?></p>
									</li>
									<li class="user-footer">
										<ul>
											<li>
												<a href="profile.php?role=<?php echo urlencode($role); ?>">profile</a>
											</li>
											<li>
												<a href="logout.php?role=<?php echo urlencode($role); ?>">logout</a>
											</li>
										</ul>
									</li>
								</ul>
							</li>
						</ul>
					</div>
