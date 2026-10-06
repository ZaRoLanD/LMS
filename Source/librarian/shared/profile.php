<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$role = lms_require_login(null);
$rcfg = lms_role_config($role);
$user = lms_user_by_username($_SESSION[$rcfg['session_key']]);
$me   = $user['username'];

$page = 'profile';
include __DIR__ . '/inc/header.php';

// Photo upload: extension whitelist + real MIME type validation.
if (isset($_POST["submit"])) {
    $imagepath = lms_upload_file('image', 'upload', lms_allowed_image_types());
    if ($imagepath !== null) {
        q("update users set photo = ? where id = ?", array($imagepath, $user['id']));
        header("Location: profile.php?role=" . urlencode($role));
        exit;
    }
    $upload_error = 'Only JPG, JPEG, PNG, GIF or WEBP images are allowed.';
}

$row5 = $user;

$id_label = $rcfg['id_label'];
if ($role === 'student') {
    $idno     = $row5['regno'];
    $sem      = $row5['semester'];
    $session  = $row5['session_year'];
    $dept     = $row5['department'];
} else {
    $idno     = $row5['idno'];
    $lecturer = $row5['lecturer'];
}

$username = $row5['username'];
$name     = $row5['name'];
$email    = $row5['email'];
$phone    = $row5['phone'];
$address  = $row5['address'];
$utype    = $row5['role'];
$photo    = $row5['photo'];

if (isset($_POST["update"])) {
    q(
        "update users set name = ?, phone = ?, address = ? where id = ?",
        array($_POST['name'], $_POST['phone'], $_POST['address'], $user['id'])
    );
    header("Location: profile.php?role=" . urlencode($role));
    exit;
}
?>
	<!--dashboard area-->
	<div class="dashboard-content">
		<div class="dashboard-header">
			<div class="container">
				<div class="row">
					<div class="col-md-6">
						<div class="left">
							<p><span>dashboard</span><?php echo e($rcfg['panel']); ?></p>
						</div>
					</div>
					<div class="col-md-6">
						<div class="right text-right">
							<a href="dashboard.php?role=<?php echo urlencode($role); ?>"><i class="fas fa-home"></i>home</a>
							<span class="disabled">profile</span>
						</div>
					</div>
				</div>
			</div>
			<div class="profile-content">
				<div class="row">
					<div class="col-md-3">
						<div class="photo">
							<img src="<?php echo e($photo); ?>" alt="profile">
						</div>
						<div class="uploadPhoto">
							<div class="gap-30"></div>
							<form action="" method="post" enctype="multipart/form-data">
								<input type="file" name="image" class="modal-mt" id="image">
								<div class="gap-30"></div>
								<input type="submit" class="modal-mt btn btn-info" value="Upload Image" name="submit">
							</form>
							<?php if (!empty($upload_error)) { ?>
								<div class="alert alert-warning mt-10"><?php echo e($upload_error); ?></div>
							<?php } ?>
						</div>
					</div>
					<div class="col-md-9">
						<div class="details">
							<form method="post">
                                <div class="form-group details-control">
                                    <label for="idno" class="text-right"><?php echo e($id_label); ?>:</label>
                                    <input type="text" class="form-control custom" value="<?php echo e($idno); ?>" disabled />
                                </div>
                                <div class="form-group details-control">
                                     <label for="username">Username:</label>
                                    <input type="text" class="form-control custom" value="<?php echo e($username); ?>" disabled />
                                </div>
                                <div class="form-group details-control">
                                    <label for="name" class="text-right">Name:</label>
                                    <input type="text" class="form-control custom" name="name" value="<?php echo e($name); ?>" />
                                </div>
<?php if ($role === 'student') { ?>
                                <div class="form-group details-control">
                                    <label for="sem" class="text-right">Semester:</label>
                                    <input type="text" class="form-control custom" value="<?php echo e($sem); ?>" />
                                </div>
                                <div class="form-group details-control">
                                    <label for="session" class="text-right">Session:</label>
                                    <input type="text" class="form-control custom" value="<?php echo e($session); ?>" />
                                </div>
                                <div class="form-group details-control">
                                    <label for="dept" class="text-right">Departemt:</label>
                                    <input type="text" class="form-control custom" value="<?php echo e($dept); ?>" />
                                </div>
<?php } else { ?>
                                <div class="form-group details-control">
                                    <label for="lecturer" class="text-right">Lecturer:</label>
                                    <input type="text" class="form-control custom" value="<?php echo e($lecturer); ?>" />
                                </div>
<?php } ?>
                                <div class="form-group details-control">
                                     <label for="email">Email:</label>
                                    <input type="text" class="form-control custom" value="<?php echo e($email); ?>" disabled/>
                                </div>
                                <div class="form-group details-control">
                                     <label for="phone">Phone No:</label>
                                    <input type="text" class="form-control custom" name="phone" value="<?php echo e($phone); ?>" />
                                </div>
                                <div class="form-group details-control">
                                    <label for="address">Address:</label>
                                     <input type="text" class="form-control custom" name="address" value="<?php echo e($address); ?>" />
                                </div>
                                <div class="form-group details-control">
                                    <label for="utype">User Type:</label>
                                     <input type="text" class="form-control custom" value="<?php echo e($utype); ?>" disabled="" />
                                </div>
                                <div class="text-right mt-20">
                                    <input type="submit" value="Save" class="btn btn-info" name="update">
                                </div>
							</form>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
		include __DIR__ . '/inc/footer.php';
	 ?>
