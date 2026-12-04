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
							<span class="disabled">Message à un étudiant</span>
						</div>
					</div>
				</div>
				<div class="sendMessage">
					<form action="" method="post" name="form1" class="col-lg-6" enctype="multipart/form-data">
                        <table class="table table-bordered table-striped">
						<?php
							date_default_timezone_set("Asia/Dhaka");
							if (isset($_POST["submit"])) {
								$title  = isset($_POST["title"]) ? $_POST["title"] : '';
								$msg    = isset($_POST["msg"])   ? $_POST["msg"]   : '';
								if ($title == "" | $msg =="" ) {
									echo "<span style='color: red;'><b>Erreur !</b> Aucun champ ne doit rester vide</span>";
								}else{
									$recipient = q_one(
										"select id from users where username = ? and role = 'student'",
										array($_POST['rusername'])
									);
									$lib = lms_current_librarian();
									q(
										"insert into messages (sender_id, receiver_id, title, body, is_read, sent_at) values (?, ?, ?, ?, 0, now())",
										array($lib ? $lib['id'] : null, $recipient ? (int) $recipient['id'] : null, $title, $msg)
									);
									echo "<span style='color: green; margin-bottom: 10px;'><b>Succès !</b> Message envoyé avec succès</span>";
								}	
							}
						?>
                            <tr>
                                <td>
                                  <select name="rusername" class="form-control">
	                                     <?php 
                                             $res = q_all(
                                                 "select u.username, sp.regno
                                                  from student_profiles sp
                                                  join users u on u.id = sp.user_id
                                                  where u.role = 'student'
                                                  order by u.username"
                                             );

                                                // Préselection depuis la page Membres (?username=).
                                                $preselect = isset($_GET["username"]) ? (string) $_GET["username"] : '';
                                                foreach ($res as $row) {
                                                    ?><option value="<?php echo e($row["username"])?>" <?php echo $row["username"] === $preselect ? 'selected' : ''; ?>>
                                                    <?php  echo e($row["username"]. " (".$row["regno"].")"); ?>
                                                    </option><?php
                                                } 
                                           ?>
                                  </select>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="text" class="form-control" placeholder="Titre du message" name="title">
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <textarea name="msg" class="form-control" placeholder="Votre message…"></textarea>
                                </td>
                            </tr>
                        </table>
                        <input type="submit" name="submit" value="Envoyer le message" class="btn btn-info">
                    </form>
				</div>
			</div>					
		</div>
	</div>
 
	<?php 
		include 'inc/footer.php';
	 ?>
