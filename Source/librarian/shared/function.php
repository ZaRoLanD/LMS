<?php
/**
 * Shared registration handler for the user portal (student | teacher).
 * Usage: registration.php includes config.php + connection.php, resolves
 * $role, then includes this file. Sets $error_* / $e_msg variables consumed
 * by registration.php.
 *
 * Accounts are created directly in the unified `users` table; role-specific
 * fields go into student_profiles / teacher_profiles.
 */

// $role is normally defined by registration.php before this file is included.
if (!isset($role)) {
    $role = isset($_GET['role']) ? $_GET['role'] : 'student';
}
$role = lms_role($role);

if (isset($_POST["submit"])) {
    $name     = isset($_POST["name"])     ? $_POST["name"]     : '';
    $username = isset($_POST["username"]) ? $_POST["username"] : '';
    $password = isset($_POST["password"]) ? $_POST["password"] : '';
    $email    = isset($_POST["email"])    ? $_POST["email"]    : '';
    $phone    = isset($_POST["phone"])    ? $_POST["phone"]    : '';
    $address  = isset($_POST["address"])  ? $_POST["address"]  : '';
    $lecturer = isset($_POST["lecturer"]) ? $_POST["lecturer"] : '';
    $idno     = isset($_POST["idno"])     ? $_POST["idno"]     : '';
    $sem      = isset($_POST["sem"])      ? $_POST["sem"]      : '';
    $dept     = isset($_POST["dept"])     ? $_POST["dept"]     : '';
    $session  = isset($_POST["session"])  ? $_POST["session"]  : '';
    $regno    = isset($_POST["regno"])    ? $_POST["regno"]    : '';

    $empty_fields = array($name, $username, $password, $email, $phone, $address);
    if ($role === 'student') {
        array_push($empty_fields, $sem, $dept, $session, $regno);
    } else {
        array_push($empty_fields, $lecturer, $idno);
    }
    foreach ($empty_fields as $field) {
        if ($field == "") {
            $error_m = "<b>Erreur !</b> <span>Aucun champ ne doit rester vide</span>";
            break;
        }
    }

    // Uniqueness across every role: username and email are unique in `users`.
    $exists_u = q_exists("select id from users where username = ?", array($username));
    $exists_e = q_exists("select id from users where email = ?",    array($email));
    $exists_p = q_exists("select id from users where phone = ?",    array($phone));
    // Role identifiers are unique per profile table (or taken from users).
    if ($role === 'student') {
        $exists_r = q_exists("select 1 from student_profiles where regno = ?", array($regno));
    } else {
        $exists_r = q_exists("select 1 from teacher_profiles where idno = ?",  array($idno));
    }

    if (!isset($error_m) && ($exists_u || $exists_e || $exists_p || $exists_r)) {
        if ($exists_u) {
            $error_uname = "Ce nom d'utilisateur existe déjà";
        } elseif ($exists_e) {
            $error_email = "Cet e-mail existe déjà";
        } elseif ($exists_p) {
            $error_phone = "Ce numéro de téléphone est déjà enregistré";
        } else {
            $error_reg = $role === 'student' ? "Ce matricule est déjà enregistré" : "Ce matricule est déjà enregistré";
        }
    } elseif (strlen($username) < 6) {
        $error_ua = "<b>Nom d'utilisateur trop court !</b> <span>Il doit contenir entre 6 et 16 caractères</span>";
    } elseif (strlen($username) > 16) {
        $error_ua = "<b>Nom d'utilisateur trop long !</b> <span>Il doit contenir entre 6 et 16 caractères</span>";
    } elseif (strlen($password) < 6) {
        $error_pw = "<b>Mot de passe trop court !</b> <span>Il doit contenir entre 6 et 16 caractères</span>";
    } elseif (strlen($password) > 16) {
        $error_pw = "<b>Mot de passe trop long !</b> <span>Il doit contenir entre 6 et 16 caractères</span>";
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) == false) {
        $e_msg = "<strong>Erreur ! </strong> <span>Adresse e-mail invalide</span>";
    } else {
        $vkey    = md5(time() . $username);
        $photo   = "upload/avatar.jpg";
        $created = false;

        // users + profile must be written together.
        db()->beginTransaction();
        try {
            q(
                "insert into users (username, password, role, name, email, phone, address, photo, status, email_verified, verification_key, created_at)
                 values (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, ?, now())",
                array($username, lms_hash_password($password), $role, $name, $email, $phone, $address, $photo, $vkey)
            );
            $user_id = (int) db()->lastInsertId();

            if ($role === 'student') {
                q(
                    "insert into student_profiles (user_id, regno, semester, department, session_year) values (?, ?, ?, ?, ?)",
                    array($user_id, $regno, $sem, $dept, $session)
                );
            } else {
                q(
                    "insert into teacher_profiles (user_id, idno, lecturer) values (?, ?, ?)",
                    array($user_id, $idno, $lecturer)
                );
            }

            db()->commit();
            $created = true;
        } catch (PDOException $ex) {
            db()->rollBack();
            $error_m = "<b>Erreur !</b> <span>L'inscription a échoué, veuillez réessayer</span>";
        }

        if ($created) {
            $verify_url = 'http://localhost/lms/Source/librarian/shared/verify.php?role=' . $role . '&vkey=' . $vkey;
            $to         = $email;
            $subject    = "Vérification de votre e-mail";
            $message    = "<a href='$verify_url'>Vérifier mon e-mail</a>";
            $headers    = "From: parttimemail18@gmail.com \r\n";
            $headers   .= "MIME-Version: 1.0" . "\r\n";
            $headers   .= "Content-type: text/html; charset=UTF-8" . "\r\n";
            mail($to, $subject, $message, $headers);

            header('location: thankyou.php?role=' . urlencode($role));
            exit;
        }
    }
}
