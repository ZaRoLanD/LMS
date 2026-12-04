<?php
/**
 * CRUD test for the librarian + shared portals.
 *
 * Exercises the pages added for the unified schema:
 *   librarian/update-details.php  (modifier un livre)
 *   librarian/edit-user.php      (modifier un étudiant / enseignant)
 *   librarian/delete-user.php    (supprimer un membre)
 *   librarian/edit-fine.php      (modifier une amende)
 *   librarian/delete-request.php (supprimer une demande)
 *   shared/delete-message.php    (supprimer un message reçu)
 *
 * Prerequisites (same as tests/smoke-test.php):
 *   - MySQL/MariaDB running, `project` database migrated with
 *     project.sql + schema-modernization.sql
 *   - a dev server:  php -S 127.0.0.1:8090 -t Source/librarian
 *
 * Run:  php Source/librarian/tests/crud-test.php [base-url]
 *
 * Every change is rolled back when the script ends (success or failure),
 * including a temporary member, a temporary loan, a temporary book
 * request and temporary messages.
 */

$base    = isset($argv[1]) ? rtrim($argv[1], '/') : 'http://127.0.0.1:8090';
$cookies = array();
$fails   = 0;

require_once __DIR__ . '/../inc/db.php';

/* ------------------------------------------------------------------ */

function pg($url, $post = null)
{
    global $cookies;
    $opts = array('http' => array(
        'method'          => $post === null ? 'GET' : 'POST',
        'ignore_errors'   => true,
        'timeout'         => 15,
        'follow_location' => 0,
        'max_redirects'   => 0,
    ));
    if (!empty($cookies)) {
        $pairs = array();
        foreach ($cookies as $name => $value) {
            $pairs[] = $name . '=' . $value;
        }
        $opts['http']['header'] = "Cookie: " . implode('; ', $pairs) . "\r\n";
    }
    if ($post !== null) {
        $opts['http']['header']  = (isset($opts['http']['header']) ? $opts['http']['header'] : '')
            . "Content-type: application/x-www-form-urlencoded\r\n";
        $opts['http']['content'] = http_build_query($post);
    }
    $body = @file_get_contents($url, false, stream_context_create($opts));
    $code = 0;
    if (isset($http_response_header)) {
        foreach ($http_response_header as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) {
                $code = (int) $m[1];
            }
            if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) {
                $cookies[$m[1]] = $m[2];   // replace, never duplicate a cookie
            }
        }
    }
    return array($code, (string) $body);
}

function check($name, $cond, $extra = '')
{
    global $fails;
    echo ($cond ? 'PASS' : 'FAIL') . "  $name" . ($cond ? '' : "  [$extra]") . "\n";
    if (!$cond) {
        $fails++;
    }
}

/* ------------------------------------------------------------------
 * Pre-test snapshot (restored by cleanup)
 * ------------------------------------------------------------------ */

$book_before    = q_one("select * from books where id = 1");
$user_before    = q_one("select * from users where id = 5");
$sp_before      = q_one("select * from student_profiles where user_id = 5");
$fine_before    = q_one("select * from fine_records where id = 1");
$avail2_before  = (int) q_val("select available from books where id = 2");
$counts_before  = array(
    'users'    => (int) q_val("select count(*) from users"),
    'books'    => (int) q_val("select count(*) from books"),
    'loans'    => (int) q_val("select count(*) from book_loans"),
    'fines'    => (int) q_val("select count(*) from fine_records"),
    'requests' => (int) q_val("select count(*) from book_requests"),
    'messages' => (int) q_val("select count(*) from messages"),
);

$temp_user      = 0;
$temp_request   = 0;
$temp_msg_own   = 0;
$temp_msg_other = 0;

function cleanup(
    $book_before,
    $user_before,
    $sp_before,
    $fine_before,
    $avail2_before,
    &$temp_user,
    &$temp_request,
    &$temp_msg_own,
    &$temp_msg_other
) {
    try {
        if ($user_before) {
            q(
                "update users set name = ?, email = ?, phone = ?, address = ?, status = ?, password = ?
                 where id = ?",
                array(
                    $user_before['name'], $user_before['email'], $user_before['phone'],
                    $user_before['address'], $user_before['status'], $user_before['password'],
                    $user_before['id'],
                )
            );
        }
        if ($sp_before) {
            q(
                "update student_profiles set regno = ?, semester = ?, department = ?, session_year = ?
                 where user_id = ?",
                array(
                    $sp_before['regno'], $sp_before['semester'],
                    $sp_before['department'], $sp_before['session_year'],
                    $sp_before['user_id'],
                )
            );
        }
        if ($book_before) {
            q(
                "update books set title = ?, author = ?, publication = ?, purchase_date = ?,
                        price = ?, quantity = ?, available = ?, image_path = ?, file_path = ?
                 where id = ?",
                array(
                    $book_before['title'], $book_before['author'], $book_before['publication'],
                    $book_before['purchase_date'], $book_before['price'], $book_before['quantity'],
                    $book_before['available'], $book_before['image_path'], $book_before['file_path'],
                    $book_before['id'],
                )
            );
        }
        if ($fine_before) {
            q("update fine_records set amount = ? where id = ?", array($fine_before['amount'], $fine_before['id']));
        }
        if ($temp_msg_own) {
            q("delete from messages where id = ?", array($temp_msg_own));
            $temp_msg_own = 0;
        }
        if ($temp_msg_other) {
            q("delete from messages where id = ?", array($temp_msg_other));
            $temp_msg_other = 0;
        }
        if ($temp_request) {
            q("delete from book_requests where id = ?", array($temp_request));
            $temp_request = 0;
        }
        if ($temp_user) {
            q("delete from book_loans where user_id = ?", array($temp_user));
            q("delete from users where id = ?", array($temp_user));
            $temp_user = 0;
        }
        q("update books set available = ? where id = 2", array($avail2_before));
    } catch (Throwable $ex) {
        error_log('CRUD test cleanup failed: ' . $ex->getMessage());
    }
}

register_shutdown_function(function () use (
    $book_before, $user_before, $sp_before, $fine_before, $avail2_before,
    &$temp_user, &$temp_request, &$temp_msg_own, &$temp_msg_other
) {
    cleanup(
        $book_before, $user_before, $sp_before, $fine_before, $avail2_before,
        $temp_user, $temp_request, $temp_msg_own, $temp_msg_other
    );
});

/* ------------------------------------------------------------------
 * 1. Access control : anonymous visitors are redirected
 * ------------------------------------------------------------------ */

list($code) = pg("$base/update-details.php?id=1");
check('update-details refuses anonymous', $code === 302, "code=$code");

list($code) = pg("$base/edit-user.php?id=5");
check('edit-user refuses anonymous', $code === 302, "code=$code");

list($code) = pg("$base/edit-fine.php?id=1");
check('edit-fine refuses anonymous', $code === 302, "code=$code");

list($code) = pg("$base/delete-request.php");
check('delete-request refuses anonymous', $code === 302, "code=$code");

list($code) = pg("$base/shared/delete-message.php?id=1&role=student");
check('delete-message refuses anonymous', $code === 302, "code=$code");

/* ------------------------------------------------------------------
 * 2. Librarian login
 * ------------------------------------------------------------------ */

list($code, $body) = pg("$base/login.php", array(
    'login' => '1', 'username' => 'admin', 'password' => 'admin',
));
check('librarian login accepted', strpos($body, 'window.location="dashboard.php"') !== false, "code=$code");

/* ------------------------------------------------------------------
 * 3. Read : edit forms are prefilled
 * ------------------------------------------------------------------ */

list($code, $body) = pg("$base/update-details.php");
check('update-details picker', $code === 200 && strpos($body, 'Choisir un livre') !== false, "code=$code");

list($code, $body) = pg("$base/update-details.php?id=1");
check('update-details form prefilled', $code === 200
    && strpos($body, 'Theoretical Numerical Analysis') !== false, "code=$code");

list($code, $body) = pg("$base/edit-user.php?id=5");
check('edit-user form prefilled', $code === 200 && strpos($body, 'mamun22') !== false, "code=$code");

list($code, $body) = pg("$base/edit-user.php?id=999999");
check('edit-user unknown id handled', $code === 200
    && strpos($body, 'Utilisateur introuvable') !== false, "code=$code");

list($code, $body) = pg("$base/edit-fine.php?id=1");
check('edit-fine form prefilled', $code === 200
    && strpos($body, 'Theoretical Numerical Analysis') !== false, "code=$code");

/* ------------------------------------------------------------------
 * 4. Update a book (then restored by cleanup)
 * ------------------------------------------------------------------ */

$book = q_one("select * from books where id = 1");
list($code, $body) = pg("$base/update-details.php?id=1", array(
    'submit'        => '1',
    'title'         => $book['title'],
    'author'        => 'Auteur CRUD test',
    'publication'   => $book['publication'],
    'purchase_date' => $book['purchase_date'] ? date('Y-m-d', strtotime($book['purchase_date'])) : '',
    'price'         => $book['price'],
    'quantity'      => $book['quantity'],
    'available'     => $book['available'],
));
check('update-details saves the author', $code === 200
    && q_val("select author from books where id = 1") === 'Auteur CRUD test', "code=$code");
check('update-details shows success message', strpos($body, 'a été mis à jour') !== false, "code=$code");

list($code, $body) = pg("$base/update-details.php?id=1", array(
    'submit' => '1', 'title' => '', 'author' => 'x', 'publication' => 'y',
    'price' => '1', 'quantity' => '1', 'available' => '1',
));
check('update-details rejects an empty title', strpos($body, 'obligatoires') !== false
    && q_val("select title from books where id = 1") === $book['title'], "code=$code");

list($code, $body) = pg("$base/update-details.php?id=1", array(
    'submit' => '1', 'title' => $book['title'], 'author' => 'x',
    'publication' => 'y', 'price' => '-5', 'quantity' => '1', 'available' => '1',
));
check('update-details rejects a negative price', strpos($body, 'négatif') !== false, "code=$code");

/* ------------------------------------------------------------------
 * 5. Update a member (then restored by cleanup)
 * ------------------------------------------------------------------ */

$user = q_one("select * from users where id = 5");
$sp   = q_one("select * from student_profiles where user_id = 5");

list($code, $body) = pg("$base/edit-user.php?id=5", array(
    'submit'       => '1',
    'name'         => $user['name'],
    'email'        => $user['email'],
    'phone'        => $user['phone'],
    'address'      => 'Adresse CRUD test',
    'status'       => 'active',
    'password'     => '',
    'regno'        => $sp['regno'],
    'semester'     => $sp['semester'],
    'department'   => $sp['department'],
    'session_year' => $sp['session_year'],
));
check('edit-user saves the address', $code === 200
    && q_val("select address from users where id = 5") === 'Adresse CRUD test', "code=$code");
check('edit-user shows success message', strpos($body, 'a été mis à jour') !== false, "code=$code");

$admin = q_one("select * from users where id = 2");
list($code, $body) = pg("$base/edit-user.php?id=5", array(
    'submit' => '1', 'name' => $user['name'], 'email' => $admin['email'],
    'phone' => $user['phone'], 'address' => '', 'status' => 'active',
    'regno' => $sp['regno'], 'semester' => $sp['semester'],
    'department' => $sp['department'], 'session_year' => $sp['session_year'],
));
check('edit-user rejects a duplicate e-mail', strpos($body, 'déjà utilisé') !== false
    && q_val("select email from users where id = 5") === $user['email'], "code=$code");

list($code, $body) = pg("$base/edit-user.php?id=5", array(
    'submit' => '1', 'name' => $user['name'], 'email' => $user['email'],
    'phone' => $user['phone'], 'address' => '', 'status' => 'hacker',
    'regno' => $sp['regno'], 'semester' => $sp['semester'],
    'department' => $sp['department'], 'session_year' => $sp['session_year'],
));
check('edit-user rejects an invalid status', strpos($body, 'Statut invalide') !== false, "code=$code");

/* ------------------------------------------------------------------
 * 6. Update a fine (then restored by cleanup)
 * ------------------------------------------------------------------ */

list($code, $body) = pg("$base/edit-fine.php?id=1", array('submit' => '1', 'amount' => '75,50'));
check('edit-fine saves the amount', $code === 200
    && (float) q_val("select amount from fine_records where id = 1") === 75.5, "code=$code");

list($code, $body) = pg("$base/edit-fine.php?id=1", array('submit' => '1', 'amount' => 'abc'));
check('edit-fine rejects a non-number', strpos($body, 'nombre positif') !== false
    && (float) q_val("select amount from fine_records where id = 1") === 75.5, "code=$code");

/* ------------------------------------------------------------------
 * 7. Temporary member (deleted by the delete-user test)
 * ------------------------------------------------------------------ */

q(
    "insert into users (username, password, role, name, email, phone, address, photo,
                        status, email_verified, verification_key, created_at)
     values (?, ?, 'student', ?, ?, ?, '', '', 'active', 1, null, now())",
    array('temp_crud', lms_hash_password('123456'), 'TEMP CRUD', 'temp_crud@example.test', '000000001')
);
$temp_user = (int) db()->lastInsertId();
q(
    "insert into student_profiles (user_id, regno, semester, department, session_year)
     values (?, ?, '1er', 'CSE', '24/25')",
    array($temp_user, 'TEMP-CRUD-001')
);
check('temporary member created', (int) q_val(
    "select count(*) from student_profiles where user_id = ?", array($temp_user)
) === 1);

/* ------------------------------------------------------------------
 * 8. Delete a book request (temporary row)
 * ------------------------------------------------------------------ */

q(
    "insert into book_requests (user_id, book_title, url, is_read, created_at)
     values (5, 'TEMP CRUD', 'http://example.test/x', 0, now())"
);
$temp_request = (int) db()->lastInsertId();

list($code) = pg("$base/delete-request.php?id=" . $temp_request);
check('delete-request redirects to the list', $code === 302, "code=$code");
check('delete-request removes the row', (int) q_val(
    "select count(*) from book_requests where id = ?", array($temp_request)
) === 0);
$temp_request = 0;

/* ------------------------------------------------------------------
 * 9. Delete a message : only the recipient can
 * ------------------------------------------------------------------ */

q(
    "insert into messages (sender_id, receiver_id, title, body, is_read, sent_at)
     values (2, ?, 'TEMP CRUD OWN', 'x', 0, now())",
    array($temp_user)
);
$temp_msg_own = (int) db()->lastInsertId();

q(
    "insert into messages (sender_id, receiver_id, title, body, is_read, sent_at)
     values (2, ?, 'TEMP CRUD OTHER', 'x', 0, now())",
    array(19)
);
$temp_msg_other = (int) db()->lastInsertId();

list($code) = pg("$base/shared/index.php?role=student", array(
    'login' => '1', 'username' => 'temp_crud', 'password' => '123456',
));
check('shared login for the temporary member', $code === 302, "code=$code");

list($code) = pg("$base/shared/delete-message.php?id=" . $temp_msg_other . "&role=student");
check('delete-message refuses a foreign message', (int) q_val(
    "select count(*) from messages where id = ?", array($temp_msg_other)
) === 1, "code=$code");

list($code) = pg("$base/shared/delete-message.php?id=" . $temp_msg_own . "&role=student");
check('delete-message removes an own message', (int) q_val(
    "select count(*) from messages where id = ?", array($temp_msg_own)
) === 0, "code=$code");

/* ------------------------------------------------------------------
 * 10. Delete a member: open loans give their copies back
 * ------------------------------------------------------------------ */

q(
    "insert into book_loans (user_id, book_id, book_title, issue_date, due_date, returned_at, created_at)
     values (?, 2, 'Health Informatics', ?, ?, null, now())",
    array($temp_user, date('Y-m-d'), date('Y-m-d', strtotime('+30 days')))
);
q("update books set available = available - 1 where id = 2 and available > 0");
check('temporary loan decrements the stock', (int) q_val(
    "select available from books where id = 2"
) === $avail2_before - 1);

// the shared login replaced the session: log back in as the librarian
pg("$base/login.php", array('login' => '1', 'username' => 'admin', 'password' => 'admin'));

list($code) = pg("$base/delete-user.php?id=" . $temp_user);
check('delete-user redirects to the statuses', $code === 302, "code=$code");
check('delete-user removes the account', (int) q_val(
    "select count(*) from users where id = ?", array($temp_user)
) === 0);
check('delete-user removes the profile and the loan', (int) q_val(
    "select count(*) from student_profiles where user_id = ?", array($temp_user)
) === 0 && (int) q_val(
    "select count(*) from book_loans where user_id = ?", array($temp_user)
) === 0);
check('delete-user gives the copies back', (int) q_val(
    "select available from books where id = 2"
) === $avail2_before);
$temp_user = 0;

/* ------------------------------------------------------------------
 * 11. Cleanup and final state
 * ------------------------------------------------------------------ */

cleanup(
    $book_before, $user_before, $sp_before, $fine_before, $avail2_before,
    $temp_user, $temp_request, $temp_msg_own, $temp_msg_other
);

$counts_after = array(
    'users'    => (int) q_val("select count(*) from users"),
    'books'    => (int) q_val("select count(*) from books"),
    'loans'    => (int) q_val("select count(*) from book_loans"),
    'fines'    => (int) q_val("select count(*) from fine_records"),
    'requests' => (int) q_val("select count(*) from book_requests"),
    'messages' => (int) q_val("select count(*) from messages"),
);
check('cleanup: row counts restored', $counts_after === $counts_before, json_encode($counts_after));
check('cleanup: book 1 restored', q_val("select title from books where id = 1") === $book_before['title']
    && q_val("select author from books where id = 1") === $book_before['author']);
check('cleanup: member 5 restored', q_val("select address from users where id = 5") === $user_before['address']
    && q_val("select regno from student_profiles where user_id = 5") === $sp_before['regno']);
check('cleanup: fine 1 restored', (float) q_val("select amount from fine_records where id = 1") === (float) $fine_before['amount']);

/* ------------------------------------------------------------------ */

echo $fails === 0 ? "\nALL CHECKS PASSED\n" : "\n$fails CHECK(S) FAILED\n";
exit($fails === 0 ? 0 : 1);
