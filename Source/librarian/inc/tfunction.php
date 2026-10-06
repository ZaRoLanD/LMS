<?php
	if (isset($_POST["submit"])) {
		$name = isset($_POST["name"]) ? $_POST["name"] : '';
		$username = isset($_POST["username"]) ? $_POST["username"] : '';
		$password = isset($_POST["password"]) ? $_POST["password"] : '';
		$email = isset($_POST["email"]) ? $_POST["email"] : '';
		$phone = isset($_POST["phone"]) ? $_POST["phone"] : '';
		$lecturer = isset($_POST["lecturer"]) ? $_POST["lecturer"] : '';
		$idno = isset($_POST["idno"]) ? $_POST["idno"] : '';
		$address = isset($_POST["address"]) ? $_POST["address"] : '';
		if ($name == "" | $username =="" | $password =="" | $email == "" | $phone == "" | $lecturer == "" | $idno == "" | $address == "") {
			$error_m= "Error! <span>Feild mustn't be empty</span>";
		}
		$photo = "upload/avatar.jpg";
		$utype = "teacher";

		$exists_u  = q_exists("select id from users where username = ?", array($username));
		$exists_e  = q_exists("select id from users where email = ?",    array($email));
		$exists_p  = q_exists("select id from users where phone = ?",    array($phone));
		$exists_id = q_exists("select 1 from teacher_profiles where idno = ?", array($idno));

		if($exists_u){
			$error_uname = "Username already exist";
        }elseif($exists_e){
            $error_email = "Email already exist";
        }elseif($exists_p){
            $error_phone = "Phone already registered";
        }elseif($exists_id){
            $error_id = "This idno already registered";
        }elseif(strlen($username) < 6){
            $error_ua ="Username too short";
        }elseif (filter_var($email, FILTER_VALIDATE_EMAIL)== false) {
				$e_msg = "<div class='alert alert-danger'><strong>Error ! </strong>Email Address Not Valid</div>";
        }else{
            $vkey = md5(time().$username);

            q(
                "insert into users (username, password, role, name, email, phone, address, photo, status, email_verified, verification_key, created_at)
                 values (?, ?, 'teacher', ?, ?, ?, ?, ?, 'pending', 0, ?, now())",
                array($username, lms_hash_password($password), $name, $email, $phone, $address, $photo, $vkey)
            );
            $user_id = (int) db()->lastInsertId();
            q(
                "insert into teacher_profiles (user_id, idno, lecturer) values (?, ?, ?)",
                array($user_id, $idno, $lecturer)
            );

            $to = "$email";
            $subject = "Email Verification";
            $message = "<a href='http://localhost/lms/Source/librarian/shared/verify.php?role=teacher&vkey=$vkey'>Verify Email</a>";
            $headers = "From: parttimemail18@gmail.com \r\n";
            $headers.= "MIME-Version: 1.0". "\r\n";
            $headers.= "Content-type: text/html; charset=UTF-8". "\r\n";
            mail($to, $subject, $message,$headers);
		}
	}
?>
