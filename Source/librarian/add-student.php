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
    $page = 'members';
    include 'inc/header.php';
    include 'inc/connection.php';
include 'inc/function.php';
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
                            <a href="add-teacher.php"><i class="fas fa-user"></i>Ajouter un enseignant</a>
							<span class="disabled">Ajouter un étudiant</span>
						</div>
					</div>
				</div>
				<div class="addUser">
					<div class="gap-40"></div>
					<div class="reg-body user-content">
                        <?php if(isset($s_msg)):?>
                            <span class="success"> <?php echo $s_msg; ?></span>
                        <?php endif ?>
                        <?php if(isset($error_m)):?>
                            <span class="error"> <?php echo $error_m; ?></span>
                        <?php endif ?>
                        <h4 style="text-align: center; margin-bottom: 25px;">Inscription — Étudiant</h4>
                        <form action="" class="form-inline" method="post">
                            <div class="form-group">
                                <label for="name" class="text-right">Nom <span>*</span></label>
                                <input type="text" class="form-control custom" placeholder="Votre nom" name="name"/>
                            </div>
                            <div class="form-group">
                                <label for="username">Nom d'utilisateur <span>*</span></label>
                                <input type="text" class="form-control custom" placeholder="Nom d'utilisateur" name="username" />
                            </div>
                            <?php if(isset($error_ua)):?>
                                <span class="error"> <?php echo $error_ua; ?></span>
                            <?php endif ?>
                            <?php if(isset($error_uname)):?>
                                <span class="error"> <?php echo $error_uname; ?></span>
                            <?php endif ?>
                            <div class="form-group">
                                <label for="password">Mot de passe <span>*</span></label>
                                <input type="password" class="form-control custom" placeholder="Mot de passe" name="password"/>
                            </div>
                            <div class="form-group">
                                <label for="email">E-mail <span>*</span></label>
                                <input type="text" class="form-control custom" placeholder="E-mail" name="email"/>
                            </div>
                            <?php if(isset($e_msg)):?>
                                <span class="error"><?php echo $e_msg; ?> </span>
                            <?php endif ?>
                            <?php if(isset($error_email)):?>
                                <span class="error"><?php echo $error_email; ?> </span>
                            <?php endif ?>
                            <div class="form-group">
                                <label for="phone">Téléphone <span>*</span></label>
                                <input type="text" class="form-control custom" placeholder="Téléphone" name="phone"/>
                            </div>
                            <?php if(isset($error_phone)):?>
                                <span class="error"><?php echo $error_phone; ?></span>
                            <?php endif ?>
                            <div class="form-group">
                                <label for="sem">Choisir le semestre <span>*</span></label>
                                <select class="form-control custom" name="sem">
                                    <option>1er</option>
                                    <option>2e</option>
                                    <option>3e</option>
                                    <option>4e</option>
                                    <option>5e</option>
                                    <option>6e</option>
                                    <option>7e</option>
                                    <option>8e</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="dept">Département <span>*</span></label>
                                <select class="form-control custom" name="dept">
                                    <option>CSE</option>
                                    <option>EEE</option>
                                    <option>ECE</option>
                                    <option>BBA</option>
                                    <option>Autres</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="session">Session <span>*</span></label>
                                <input type="text" class="form-control custom" placeholder="14/15" name="session"/>
                            </div>
                            <div class="form-group">
                                <label for="regno">Matricule <span>*</span></label>
                                <input type="text" class="form-control custom" placeholder="Matricule" name="regno"/>
                            </div>
                            <?php if(isset($error_reg)):?>
                                <span class="error"><?php echo $error_reg; ?></span>
                            <?php endif ?>
                            <div class="form-group">
                                <label for="address">Adresse <span>*</span></label>
                                <textarea name="address" id="address"  class="form-control custom" placeholder="Votre adresse"></textarea>
                            </div>
                            <div class="submit">
                                <input type="submit" value="Ajouter l'étudiant" name="submit" class="btn change text-center">
                            </div>
                        </form>

					</div>
				</div>
				
			</div>					
		</div>
	</div>

    <div class="gap-40"></div>
	<?php 
		include 'inc/footer.php';
	 ?>