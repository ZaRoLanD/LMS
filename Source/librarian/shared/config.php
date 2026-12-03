<?php
/**
 * Shared user portal — role configuration.
 *
 * The student and teacher portals used to be two near-identical copies of
 * every page. This module merges them into a single role-aware codebase:
 * each page resolves its role (from the compatibility shim, the query
 * string, or the active session) and reads the matching column values from
 * the unified `users` table (+ role profile tables) via the helpers below.
 *
 * Schema: see schema-modernization.sql (users, student_profiles,
 * teacher_profiles, book_loans, ...).
 */

if (!function_exists('lms_user_roles')) {

    function lms_user_roles()
    {
        return array(
            // Since the unified-schema cutover every account lives in the
            // single `users` table (role column) and every loan in `book_loans`.
            'student' => array(
                'label'        => 'Étudiant',
                'panel'        => 'Espace utilisateur',
                'session_key'  => 'student',      // legacy session key, kept for compatibility
                'role_value'   => 'student',
                'profile_join' => 'student_profiles',
                'id_field'     => 'regno',        // student_profiles.regno
                'id_label'     => 'Matricule',
            ),
            'teacher' => array(
                'label'        => 'Enseignant',
                'panel'        => 'Espace utilisateur',
                'session_key'  => 'teacher',      // legacy session key, kept for compatibility
                'role_value'   => 'teacher',
                'profile_join' => 'teacher_profiles',
                'id_field'     => 'idno',         // teacher_profiles.idno
                'id_label'     => 'Matricule',
            ),
        );
    }

    /**
     * Resolve the active role.
     *
     * Priority: explicit argument > query string > active session > student.
     */
    function lms_role($role = null)
    {
        static $roles = null;
        if ($roles === null) {
            $roles = lms_user_roles();
        }

        if ($role === null) {
            foreach ($roles as $r => $cfg) {
                if (!empty($_SESSION[$cfg['session_key']])) {
                    return $r;
                }
            }
            $role = isset($_GET['role']) ? $_GET['role'] : 'student';
        }

        $role = strtolower(trim((string) $role));
        return isset($roles[$role]) ? $role : 'student';
    }

    /** Configuration array for the given (or active) role. */
    function lms_role_config($role = null)
    {
        $roles = lms_user_roles();
        $role  = lms_role($role);
        return $roles[$role];
    }

    /**
     * Roles allowed to reset their password by e-mail.
     *
     * Librarians sign in on their own portal (../index.php) and cannot create
     * an account on this shared portal, so they are deliberately absent from
     * lms_user_roles(); the reset flow must still find them in `users`, hence
     * this list, used only by lost-password.php and reset-password.php.
     */
    function lms_reset_roles()
    {
        return array(
            'student'   => array('label' => 'Étudiant',       'role_value' => 'student'),
            'teacher'   => array('label' => 'Enseignant',     'role_value' => 'teacher'),
            'librarian' => array('label' => 'Bibliothécaire', 'role_value' => 'librarian'),
        );
    }

    /** Resolve the role of the reset flow (unknown values fall back to student). */
    function lms_reset_role($role = null)
    {
        $roles = lms_reset_roles();
        $role  = strtolower(trim((string) $role));

        return isset($roles[$role]) ? $role : 'student';
    }
}

/** HTML-escape helper used by every shared page. */
if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/* -----------------------------------------------------------------
 * Unified-schema helpers (users / student_profiles / teacher_profiles)
 * ----------------------------------------------------------------- */

if (!function_exists('lms_user_by_username')) {
    /**
     * Fetch a users row (+ role profile columns when the profile exists).
     * Student profile brings regno/semester/department/session_year,
     * teacher profile brings idno/lecturer.
     */
    function lms_user_by_username($username)
    {
        $row = q_one(
            "select u.*,
                    sp.regno        as regno,
                    sp.semester     as semester,
                    sp.department   as department,
                    sp.session_year as session_year,
                    tp.idno         as idno,
                    tp.lecturer     as lecturer
             from users u
             left join student_profiles sp on sp.user_id = u.id
             left join teacher_profiles tp on tp.user_id = u.id
             where u.username = ?",
            array($username)
        );

        // Normalise: profile columns come back as '' when the row is absent.
        if ($row) {
            foreach (array('regno', 'semester', 'department', 'session_year', 'idno', 'lecturer') as $k) {
                $row[$k] = isset($row[$k]) ? (string) $row[$k] : '';
            }
        }

        return $row;
    }
}

if (!function_exists('lms_issued_books')) {
    /** All loans of one user, newest first (unified book_loans table). */
    function lms_issued_books($user_id)
    {
        return q_all(
            "select l.* from book_loans l
             where l.user_id = ?
             order by l.id desc",
            array((int) $user_id)
        );
    }
}

if (!function_exists('lms_mark_loans_returned')) {
    /**
     * Mark every open loan of $user_id for $book_id as returned today.
     * Returns the number of updated rows. Late returns are NOT fined here:
     * the librarian fine flow handles that, like before.
     */
    function lms_mark_loans_returned($user_id, $book_id)
    {
        return q(
            "update book_loans
             set returned_at = ?
             where user_id = ? and book_id = ? and returned_at is null",
            array(date('Y-m-d'), (int) $user_id, (int) $book_id)
        )->rowCount();
    }
}
