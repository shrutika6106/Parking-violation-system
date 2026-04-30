<?php
// ============================================
// user_header.php  –  Shared User Panel Header
// Set $user_active_page before including this
// ============================================
$user_active_page = $user_active_page ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'My Account') ?> – PVMS</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* User accent = teal/cyan to differ from admin orange */
        :root {
            --user-accent:     #17c3b2;
            --user-accent-dim: rgba(23,195,178,0.12);
        }
        .user-header { border-bottom-color: var(--user-accent) !important; }
        .user-nav a.active,
        .user-nav a:hover { color: var(--user-accent) !important; border-bottom-color: var(--user-accent) !important; }
        .user-badge { background: var(--user-accent-dim); border: 1px solid var(--user-accent); color: var(--user-accent); }
    </style>
</head>
<body>

<header class="site-header user-header">
    <div class="logo" style="color:var(--user-accent);">
        🚗 <span style="color:var(--text-main);">My Vehicle</span>
    </div>
    <div class="header-right">
        <span style="font-size:13px;color:var(--text-sub);">
            🚘 <?= htmlspecialchars($_SESSION['user_vehicle_number'] ?? '') ?>
        </span>
        <span class="badge-admin user-badge">
            👤 <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?>
        </span>
        <a href="user_logout.php" class="logout-link">Logout →</a>
    </div>
</header>

<nav class="site-nav user-nav">
    <a href="user_dashboard.php"  class="<?= $user_active_page === 'dashboard'  ? 'active' : '' ?>">📊 Dashboard</a>
    <a href="user_violations.php" class="<?= $user_active_page === 'violations' ? 'active' : '' ?>">📋 My Violations</a>
    <a href="user_payments.php"   class="<?= $user_active_page === 'payments'   ? 'active' : '' ?>">💳 Payment History</a>
    <a href="user_profile.php"    class="<?= $user_active_page === 'profile'    ? 'active' : '' ?>">⚙ My Profile</a>
    <a href="search_vehicle.php"  style="margin-left:auto;">🔍 Public Search</a>
</nav>
