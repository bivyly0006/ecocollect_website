<?php
// FILE: config/database.php
// PURPOSE: Establishes connection to MySQL database
// WHAT THIS DOES: Creates a reusable database connection that all PHP files will use

// Database credentials
define('DB_HOST', 'localhost');      // Server location (always localhost for XAMPP)
define('DB_USER', 'root');           // Default XAMPP username
define('DB_PASS', '');               // Default XAMPP password (empty)
define('DB_NAME', 'waste_management_db');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to UTF-8 (supports all characters including emojis)
mysqli_set_charset($conn, "utf8mb4");

// Optional: Uncomment below line to see successful connection (for testing only)
// echo "Connected successfully";
?>