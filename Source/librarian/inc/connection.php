<?php
/**
 * Legacy connection shim.
 * Kept so that files still including inc/connection.php get the new PDO
 * layer (inc/db.php). New code should include inc/db.php directly.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lms-avatar.php';
