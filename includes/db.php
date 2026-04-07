<?php
/**
 * includes/db.php
 * Database connection using MySQLi with prepared statements.
 * Edit the constants below to match your XAMPP setup.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // default XAMPP user
define('DB_PASS', '');           // default XAMPP has no password
define('DB_NAME', 'internship_portal');
// define('DB_PORT', 5000);


// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // In production, log this error instead of printing it
    die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
}

// Set charset for proper UTF-8 support
$conn->set_charset('utf8mb4');
