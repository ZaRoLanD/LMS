<?php 
    session_start();
    if (!isset($_SESSION["username"])) {
        ?>
            <script type="text/javascript">
                window.location="login.php";
            </script>
        <?php
    }
    $page = 'profile';
    include 'inc/header.php';
    $lib = lms_current_librarian();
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
							<span class="disabled">Profil</span>
						</div>
					</div>
				</div>
				<div class="profile-content">
					<div class="row">
						<div class="col-md-3">
							<div class="photo">                            <?php
                                    if ($lib) {
                                        ?><img src="<?php echo $lib["photo"]; ?> " height="" width="" alt="Photo de profil"></a> <?php
                                    }
                                ?>
							</div>
							<div class="uploadPhoto">
								<div class="gap-30"></div>
								<form action="" method="post" enctype="multipart/form-data">
									<input type="file" name="image" class="modal-mt" id="image">
									<div class="gap-30"></div>
									<input type="submit" class="modal-mt btn btn-info" value="Téléverser l'image" name="submit">
								</form>
							</div>
                            <?php 
                                if (isset($_POST["submit"])) {
                                    // Upload validated: extension whitelist + real MIME type.
                                    $imagepath = lms_upload_file('image', 'upload', lms_allowed_image_types());
                                    if ($imagepath !== null) {
                                        q("update users set photo = ? where id = ?", array($imagepath, $lib['id']));

                                        ?>
                                            <script type="text/javascript">
                                                window.location="profile.php";
                                            </script>
                                        <?php
                                    } else {
                                        ?>
                                            <div class="alert alert-warning">
                                                <strong style="color:#333">Téléversement refusé !</strong>
                                                <span style="color: red;font-weight: bold; ">Seules les images JPG, JPEG, PNG, GIF ou WEBP sont autorisées.</span>
                                            </div>
                                        <?php
                                    }
                                }
                            ?>
						</div>
						<div class="col-md-7 ml-30">
							<div class="details">
								<?php
                                   if ($lib) {
                                       $name      = $lib['name'];
                                       $username  = $lib['username'];
                                       $email     = $lib['email'];
                                       $phone     = $lib['phone'];
                                       $address   = $lib['address'];
                                   }
                                   ?>
                                <form method="post">
                                    <div class="form-group">
                                        <label for="name" class="text-right">Nom :</label>
                                        <input type="text" class="form-control custom"  name="name" value="<?php echo $name; ?>" />
                                    </div>
                                    <div class="form-group">
                                         <label for="username">Nom d'utilisateur :</label>
                                        <input type="text" class="form-control custom" placeholder="Nom d'utilisateur" name="username" value="<?php echo $username; ?>" disabled />
                                    </div>
                                    <div class="form-group">
                                         <label for="email">E-mail :</label>
                                        <input type="text" class="form-control custom"  name="email" value="<?php echo $email; ?>" disabled />
                                    </div>
                                    <div class="form-group">
                                         <label for="phone">Téléphone :</label>
                                        <input type="text" class="form-control custom"  name="phone" value="<?php echo $phone; ?>" />
                                    </div> 
                                    <div class="form-group">
                                        <label for="address">Adresse :</label>
                                         <input type="text" class="form-control custom"  name="address" value="<?php echo $address; ?>" />
                                    </div>
                                    <div class="text-right mt-20">
                                        <input type="submit" value="Enregistrer" class="btn btn-info" name="update">
                                    </div>
                                <?php

                                ?>
                                </form>
			                </div> 
                            <?php
                               if (isset($_POST["update"])){
                                   q("update users set name = ?, phone = ?, address = ? where id = ?",
                                       array($_POST['name'], $_POST['phone'], $_POST['address'], $lib['id']));
                                    ?>
                                        <script type="text/javascript">
                                            window.location="profile.php";
                                        </script>
                                    <?php
                              }
                            ?>
		                </div>    
					</div>
				</div>
			</div>					
		</div>
	</div>
	<?php 
		include 'inc/footer.php';
	 ?>