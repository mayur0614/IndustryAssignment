<?php
/**
 * recruiter/logout.php — Destroys recruiter session.
 */
session_start();
session_unset();
session_destroy();
header('Location: login.php');
exit;
