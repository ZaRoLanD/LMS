<?php
	if (isset($_POST["submit"])) {
		$name = isset($_POST["name"]) ? $_POST["name"] : '';
		$username = isset($_POST["username"]) ? $_POST["username"] : '';
		$password = isset($_POST["password"]) ? $_POST["password"] : '';
		$email = isset($_POST["email"]) ? $_POST["email"] : '';
		$phone = isset($_POST["phone"]) ? $_POST["phone"] : '';
		$sem = isset($_POST["sem"]) ? $_POST["sem"] : '';
		$dept = isset($_POST["dept"]) ? $_POST["dept"] : '';
		$session = isset($_POST["session"]) ? $_POST["session"] : '';
		$regno = isset($_POST["regno"]) ? $_POST["regno"] : '';
		$address = isset($_POST["address"]) ? $_POST["address"] : '';
		if ($name == "" | $username =="" | $password =="" | $email == "" | $phone == "" | $sem == "" | $dept == "" | $session == "" | $regno == "" | $address == "") {
			$error_m= "Erreur ! <span>Aucun champ ne doit rester vide</span>";
		}
		$photo = "upload/avatar.jpg";
		$utype = "student";

		$exists_u = q_exists("select id from users where username = ?", array($username));
		$exists_e = q_exists("select id from users where email = ?",    array($email));
		$exists_p = q_exists("select id from users where phone = ?",    array($phone));
		$exists_r = q_exists("select 1 from student_profiles where regno = ?", array($regno));

		if($exists_u){
			$error_uname = "Ce nom d'utilisateur existe déjà";
        }elseif($exists_e){
            $error_email = "Cet e-mail existe déjà";
        }elseif($exists_p){
            $error_phone = "Ce numéro de téléphone est déjà enregistré";
        }elseif($exists_r){
            $error_reg = "Ce matricule est déjà enregistré";
        }elseif(strlen($username) < 6){
            $error_ua ="Nom d'utilisateur trop court";
        }elseif (filter_var($email, FILTER_VALIDATE_EMAIL)== false) {
				$e_msg = "<div class='alert alert-danger'><strong>Erreur ! </strong>Adresse e-mail invalide</div>";
        }else{
            $vkey = md5(time().$username);

            q(
                "insert into users (username, password, role, name, email, phone, address, photo, status, email_verified, verification_key, created_at)
                 values (?, ?, 'student', ?, ?, ?, ?, ?, 'pending', 0, ?, now())",
                array($username, lms_hash_password($password), $name, $email, $phone, $address, $photo, $vkey)
            );
            $user_id = (int) db()->lastInsertId();
            q(
                "insert into student_profiles (user_id, regno, semester, department, session_year) values (?, ?, ?, ?, ?)",
                array($user_id, $regno, $sem, $dept, $session)
            );

            $to = "$email";
            $subject = "Vérification de votre e-mail";
            $message = "<a href='http://localhost/lms/Source/librarian/shared/verify.php?role=student&vkey=$vkey'>Vérifier mon e-mail</a>";
            $headers = "From: parttimemail18@gmail.com \r\n";
            $headers.= "MIME-Version: 1.0". "\r\n";
            $headers.= "Content-type: text/html; charset=UTF-8". "\r\n";
            mail($to, $subject, $message,$headers);
		}
	}
?>
