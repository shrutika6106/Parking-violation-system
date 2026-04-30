<?php
// ============================================
// user_logout.php  –  User Logout
// ============================================

session_start();

// Clear only user session keys, keep admin session if any
unset(
    $_SESSION['user_logged_in'],
    $_SESSION['user_id'],
    $_SESSION['user_name'],
    $_SESSION['user_email'],
    $_SESSION['user_vehicle_number']
);

// If no admin session either, destroy completely
if (!isset($_SESSION['admin_logged_in'])) {
    session_destroy();
}

header('Location: user_login.php');
exit;
?>
