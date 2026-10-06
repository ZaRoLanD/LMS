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
            $error_m = "<b>Error !</b> <span>Feild mustn't be empty</span>";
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
            $error_uname = "Username already exist";
        } elseif ($exists_e) {
            $error_email = "Email already exist";
        } elseif ($exists_p) {
            $error_phone = "Phone already registered";
        } else {
            $error_reg = $role === 'student' ? "This regno already registered" : "This idno already registered";
        }
    } elseif (strlen($username) < 6) {
        $error_ua = "<b>Username too short !</b> <span>Your username must be 6-16 character </span>";
    } elseif (strlen($username) > 16) {
        $error_ua = "<b>Username too big !</b> <span>Your username must be 6-16 character</span>";
    } elseif (strlen($password) < 6) {
        $error_pw = "<b>Password too short !</b> <span>Your password must be 6-16 character</span>";
    } elseif (strlen($password) > 16) {
        $error_pw = "<b>Password too big !</b> <span>Your password must be 6-16 character</span>";
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) == false) {
        $e_msg = "<strong>Error ! </strong> <span>Email Address Not Valid</span>";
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
            $error_m = "<b>Error !</b> <span>Registration failed, please try again</span>";
        }

        if ($created) {
            $verify_url = 'http://localhost/lms/Source/librarian/shared/verify.php?role=' . $role . '&vkey=' . $vkey;
            $to         = $email;
            $subject    = "Email Verification";
            $message    = "<a href='$verify_url'>Verify Email</a>";
            $headers    = "From: parttimemail18@gmail.com \r\n";
            $headers   .= "MIME-Version: 1.0" . "\r\n";
            $headers   .= "Content-type: text/html; charset=UTF-8" . "\r\n";
            mail($to, $subject, $message, $headers);

            header('location: thankyou.php?role=' . urlencode($role));
            exit;
        }
    }
}
