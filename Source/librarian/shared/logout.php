<?php
session_start();
require_once __DIR__ . '/auth.php';

lms_logout();
header('Location: index.php');
exit;
