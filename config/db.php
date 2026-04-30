<?php
// ============================================
// db.php - Database Connection File
// ============================================

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Change if your MySQL username is different
define('DB_PASS', '');           // Change if you have a MySQL password
define('DB_NAME', 'parking_system');

// Create connection using mysqli
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check if connection was successful
if (!$conn) {
    die("
    <div style='font-family:monospace;background:#1a0000;color:#ff4444;padding:30px;margin:20px;border-radius:8px;border:1px solid #ff2222;'>
        <strong>⚠ Database Connection Failed</strong><br><br>
        Error: " . mysqli_connect_error() . "<br><br>
        <small>Please check your db.php configuration and make sure MySQL is running.</small>
    </div>");
}

// Start session for admin login tracking
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
