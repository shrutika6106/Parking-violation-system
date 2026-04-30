<?php
// ============================================
// user_auth_check.php
// Include at top of every user-only page.
// Redirects to user_login.php if not logged in.
// ============================================

require_once 'db.php';

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header('Location: user_login.php');
    exit;
}
?>
