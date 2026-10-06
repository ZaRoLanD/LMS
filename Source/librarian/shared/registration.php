<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/inc/connection.php';
$role = lms_role(isset($_GET['role']) ? $_GET['role'] : 'student');
require_once __DIR__ . '/function.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<title>Library Management System</title>
	<link rel="stylesheet" href="inc/css/bootstrap.min.css">
	<link rel="stylesheet" href="inc/css/fontawesome-all.min.css">    <link rel="stylesheet" href="inc/css/pro1.css">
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
    <style>
        .registration{
            background-image: url(inc/img/3.jpg);
            margin-bottom: 30px;
            padding: 50px;
            padding-bottom: 70px;
        }
        .reg-header h2{
            color: #DDDDDD;
            z-index: 999999;
        }
        .login-body h4{
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
	<div class="registration">
		<div class="reg-wrapper">
			<div class="reg-header text-center">
				<h2>Library management system</h2>
                <div class="gap-20"></div>
                <div class="role-switch text-center">
                    <a href="registration.php?role=student" style="color:#fff;<?php echo $role === 'student' ? 'font-weight:bold;text-decoration:underline;' : ''; ?>">Student registration</a>
                    &nbsp;|&nbsp;
                    <a href="registration.php?role=teacher" style="color:#fff;<?php echo $role === 'teacher' ? 'font-weight:bold;text-decoration:underline;' : ''; ?>">Teacher registration</a>
                </div>
			</div>
			<div class="gap-40"></div>
			<div class="reg-body">
				<h4 style="text-align: center; margin-bottom: 25px;"><?php echo e(lms_role_config($role)['label']); ?> registration form</h4>
				<form action="" class="form-inline" method="post">
				<?php if (isset($s_msg)): ?>
                    <span class="success"> <?php echo $s_msg; ?></span>
                <?php endif ?>
                <?php if (isset($error_m)): ?>
					<span class="error"> <?php echo $error_m; ?></span>
				<?php endif ?>
					 <div class="form-group">
					 	 <label for="name" class="text-right">Name <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Your Name" name="name"/>
                    </div>
                    <div class="form-group">
                    	 <label for="username">Username <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Username" name="username" />
                    </div>
                     <?php if (isset($error_ua)): ?>
                     <span class="error"> <?php echo $error_ua; ?></span>
                      <?php endif ?>
                      <?php if (isset($error_uname)): ?>
                     <span class="error"> <?php echo $error_uname; ?></span>
                      <?php endif ?>
                    <div class="form-group">
                    	 <label for="password">Password <span>*</span></label>
                        <input type="password" class="form-control custom" placeholder="Password" name="password"/>
                    </div>
					<?php if (isset($error_pw)): ?>
                     <span class="error"> <?php echo $error_pw; ?></span>
                      <?php endif ?>
<?php if ($role === 'teacher') { ?>
                    <div class="form-group">
                    	 <label for="lecturer">Lecturer <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="lecturer / dept" name="lecturer"/>
                    </div>
<?php } ?>
                    <div class="form-group">
                    	 <label for="email">Email <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Gmail" name="email"/>
                    </div>
                    <?php if (isset($e_msg)): ?>
                    <span class="error"><?php echo $e_msg; ?> </span>
                    <?php endif ?>
                    <?php if (isset($error_email)): ?>
                    <span class="error"><?php echo $error_email; ?> </span>
                    <?php endif ?>
                    <div class="form-group">
                    	 <label for="phone">Phone No <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Phone No" name="phone"/>
                    </div>
                    <?php if (isset($error_phone)): ?>
                    <span class="error"><?php echo $error_phone; ?></span>
                      <?php endif ?>
<?php if ($role === 'student') { ?>
					<div class="form-group">
					    <label for="sem">Select Semester <span>*</span></label>
					    <select class="form-control custom" name="sem">
							<option>1th</option>
							<option>2nd</option>
							<option>3rd</option>
							<option>4th</option>
							<option>5th</option>
							<option>6th</option>
							<option>7th</option>
							<option>8th</option>
					    </select>
					</div>
                    <div class="form-group">
					    <label for="dept">Department <span>*</span></label>
					    <select class="form-control custom" name="dept">
							<option>CSE</option>
							<option>EEE</option>
							<option>ECE</option>
							<option>BBA</option>
							<option>Others</option>
					    </select>
					</div>
                    <div class="form-group">
                    	 <label for="session">Session <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="14/15" name="session"/>
                    </div>
                    <div class="form-group">
                    	 <label for="regno">Registration No <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Registration No" name="regno"/>
                    </div>
<?php } else { ?>
                    <div class="form-group">
                    	 <label for="idno">Id No <span>*</span></label>
                        <input type="text" class="form-control custom" placeholder="Id No" name="idno"/>
                    </div>
<?php } ?>
<?php if ($role === 'student' && isset($error_reg)): ?>
                    <span class="error"><?php echo $error_reg; ?></span>
<?php endif ?>
                    <div class="form-group">
                    	 <label for="address">Address <span>*</span></label>
                        <textarea name="address" id="address" class="form-control custom" placeholder="Your address"></textarea>
                    </div>
                    <div class="submit">
                    	<input type="submit" value="Register" name="submit" class="btn change text-center">
                    </div>
				</form>
			</div>
		</div>
	</div>

    <div class="footer text-center">
        <p>&copy; All rights reserved utter pompously</p>
    </div>

	<script src="inc/js/jquery-2.2.4.min.js"></script>
	<script src="inc/js/bootstrap.min.js"></script>
	<script src="inc/js/custom.js"></script>
</body>
</html>
