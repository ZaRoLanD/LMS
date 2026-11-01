<?php
/**
 * PDO connection + query helpers for the whole application.
 * Replaces the mysqli connection files (inc/connection.php and its copies).
 *
 * Every query in the app now goes through prepared statements; user input
 * is always passed via placeholders, never interpolated into the SQL.
 *
 * Connection settings come from inc/config.php (see inc/config.local.php for
 * production credentials).
 */

require_once __DIR__ . '/config.php';

/** Return the shared PDO handle (lazily created). */
function db()
{
    static $pdo = null;

    if ($pdo === null) {
        $settings = lms_db_config();

        try {
            $pdo = new PDO($settings['dsn'], $settings['user'], $settings['pass'], array(
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ));
        } catch (PDOException $ex) {
            // Never leak credentials or the DSN to the browser.
            error_log('LMS database connection failed: ' . $ex->getMessage());
            die('Connexion à la base de données impossible. Vérifiez inc/config.local.php.');
        }
    }

    return $pdo;
}

/** Run a prepared statement and return it (execute with params or none). */
function q($sql, $params = array())
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** Fetch a single row (or null). */
function q_one($sql, $params = array())
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/** Fetch all rows. */
function q_all($sql, $params = array())
{
    return q($sql, $params)->fetchAll();
}

/** Fetch a single scalar value (or null). */
function q_val($sql, $params = array())
{
    return q($sql, $params)->fetchColumn();
}

/** Row count helper for SELECT results. */
function q_count($sql, $params = array())
{
    return q($sql, $params)->rowCount();
}

/** HTML-escape helper (also defined in shared/config.php, guard kept). */
if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/** True when a SELECT matches at least one row. */
function q_exists($sql, $params = array())
{
    return q_count($sql, $params) > 0;
}

/* -----------------------------------------------------------------
 * Password hashing (password_hash / password_verify)
 * ----------------------------------------------------------------- */

/** Hash a new password for storage (bcrypt via PASSWORD_DEFAULT). */
function lms_hash_password($plaintext)
{
    return password_hash((string) $plaintext, PASSWORD_DEFAULT);
}

/** True when the stored value looks like a modern PHP hash (bcrypt/argon2). */
function lms_password_is_hashed($stored)
{
    return (bool) preg_match('/^\$(2y|2a|2b|argon2)/', (string) $stored);
}

/**
 * Verify a plaintext password against the stored value.
 * Legacy accounts still hold plaintext passwords: they are compared with
 * hash_equals() and transparently upgraded on the next successful login
 * (see lms_upgrade_password()).
 */
function lms_verify_password($plaintext, $stored)
{
    $stored = (string) $stored;

    if (!lms_password_is_hashed($stored)) {
        return hash_equals($stored, (string) $plaintext);
    }

    return password_verify((string) $plaintext, $stored);
}

/**
 * Transparent migration: after a successful login against a legacy
 * plaintext password, replace it by its hash. $table and $id_column must
 * be internal identifiers, never user input.
 */
function lms_upgrade_password($table, $id_column, $id_value, $plaintext, $stored)
{
    if (lms_password_is_hashed($stored)) {
        return;
    }

    q(
        "update {$table} set password = ? where {$id_column} = ?",
        array(lms_hash_password($plaintext), $id_value)
    );
}

/* -----------------------------------------------------------------
 * Unified accounts (see schema-modernization.sql)
 * ----------------------------------------------------------------- */

/**
 * The logged-in librarian as a `users` row (role = librarian), or null.
 * Reads $_SESSION['username'] (username) or $_SESSION['librarian_id'].
 */
function lms_current_librarian()
{
    if (empty($_SESSION['username']) && empty($_SESSION['librarian_id'])) {
        return null;
    }

    if (!empty($_SESSION['librarian_id'])) {
        return q_one(
            "select * from users where id = ? and role = 'librarian'",
            array((int) $_SESSION['librarian_id'])
        );
    }

    return q_one(
        "select * from users where username = ? and role = 'librarian'",
        array((string) $_SESSION['username'])
    );
}

/** French label for a `users.role` enum value. */
function lms_role_label($role)
{
    $labels = array(
        'librarian' => 'Bibliothécaire',
        'student'   => 'Étudiant',
        'teacher'   => 'Enseignant',
    );

    return isset($labels[$role]) ? $labels[$role] : (string) $role;
}

/** French label for a `users.status` enum value. */
function lms_status_label($status)
{
    $labels = array(
        'pending'  => 'En attente',
        'active'   => 'Actif',
        'rejected' => 'Rejeté',
    );

    return isset($labels[$status]) ? $labels[$status] : (string) $status;
}

/** Format a Y-m-d date as d/m/Y (French display); pass through other values. */
function lms_date_fr($value)
{
    $value = trim((string) $value);
    if ($value === '' || $value === '0000-00-00') {
        return $value === '0000-00-00' ? '' : $value;
    }

    $ts = strtotime($value);

    return $ts === false ? $value : date('d/m/Y', $ts);
}

/* -----------------------------------------------------------------
 * Secure file uploads (extension whitelist + real MIME type)
 * ----------------------------------------------------------------- */

/** Allowed profile/book image extensions => real MIME types. */
function lms_allowed_image_types()
{
    return array(
        'jpg'  => array('image/jpeg'),
        'jpeg' => array('image/jpeg'),
        'png'  => array('image/png'),
        'gif'  => array('image/gif'),
        'webp' => array('image/webp'),
    );
}

/** Allowed book-file extensions => real MIME types. */
function lms_allowed_book_types()
{
    return array(
        'pdf'  => array('application/pdf'),
        'epub' => array('application/epub+zip'),
    );
}

/**
 * Validate an uploaded file (extension whitelist + MIME type inspected
 * with finfo, never the client-provided Content-Type) and move it to
 * $dest_dir. Returns the stored relative path, or null when the upload
 * is missing, invalid or fails to move.
 */
function lms_upload_file($field, $dest_dir, array $allowed)
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field])) {
        return null;
    }
    if (!isset($_FILES[$field]['error']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $tmp = $_FILES[$field]['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        return null;
    }

    $ext = strtolower(pathinfo((string) $_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) {
        return null;
    }

    if (!function_exists('finfo_open')) {
        return null; // no MIME inspection available: refuse the upload
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $tmp);
    finfo_close($finfo);
    if (!in_array($mime, $allowed[$ext], true)) {
        return null;
    }

    if (!is_dir($dest_dir)) {
        @mkdir($dest_dir, 0777, true);
    }

    // Random suffix: unpredictable names and no timestamp collisions.
    $newname = round(microtime(true)) . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest    = rtrim($dest_dir, '/') . '/' . $newname;

    return move_uploaded_file($tmp, $dest) ? $dest : null;
}
