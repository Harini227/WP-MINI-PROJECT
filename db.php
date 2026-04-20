<?php
/**
 * db.php — Database Connection
 * BusGo Backend · Change credentials below to match your XAMPP setup
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');    // Default XAMPP username
define('DB_PASS', '');        // Default XAMPP password (blank)
define('DB_NAME', 'busgo_db');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("❌ Database connection failed: " . $conn->connect_error);
}

// Set character encoding to UTF-8
$conn->set_charset("utf8");
?>
