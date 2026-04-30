<?php
// ============================================
// auth_check.php - Admin Authentication Guard
// Include this at the top of every admin page
// ============================================

require_once 'db.php';

// If not logged in, send to login page
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
?>
