<?php
/**
 * Smoke test for the LMS (schema cutover v2).
 *
 * Prerequisites:
 *   - MySQL/MariaDB running locally, `project` database migrated with
 *     schema-modernization.sql
 *   - a dev server:  php -S 127.0.0.1:8090 -t Source/librarian
 *
 * Run:  php Source/librarian/tests/smoke-test.php [base-url]
 *       (default base URL: http://127.0.0.1:8090)
 *
 * Read-only checks verify every main page of the librarian and shared
 * portals renders against the unified schema. The write-cycle check issues
 * and returns a book (including the overdue-fine branch) and restores the
 * database to its pre-test state.
 *
 * Test accounts expected (see project.sql + schema-modernization.sql):
 *   librarian  admin    / admin
 *   student    mamun22  / 123456   (active + email verified)
 */

$base = isset($argv[1]) ? rtrim($argv[1], '/') : 'http://127.0.0.1:8090';
$cookies = array();
$fails = 0;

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
        $opts['http']['header'] = "Cookie: " . implode('; ', $cookies) . "\r\n";
    }
    if ($post !== null) {
        $opts['http']['header']  = (isset($opts['http']['header']) ? $opts['http']['header'] : '')
            . "Content-type: application/x-www-form-urlencoded\r\n";
        $opts['http']['content'] = http_build_query($post);
    }
    $body = @file_get_contents($url, false, stream_context_create($opts));
    $code = 0;
    foreach ($http_response_header as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) {
            $code = (int) $m[1];
        }
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) {
            $cookies[] = $m[1] . '=' . $m[2];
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

require_once __DIR__ . '/../inc/db.php';

/* ------------------------------------------------------------------
 * Librarian portal (read paths)
 * ------------------------------------------------------------------ */

list($code, $body) = pg("$base/login.php");
check('librarian login page', $code === 200 && strpos($body, 'Connexion — Bibliothécaire') !== false, "code=$code");

pg("$base/login.php", array('login' => '1', 'username' => 'admin', 'password' => 'admin'));

list($code, $body) = pg("$base/dashboard.php");
$dash = preg_replace('/\s+/', '', $body);
check('librarian dashboard + counters', $code === 200
    && strpos($dash, '>11<') !== false   // members (students+teachers)
    && strpos($dash, '>5<') !== false    // open loans
    && strpos($dash, '>6<') !== false    // books
    && strpos($dash, '>550.00<') !== false, // fine total
    "code=$code");

list($code, $body) = pg("$base/display-books.php");
check('display-books lists 6 titles', $code === 200 && substr_count($body, 'delete-book.php?id=') === 6, "code=$code");

list($code, $body) = pg("$base/issued-books.php");
check('issued-books lists loans', $code === 200 && substr_count($body, 'return.php?id=') === 5, "code=$code");

list($code, $body) = pg("$base/fine.php");
check('fine page lists 11 fines', $code === 200 && substr_count($body, 'delete-fine.php?id=') === 11, "code=$code");

list($code, $body) = pg("$base/view-users.php");
check('members page lists 11 members', $code === 200 && substr_count($body, 'delete-user.php?id=') === 11, "code=$code");

list($code, $body) = pg("$base/status.php");
check('status redirects to members', $code === 302, "code=$code");

list($code, $body) = pg("$base/index.php");
check('index redirects to login', $code === 302, "code=$code");

list($code, $body) = pg("$base/return-book.php");
check('return-book lists 5 open loans', $code === 200 && substr_count($body, 'return.php?id=') === 5, "code=$code");

list($code, $body) = pg("$base/requested-books.php");
check('requested-books lists 4', $code === 200 && substr_count($body, 'target="_blank">Voir</a>') === 4, "code=$code");

list($code, $body) = pg("$base/student-issue-book.php");
check('student-issue-book form', $code === 200 && strpos($body, 'Prêter à un étudiant') !== false, "code=$code");

/* ------------------------------------------------------------------
 * Shared portal (student + teacher)
 * ------------------------------------------------------------------ */

list($code, $body) = pg("$base/shared/index.php?role=student");
check('student login page', $code === 200 && strpos($body, 'Connexion — Étudiant') !== false, "code=$code");

pg("$base/shared/index.php?role=student", array('login' => '1', 'username' => 'mamun22', 'password' => '123456'));

list($code, $body) = pg("$base/shared/my-issued-books.php?role=student");
check('student my-issued-books', $code === 200 && strpos($body, 'Digital Image Processing') !== false, "code=$code");

list($code, $body) = pg("$base/shared/books.php?role=student");
check('student books page', $code === 200 && strpos($body, 'Digital Image Processing') !== false, "code=$code");

list($code, $body) = pg("$base/shared/dashboard.php?role=student");
check('student dashboard', $code === 200 && strpos($body, 'Espace utilisateur') !== false, "code=$code");

list($code, $body) = pg("$base/shared/notifications.php?role=student");
check('student notifications', $code === 200, "code=$code");

list($code, $body) = pg("$base/shared/profile.php?role=student");
check('student profile', $code === 200 && strpos($body, '14502000020') !== false, "code=$code");

pg("$base/shared/index.php?role=teacher", array('login' => '1', 'username' => 'samir22', 'password' => '123456'));

list($code, $body) = pg("$base/shared/my-issued-books.php?role=teacher");
check('teacher my-issued-books (empty table, no error)', $code === 200
    && strpos($body, 'Mes emprunts') !== false
    && strpos($body, 'Fatal') === false, "code=$code");

/* ------------------------------------------------------------------
 * Write cycle: issue -> return (on time), overdue return -> fine
 * (restores the database to its pre-test state)
 * ------------------------------------------------------------------ */

$avail_before = (int) q_val("select available from books where id = 1");
$loans_before = (int) q_val("select count(*) from book_loans");
$fines_before = (int) q_val("select count(*) from fine_records");

// log back in as the librarian for the write pages
pg("$base/login.php", array('login' => '1', 'username' => 'admin', 'password' => 'admin'));

pg("$base/student-issue-book.php", array('submit1' => 'select', 'reg' => '14502000020'));
pg("$base/student-issue-book.php", array('submit2' => 'Issue Book', 'book_id' => '1'));

check('issue: availability decremented', (int) q_val("select available from books where id = 1") === $avail_before - 1, 'availability mismatch');
check('issue: loan row created', (int) q_val("select count(*) from book_loans") === $loans_before + 1, 'loan count mismatch');

$loan = q_one(
    "select * from book_loans
     where user_id = (select id from users where username = 'mamun22')
       and book_id = 1 and returned_at is null
     order by id desc"
);
check('issue: open loan for mamun22', (bool) $loan, 'loan not found');

if ($loan) {
    $loan_id = (int) $loan['id'];
    pg("$base/return.php?id=" . $loan_id);

    $loan = q_one("select * from book_loans where id = ?", array($loan_id));
    check('return: loan closed today', $loan && $loan['returned_at'] === date('Y-m-d'), 'returned_at not set');
    check('return: availability restored', (int) q_val("select available from books where id = 1") === $avail_before, 'availability mismatch');
    check('return: no fine created', (int) q_val("select count(*) from fine_records") === $fines_before, 'unexpected fine');

    // overdue branch: synthetic loan due yesterday -> fine on return
    q(
        "insert into book_loans (user_id, book_id, book_title, issue_date, due_date, returned_at, created_at)
         values ((select id from users where username = 'mamun22'), 1, 'Theoretical Numerical Analysis', ?, ?, null, now())",
        array(date('Y-m-d', strtotime('-10 day')), date('Y-m-d', strtotime('-1 day')))
    );
    $overdue_id = (int) db()->lastInsertId();
    pg("$base/return.php?id=" . $overdue_id);

    $overdue = q_one("select * from book_loans where id = ?", array($overdue_id));
    $fine    = q_one(
        "select * from fine_records
         where user_id = (select id from users where username = 'mamun22')
           and book_title = 'Theoretical Numerical Analysis'
         order by id desc"
    );
    check('overdue: loan closed', $overdue && $overdue['returned_at'] === date('Y-m-d'), 'not closed');
    check('overdue: fine recorded (50)', $fine && (float) $fine['amount'] === 50.0, 'fine missing/wrong');

    // cleanup: remove the two test loans; the synthetic loan's return had
    // legitimately restored one copy to the shelf, so undo that too
    q("delete from book_loans where id in (?, ?)", array($loan_id, $overdue_id));
    if ($fine) {
        q("delete from fine_records where id = ?", array($fine['id']));
    }
    q("update books set available = available - 1 where id = 1 and available > 0");
}

check('cleanup: loans count restored', (int) q_val("select count(*) from book_loans") === $loans_before, 'leftover loan');
check('cleanup: fines count restored', (int) q_val("select count(*) from fine_records") === $fines_before, 'leftover fine');
check('cleanup: availability restored', (int) q_val("select available from books where id = 1") === $avail_before, 'leftover decrement');

/* ------------------------------------------------------------------ */

echo $fails === 0 ? "\nALL CHECKS PASSED\n" : "\n$fails CHECK(S) FAILED\n";
exit($fails === 0 ? 0 : 1);
