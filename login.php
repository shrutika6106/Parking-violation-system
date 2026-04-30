<?php
// ============================================
// login.php - Admin Login Page
// ============================================

require_once 'db.php';

// Hardcoded admin credentials (simple for beginners)
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');

$error = '';

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Check credentials
    if ($username === ADMIN_USER && $password === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $username;
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid username or password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login – Parking Violation System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="login-page">
    <div class="login-box">

        <!-- Logo / Title -->
        <div class="login-logo">
            <div style="font-size:42px;margin-bottom:10px;">🚔</div>
            <h1>PVMS Admin</h1>
            <p>Parking Violation Management System</p>
        </div>

        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" action="login.php">

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       placeholder="Enter admin username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required autofocus>
            </div>

            <div class="form-group" style="margin-top:14px;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top:22px;width:100%;justify-content:center;padding:12px;">
                🔐 Login to Admin Panel
            </button>
        </form>

        <hr>

        <!-- Public Search Link -->
        <div style="text-align:center;font-size:13px;color:var(--text-sub);">
            Not an admin?
            <a href="search_vehicle.php">🔍 Search Vehicle Violations</a>
        </div>

        <!-- Hint for beginners -->
        <div style="margin-top:16px;background:var(--bg-input);border-radius:6px;padding:12px;font-size:12px;color:var(--text-muted);">
            <strong style="color:var(--text-sub);">Default Login:</strong><br>
            Username: <code style="color:var(--accent);">admin</code> &nbsp;
            Password: <code style="color:var(--accent);">admin123</code>
        </div>

    </div>
</div>
</body>
</html>
