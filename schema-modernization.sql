-- ============================================================================
-- LMS SCHEMA MODERNIZATION  (v2)
-- ============================================================================
-- Target : database `project` (import project.sql first, then this file).
-- Tested : MariaDB 10.4+ / MySQL 5.7+.
--          NOTE: if your session runs STRICT sql_mode, the one corrupt legacy
--          date '02/0419' makes STR_TO_DATE raise error 1411 instead of
--          yielding NULL. Run the migration with the mode relaxed, e.g.:
--            SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';
--          then re-run this file (it is idempotent). The corrupted purchase
--          date ends up NULL, as documented in the sanity checks below.
--
-- What it does (additive migration: the app keeps working on legacy tables
-- until its PHP code is switched to the new tables):
--   1. utf8mb4 / utf8mb4_unicode_ci + InnoDB on every new table.
--   2. Real types: DATE for dates, DECIMAL(10,2) for money,
--      INT UNSIGNED for quantities, TINYINT(1) for booleans.
--   3. Unified `users` table with a role column (librarian/student/teacher)
--      and profile tables joined by foreign keys.
--   4. Foreign keys everywhere, with ON DELETE policies per relation.
--   5. Password-ready: users.password is VARCHAR(255) so bcrypt hashes (60
--      chars) fit. Legacy plaintext passwords are copied AS IS and become
--      bcrypt hashes transparently on each user's next successful login
--      (lms_verify_password() / lms_upgrade_password() in inc/db.php).
--      Pure SQL cannot compute bcrypt, so hashing must happen in PHP.
--
-- Old -> new mapping
--   lib_registration          -> users (role = librarian)
--   std_registration          -> users (role = student) + student_profiles
--   t_registration            -> users (role = teacher) + teacher_profiles
--   add_book                  -> books
--   issue_book + t_issuebook  -> book_loans
--   finezone                  -> fine_records
--   message                   -> messages
--   request_books             -> book_requests
--
-- Column renames
--   books_name        -> title          |  sem            -> semester
--   books_image/file  -> image_path/file_path
--   books_price       -> price DECIMAL  |  dept           -> department
--   books_purchase_date (varchar d/m/y) -> purchase_date DATE
--   booksissuedate / booksreturndate    -> issue_date / due_date DATE
--   session           -> session_year   |  vkey           -> verification_key
--   status ('yes'/'no'/'pending')       -> status ENUM('active','rejected',
--                                                        'pending')
--   verified ('yes'/'no')               -> email_verified TINYINT(1)
--
-- Idempotency: safe to re-run. New tables are IF NOT EXISTS; data loads are
-- guarded (INSERT IGNORE for unique collisions, NOT EXISTS elsewhere).
-- Legacy rows that reference missing users/books are kept with user_id/book_id
-- NULL (financial and message history is never silently dropped).
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

START TRANSACTION;

-- ----------------------------------------------------------------------------
-- 1. users : unified account table for every role
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`         VARCHAR(50)  NOT NULL,
  `password`         VARCHAR(255) NOT NULL,              -- bcrypt (60) or legacy plaintext
  `role`             ENUM('librarian','student','teacher') NOT NULL DEFAULT 'student',
  `name`             VARCHAR(100) NOT NULL,
  `email`            VARCHAR(100) NOT NULL,
  `phone`            VARCHAR(20)  NOT NULL DEFAULT '',
  `address`          VARCHAR(255) NOT NULL DEFAULT '',
  `photo`            VARCHAR(255) NOT NULL DEFAULT '',
  `status`           ENUM('pending','active','rejected') NOT NULL DEFAULT 'pending',
  `email_verified`   TINYINT(1)   NOT NULL DEFAULT 0,
  `verification_key` VARCHAR(64)  DEFAULT NULL,
  `last_login_at`    DATETIME     DEFAULT NULL,
  `created_at`       DATETIME     DEFAULT NULL,          -- set by the app
  `updated_at`       DATETIME     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email`    (`email`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Librarians (legacy status '' : they log in regardless) --------------------
INSERT IGNORE INTO `users`
      (`username`, `password`, `role`, `name`, `email`, `phone`,
       `address`, `photo`, `status`, `email_verified`, `verification_key`)
SELECT `username`, `password`, 'librarian', `name`, `email`, `phone`,
       `address`, `photo`, 'active', 1, NULL
FROM `lib_registration`;

-- Students ------------------------------------------------------------------
INSERT IGNORE INTO `users`
      (`username`, `password`, `role`, `name`, `email`, `phone`,
       `address`, `photo`, `status`, `email_verified`, `verification_key`)
SELECT `username`, `password`, 'student', `name`, `email`, `phone`,
       `address`, `photo`,
       CASE `status` WHEN 'yes' THEN 'active' WHEN 'no' THEN 'rejected'
                     ELSE 'pending' END,
       CASE WHEN `verified` = 'yes' THEN 1 ELSE 0 END,
       NULLIF(LEFT(`vkey`, 64), '')
FROM `std_registration`;

-- Teachers ------------------------------------------------------------------
INSERT IGNORE INTO `users`
      (`username`, `password`, `role`, `name`, `email`, `phone`,
       `address`, `photo`, `status`, `email_verified`, `verification_key`)
SELECT `username`, `password`, 'teacher', `name`, `email`, `phone`,
       `address`, `photo`,
       CASE `status` WHEN 'yes' THEN 'active' WHEN 'no' THEN 'rejected'
                     ELSE 'pending' END,
       CASE WHEN `verified` = 'yes' THEN 1 ELSE 0 END,
       NULLIF(LEFT(`vkey`, 64), '')
FROM `t_registration`;

-- NOTE: usernames duplicated across legacy tables (e.g. `pompously` exists as
-- both librarian and student) are resolved by INSERT IGNORE: the first insert
-- (librarian) wins, the later duplicate is skipped.

-- ----------------------------------------------------------------------------
-- 2. Role profiles (1-to-1 with users, ON DELETE CASCADE)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `student_profiles` (
  `user_id`      INT UNSIGNED NOT NULL,
  `regno`        VARCHAR(20)  NOT NULL,
  `semester`     VARCHAR(10)  NOT NULL DEFAULT '',
  `department`   VARCHAR(50)  NOT NULL DEFAULT '',
  `session_year` VARCHAR(10)  NOT NULL DEFAULT '',
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_student_regno` (`regno`),
  CONSTRAINT `fk_student_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `teacher_profiles` (
  `user_id`  INT UNSIGNED NOT NULL,
  `idno`     VARCHAR(20)  NOT NULL,
  `lecturer` VARCHAR(50)  NOT NULL DEFAULT '',   -- legacy column (department info)
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_teacher_idno` (`idno`),
  CONSTRAINT `fk_teacher_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `student_profiles` (`user_id`, `regno`, `semester`, `department`, `session_year`)
SELECT u.`id`, s.`regno`, s.`sem`, s.`dept`, s.`session`
FROM `std_registration` s
JOIN `users` u ON u.`username` = s.`username` AND u.`role` = 'student'
WHERE NOT EXISTS (SELECT 1 FROM `student_profiles` sp WHERE sp.`user_id` = u.`id`);

INSERT INTO `teacher_profiles` (`user_id`, `idno`, `lecturer`)
SELECT u.`id`, t.`idno`, t.`lecturer`
FROM `t_registration` t
JOIN `users` u ON u.`username` = t.`username` AND u.`role` = 'teacher'
WHERE NOT EXISTS (SELECT 1 FROM `teacher_profiles` tp WHERE tp.`user_id` = u.`id`);

-- ----------------------------------------------------------------------------
-- 3. books (DATE purchase date, DECIMAL price, FK to the librarian)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `books` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`         VARCHAR(100) NOT NULL,
  `author`        VARCHAR(100) NOT NULL DEFAULT '',
  `publication`   VARCHAR(100) NOT NULL DEFAULT '',
  `purchase_date` DATE         DEFAULT NULL,
  `price`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `quantity`      INT UNSIGNED NOT NULL DEFAULT 0,
  `available`     INT UNSIGNED NOT NULL DEFAULT 0,
  `image_path`    VARCHAR(255) NOT NULL DEFAULT '',
  `file_path`     VARCHAR(255) NOT NULL DEFAULT '',
  `librarian_id`  INT UNSIGNED DEFAULT NULL,
  `created_at`    DATETIME     DEFAULT NULL,          -- set by the app
  PRIMARY KEY (`id`),
  KEY `idx_books_title` (`title`),
  CONSTRAINT `fk_books_librarian`
    FOREIGN KEY (`librarian_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `books`
      (`title`, `author`, `publication`, `purchase_date`, `price`,
       `quantity`, `available`, `image_path`, `file_path`, `librarian_id`)
SELECT b.`books_name`, TRIM(b.`books_author_name`), b.`books_publication_name`,
       STR_TO_DATE(b.`books_purchase_date`, '%d/%m/%y'),          -- '15/03/19'
       COALESCE(CAST(NULLIF(TRIM(b.`books_price`), '') AS DECIMAL(10,2)), 0),
       COALESCE(CAST(NULLIF(TRIM(b.`books_quantity`), '')     AS UNSIGNED), 0),
       COALESCE(CAST(NULLIF(TRIM(b.`books_availability`), '') AS UNSIGNED), 0),
       b.`books_image`, b.`books_file`, lu.`id`
FROM `add_book` b
LEFT JOIN `users` lu ON lu.`username` = b.`librarian_username`
                    AND lu.`role` = 'librarian'
WHERE NOT EXISTS (SELECT 1 FROM `books` nb WHERE nb.`title` = b.`books_name`);

-- ----------------------------------------------------------------------------
-- 4. book_loans : issue_book (students) + t_issuebook (teachers) unified
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `book_loans` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `book_id`     INT UNSIGNED DEFAULT NULL,             -- NULL if book removed
  `book_title`  VARCHAR(100) NOT NULL,                 -- denormalized snapshot
  `issue_date`  DATE DEFAULT NULL,
  `due_date`    DATE DEFAULT NULL,
  `returned_at` DATE DEFAULT NULL,                     -- NULL = still issued
  `created_at`  DATETIME DEFAULT NULL,                 -- set by the app
  PRIMARY KEY (`id`),
  KEY `idx_loans_user` (`user_id`),
  KEY `idx_loans_book` (`book_id`),
  KEY `idx_loans_due`  (`due_date`),
  CONSTRAINT `fk_loans_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_loans_book`
    FOREIGN KEY (`book_id`) REFERENCES `books` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Student loans ('05/04/2019' -> DATE). Rows whose username no longer exists
-- are skipped (INNER JOIN); a loan without an owner is meaningless.
INSERT INTO `book_loans` (`user_id`, `book_id`, `book_title`, `issue_date`, `due_date`, `returned_at`)
SELECT u.`id`, bk.`id`, i.`booksname`,
       STR_TO_DATE(i.`booksissuedate`,  '%d/%m/%Y'),
       STR_TO_DATE(i.`booksreturndate`, '%d/%m/%Y'),
       NULL
FROM `issue_book` i
JOIN `users` u     ON u.`username` = i.`username` AND u.`role` = 'student'
LEFT JOIN `books` bk ON bk.`title`  = i.`booksname`
WHERE NOT EXISTS (
  SELECT 1 FROM `book_loans` l
  WHERE l.`user_id` = u.`id`
    AND l.`book_title` = i.`booksname`
    AND l.`issue_date` <=> STR_TO_DATE(i.`booksissuedate`, '%d/%m/%Y')
);

-- Teacher loans --------------------------------------------------------------
INSERT INTO `book_loans` (`user_id`, `book_id`, `book_title`, `issue_date`, `due_date`, `returned_at`)
SELECT u.`id`, bk.`id`, i.`booksname`,
       STR_TO_DATE(i.`booksissuedate`,  '%d/%m/%Y'),
       STR_TO_DATE(i.`booksreturndate`, '%d/%m/%Y'),
       NULL
FROM `t_issuebook` i
JOIN `users` u      ON u.`username` = i.`username` AND u.`role` = 'teacher'
LEFT JOIN `books` bk ON bk.`title`  = i.`booksname`
WHERE NOT EXISTS (
  SELECT 1 FROM `book_loans` l
  WHERE l.`user_id` = u.`id`
    AND l.`book_title` = i.`booksname`
    AND l.`issue_date` <=> STR_TO_DATE(i.`booksissuedate`, '%d/%m/%Y')
);

-- ----------------------------------------------------------------------------
-- 5. fine_records (legacy `finezone`) : DECIMAL amount, optional user FK
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fine_records` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `legacy_id`  INT UNSIGNED DEFAULT NULL,             -- finezone.id (migration key)
  `user_id`    INT UNSIGNED DEFAULT NULL,             -- NULL if user unknown/deleted
  `book_title` VARCHAR(100) NOT NULL DEFAULT '',
  `amount`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME     DEFAULT NULL,            -- set by the app
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fines_legacy` (`legacy_id`),
  KEY `idx_fines_user` (`user_id`),
  CONSTRAINT `fk_fines_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- legacy_id preserves genuinely duplicated fine rows from the legacy dump
-- (same user/book/amount) instead of silently merging them.
INSERT INTO `fine_records` (`legacy_id`, `user_id`, `book_title`, `amount`)
SELECT f.`id`, u.`id`, f.`booksname`,
       COALESCE(CAST(NULLIF(TRIM(f.`fine`), '') AS DECIMAL(10,2)), 0)
FROM `finezone` f
LEFT JOIN `users` u ON u.`username` = f.`username`
WHERE NOT EXISTS (SELECT 1 FROM `fine_records` fr WHERE fr.`legacy_id` = f.`id`);
-- NOTE: legacy fines referencing users that no longer exist (e.g.
-- 'jubayermuhit') are kept with user_id NULL instead of being dropped.

-- ----------------------------------------------------------------------------
-- 6. messages (legacy `message`, 12h time string -> DATETIME)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `messages` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sender_id`   INT UNSIGNED DEFAULT NULL,
  `receiver_id` INT UNSIGNED DEFAULT NULL,
  `title`       VARCHAR(150) NOT NULL DEFAULT '',
  `body`        TEXT         NOT NULL,
  `is_read`     TINYINT(1)   NOT NULL DEFAULT 0,
  `sent_at`     DATETIME     DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_messages_receiver` (`receiver_id`, `is_read`),
  KEY `idx_messages_sender` (`sender_id`),
  CONSTRAINT `fk_messages_sender`
    FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_messages_receiver`
    FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `messages` (`sender_id`, `receiver_id`, `title`, `body`, `is_read`, `sent_at`)
SELECT s.`id`, r.`id`, m.`title`, m.`msg`,
       CASE WHEN m.`read1` IN ('y', 'yes') THEN 1 ELSE 0 END,
       STR_TO_DATE(m.`time`, '%Y-%m-%d %h:%i:%s%p')    -- '2019-09-07 11:49:45am'
FROM `message` m
LEFT JOIN `users` s ON s.`username` = m.`susername`
LEFT JOIN `users` r ON r.`username` = m.`rusername`
WHERE NOT EXISTS (
  SELECT 1 FROM `messages` ms
  WHERE ms.`title` = m.`title`
    AND ms.`sent_at` <=> STR_TO_DATE(m.`time`, '%Y-%m-%d %h:%i:%s%p')
);

-- ----------------------------------------------------------------------------
-- 7. book_requests (legacy `request_books`)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `book_requests` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `book_title` VARCHAR(100) NOT NULL DEFAULT '',
  `url`        VARCHAR(500) NOT NULL DEFAULT '',
  `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at` DATETIME     DEFAULT NULL,            -- set by the app
  PRIMARY KEY (`id`),
  KEY `idx_requests_user` (`user_id`),
  CONSTRAINT `fk_requests_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `book_requests` (`user_id`, `book_title`, `url`, `is_read`)
SELECT u.`id`, rq.`bname`, rq.`burl`,
       CASE WHEN rq.`read1` IN ('y', 'yes') THEN 1 ELSE 0 END
FROM `request_books` rq
LEFT JOIN `users` u ON u.`username` = rq.`username`
WHERE NOT EXISTS (
  SELECT 1 FROM `book_requests` br
  WHERE br.`book_title` = rq.`bname`
    AND br.`user_id` <=> u.`id`
    AND br.`url` = rq.`burl`
);

-- ----------------------------------------------------------------------------
-- 8. password_resets (liens « mot de passe oublié »)
--    Seul le hachage SHA-256 du jeton est stocké : une fuite de cette table ne
--    permet pas de réinitialiser un compte. Un jeton expire au bout d'une heure
--    et sa ligne est supprimée dès qu'il a servi (usage unique).
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64)     NOT NULL,
  `expires_at` DATETIME     NOT NULL,
  `created_at` DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_password_resets_token` (`token_hash`),
  KEY `idx_password_resets_user` (`user_id`),
  CONSTRAINT `fk_password_resets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- POST-MIGRATION SANITY CHECKS (run manually, expect the values in brackets)
-- ============================================================================
-- SELECT COUNT(*) FROM users;                                       -- [13]
-- SELECT role, COUNT(*) FROM users GROUP BY role;                   -- [2/8/3]
-- SELECT COUNT(*) FROM student_profiles;                            -- [8]
-- SELECT COUNT(*) FROM teacher_profiles;                            -- [3]
-- SELECT COUNT(*) FROM books;                                       -- [6]
-- SELECT COUNT(*) FROM book_loans;                                  -- [5]
-- SELECT COUNT(*) FROM book_loans WHERE book_id IS NULL;            -- [0]
-- SELECT COUNT(*) FROM fine_records;                                -- [11]
-- SELECT COUNT(*) FROM fine_records WHERE user_id IS NULL;          -- [2]
-- SELECT COUNT(*) FROM messages   WHERE sent_at IS NULL;            -- [0]
-- SELECT COUNT(*) FROM books      WHERE purchase_date IS NULL;      -- [1]
--   (legacy row with corrupted date '02/0419' stays NULL; fix manually, e.g.:
--    UPDATE books SET purchase_date = '2019-04-02'
--    WHERE title = 'Parallel and Distributed Processing';)
--
-- ============================================================================
-- OPTIONAL - AFTER the PHP code has been switched to the new tables:
-- retire the legacy tables (uncomment to execute):
-- ----------------------------------------------------------------------------
-- RENAME TABLE
--   `lib_registration` TO `z_legacy_lib_registration`,
--   `std_registration` TO `z_legacy_std_registration`,
--   `t_registration`   TO `z_legacy_t_registration`,
--   `add_book`         TO `z_legacy_add_book`,
--   `issue_book`       TO `z_legacy_issue_book`,
--   `t_issuebook`      TO `z_legacy_t_issuebook`,
--   `finezone`         TO `z_legacy_finezone`,
--   `message`          TO `z_legacy_message`,
--   `request_books`    TO `z_legacy_request_books`;
-- ============================================================================
