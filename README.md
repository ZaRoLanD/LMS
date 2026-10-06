# Lms

Lms is a web application that exactly build for college and university base library management system. It built in simple raw php and simple database design.

## Setup

1. Start MySQL/MariaDB (e.g. XAMPP) and create the `project` database.
2. Import the base dump: `project.sql`.
3. Apply the modernization migration: `schema-modernization.sql`
   (idempotent — safe to re-run; see the STRICT-mode note in its header).
   The old `password-hash-migration.sql` is superseded: `users.password`
   is already `VARCHAR(255)`.

The PHP app (`Source/librarian`) runs on the **unified schema** produced by
the migration: `users` (+ `student_profiles` / `teacher_profiles`), `books`,
`book_loans`, `fine_records`, `messages` and `book_requests`. The legacy
tables are left in place (unused) until you are ready to retire them — the
`RENAME TABLE` block at the bottom of `schema-modernization.sql` does that.

Passwords are stored as bcrypt hashes. Legacy plaintext passwords are
verified with a timing-safe compare and transparently re-hashed on each
user's next successful login.

## Running

Any PHP 8 build works, e.g. the built-in server:

```bash
php -S 127.0.0.1:8080 -t Source/librarian
```

Then open <http://127.0.0.1:8080/> (librarian panel, default login
`admin` / `admin` from the sample data) or
<http://127.0.0.1:8080/user/> (public site with student/teacher portals).

## Smoke test

`Source/librarian/tests/smoke-test.php` verifies both portals against the
migrated database (login, dashboards, listings) and exercises the full
issue → return → overdue-fine cycle, restoring the database afterwards:

```bash
php -S 127.0.0.1:8090 -t Source/librarian &
php Source/librarian/tests/smoke-test.php http://127.0.0.1:8090
```

Expects `ALL CHECKS PASSED` and exit code 0.
