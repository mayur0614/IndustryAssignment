<?php
/**
 * student/logout.php — Destroys student session and redirects to login.
 */
session_start();
session_unset();
session_destroy();
header('Location: login.php');
exit;
