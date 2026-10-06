<?php
/**
 * Session guard for the shared user portal.
 *
 * Pages call lms_require_login() right after session_start(); unlike the
 * old pages the guard uses a real HTTP redirect instead of a client-side
 * JavaScript redirect, so it cannot be bypassed by disabling JavaScript.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/inc/connection.php';

if (!function_exists('lms_require_login')) {

    /** Ensure a user of the given (or any) role is logged in; returns the role. */
    function lms_require_login($role = null)
    {
        $role = lms_role($role);
        $cfg  = lms_role_config($role);

        if (empty($_SESSION[$cfg['session_key']])) {
            header('Location: index.php?role=' . urlencode($role));
            exit;
        }

        return $role;
    }

    /** Log a user in: sets the role session key (legacy) + unified keys. */
    function lms_login_session($role, $username)
    {
        $cfg = lms_role_config($role);

        $_SESSION[$cfg['session_key']] = $username; // legacy key used by old pages
        $_SESSION['lms_user']          = $username;
        $_SESSION['lms_role']          = lms_role($role);
    }

    /** Log the current user out (all roles). */
    function lms_logout()
    {
        foreach (lms_user_roles() as $cfg) {
            unset($_SESSION[$cfg['session_key']]);
        }
        unset($_SESSION['lms_user'], $_SESSION['lms_role']);
    }
}
