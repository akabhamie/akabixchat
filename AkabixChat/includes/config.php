<?php
// /akabixchat/includes/config.php

// Database Configuration
define('DB_HOST', 'localhost');     // Database host
define('DB_USER', 'root');          // Database username
define('DB_PASS', '');              // Database password
define('DB_NAME', 'akabixchat');    // Database name

// Establish database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4 for emoji support
$conn->set_charset("utf8mb4");

// Error reporting (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session start (only if not already active)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Global functions will go here later
function sanitize_input($data) {
    global $conn;
    return htmlspecialchars(stripslashes(trim($conn->real_escape_string($data))));
}
?>
