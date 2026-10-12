<?php
/**
 * PDO bridge for the shared user portal.
 * The old mysqli $link global is replaced by the central PDO layer.
 */

require_once dirname(__DIR__, 2) . '/inc/db.php';
require_once dirname(__DIR__, 2) . '/inc/lms-avatar.php';
