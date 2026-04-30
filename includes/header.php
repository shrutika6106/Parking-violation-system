<?php
// ============================================
// header.php - Reusable Admin Header & Nav
// ============================================

// $active_page should be set before including this file
$active_page = $active_page ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'Admin Panel') ?> – PVMS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Site Header -->
<header class="site-header">
    <div class="logo">
        🚔 <span>PVMS</span>
    </div>
    <div class="header-right">
        <span class="badge-admin">👤 <?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?></span>
        <a href="logout.php" class="logout-link">Logout →</a>
    </div>
</header>

<!-- Navigation Menu -->
<nav class="site-nav">
    <a href="dashboard.php"      class="<?= $active_page === 'dashboard'      ? 'active' : '' ?>">📊 Dashboard</a>
    <a href="add_vehicle.php"    class="<?= $active_page === 'add_vehicle'    ? 'active' : '' ?>">🚗 Add Vehicle</a>
    <a href="add_violation.php"  class="<?= $active_page === 'add_violation'  ? 'active' : '' ?>">📋 Record Violation</a>
    <a href="view_violations.php" class="<?= $active_page === 'view_violations' ? 'active' : '' ?>">📂 All Violations</a>
    <a href="payment.php"        class="<?= $active_page === 'payment'        ? 'active' : '' ?>">💳 Payments</a>
    <a href="search_vehicle.php" class="<?= $active_page === 'search'         ? 'active' : '' ?>">🔍 Search Vehicle</a>
</nav>
