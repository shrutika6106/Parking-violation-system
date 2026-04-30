<?php
// ============================================
// user_login.php  –  User Login & Registration
// ============================================

require_once 'db.php';

$login_error = '';
$reg_error   = '';
$reg_success = '';

// If already logged in as user → dashboard
if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
    header('Location: user_dashboard.php');
    exit;
}

// ── LOGIN ────────────────────────────────────
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $login_error = 'Please enter your email and password.';
    } else {
        $hashed = hash('sha256', $password);
        $sql    = "SELECT * FROM users WHERE email = ? AND password = ?";
        $stmt   = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $email, $hashed);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user) {
            $_SESSION['user_logged_in']      = true;
            $_SESSION['user_id']             = $user['user_id'];
            $_SESSION['user_name']           = $user['full_name'];
            $_SESSION['user_email']          = $user['email'];
            $_SESSION['user_vehicle_number'] = $user['vehicle_number'];
            header('Location: user_dashboard.php');
            exit;
        } else {
            $login_error = 'Invalid email or password. Please try again.';
        }
    }
}

// ── REGISTER ─────────────────────────────────
if (isset($_POST['action']) && $_POST['action'] === 'register') {
    $full_name      = trim($_POST['full_name']      ?? '');
    $email          = trim($_POST['reg_email']      ?? '');
    $password       = trim($_POST['reg_password']   ?? '');
    $confirm        = trim($_POST['confirm_password']?? '');
    $vehicle_number = strtoupper(trim($_POST['vehicle_number'] ?? ''));
    $contact        = trim($_POST['contact']        ?? '');

    // Basic validation
    if (empty($full_name) || empty($email) || empty($password) || empty($vehicle_number) || empty($contact)) {
        $reg_error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $reg_error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm) {
        $reg_error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $reg_error = 'Password must be at least 6 characters.';
    } elseif (!preg_match('/^[0-9]{10}$/', $contact)) {
        $reg_error = 'Contact must be a 10-digit number.';
    } else {
        // Check vehicle number exists in vehicles table
        $v_check = mysqli_prepare($conn, "SELECT vehicle_id FROM vehicles WHERE vehicle_number = ?");
        mysqli_stmt_bind_param($v_check, 's', $vehicle_number);
        mysqli_stmt_execute($v_check);
        mysqli_stmt_store_result($v_check);
        $vehicle_exists = mysqli_stmt_num_rows($v_check) > 0;
        mysqli_stmt_close($v_check);

        if (!$vehicle_exists) {
            $reg_error = "Vehicle number <strong>{$vehicle_number}</strong> is not registered in the system. Contact admin.";
        } else {
            // Check if email already registered
            $e_check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
            mysqli_stmt_bind_param($e_check, 's', $email);
            mysqli_stmt_execute($e_check);
            mysqli_stmt_store_result($e_check);
            $email_taken = mysqli_stmt_num_rows($e_check) > 0;
            mysqli_stmt_close($e_check);

            if ($email_taken) {
                $reg_error = 'This email is already registered. Please log in.';
            } else {
                // Insert new user
                $hashed_pw = hash('sha256', $password);
                $ins = mysqli_prepare($conn,
                    "INSERT INTO users (full_name, email, password, vehicle_number, contact)
                     VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($ins, 'sssss', $full_name, $email, $hashed_pw, $vehicle_number, $contact);

                if (mysqli_stmt_execute($ins)) {
                    $reg_success = "Account created! You can now <a href='#login-tab' onclick='showTab(\"login\")'>log in</a>.";
                } else {
                    $reg_error = 'Registration failed: ' . mysqli_error($conn);
                }
                mysqli_stmt_close($ins);
            }
        }
    }
}

// Decide which tab to show on load
$active_tab = ($reg_error || $reg_success) ? 'register' : 'login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login – PVMS</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Tab switcher */
        .tab-bar {
            display: flex;
            background: var(--bg-input);
            border-radius: 8px;
            padding: 4px;
            margin-bottom: 26px;
            gap: 4px;
        }
        .tab-btn {
            flex: 1;
            padding: 9px;
            border: none;
            background: transparent;
            color: var(--text-sub);
            font-family: 'Exo 2', sans-serif;
            font-size: 14px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .tab-btn.active {
            background: var(--accent);
            color: #fff;
        }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; }

        /* strength bar */
        .strength-bar {
            height: 4px;
            border-radius: 4px;
            background: var(--border);
            margin-top: 6px;
            overflow: hidden;
        }
        .strength-fill {
            height: 100%;
            border-radius: 4px;
            width: 0%;
            transition: width 0.3s, background 0.3s;
        }
    </style>
</head>
<body>
<div class="login-page">
    <div class="login-box" style="max-width:440px;">

        <!-- Logo -->
        <div class="login-logo">
            <div style="font-size:40px;margin-bottom:8px;">🚗</div>
            <h1>Vehicle Owner Portal</h1>
            <p>Parking Violation Management System</p>
        </div>

        <!-- Tab Bar -->
        <div class="tab-bar">
            <button class="tab-btn <?= $active_tab === 'login'    ? 'active' : '' ?>"
                    onclick="showTab('login')"    id="btn-login">🔐 Login</button>
            <button class="tab-btn <?= $active_tab === 'register' ? 'active' : '' ?>"
                    onclick="showTab('register')" id="btn-register">📝 Register</button>
        </div>

        <!-- ═══════════════ LOGIN PANE ═══════════════ -->
        <div class="tab-pane <?= $active_tab === 'login' ? 'active' : '' ?>" id="pane-login">

            <?php if ($login_error): ?>
                <div class="alert alert-error">⚠ <?= $login_error ?></div>
            <?php endif; ?>

            <form method="POST" action="user_login.php">
                <input type="hidden" name="action" value="login">

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="email">Email Address</label>
                    <input type="text" id="email" name="email"
                           placeholder="your@email.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           autofocus required>
                </div>

                <div class="form-group" style="margin-bottom:6px;">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           placeholder="Enter your password" required>
                </div>

                <button type="submit" class="btn btn-primary"
                        style="width:100%;justify-content:center;padding:12px;margin-top:18px;font-size:15px;">
                    🔐 Login to My Account
                </button>
            </form>

            <!-- Demo hint -->
            <div style="margin-top:16px;background:var(--bg-input);border-radius:6px;padding:11px 14px;font-size:12px;color:var(--text-muted);">
                <strong style="color:var(--text-sub);">Demo account:</strong><br>
                Email: <code style="color:var(--accent);">rahul@example.com</code> &nbsp;
                Pass: <code style="color:var(--accent);">user123</code>
            </div>
        </div>

        <!-- ═══════════════ REGISTER PANE ═══════════════ -->
        <div class="tab-pane <?= $active_tab === 'register' ? 'active' : '' ?>" id="pane-register">

            <?php if ($reg_success): ?>
                <div class="alert alert-success">✅ <?= $reg_success ?></div>
            <?php endif; ?>
            <?php if ($reg_error): ?>
                <div class="alert alert-error">⚠ <?= $reg_error ?></div>
            <?php endif; ?>

            <form method="POST" action="user_login.php">
                <input type="hidden" name="action" value="register">

                <div class="form-group" style="margin-bottom:13px;">
                    <label>Full Name *</label>
                    <input type="text" name="full_name"
                           placeholder="e.g. Priya Patil"
                           value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                </div>

                <div class="form-group" style="margin-bottom:13px;">
                    <label>Email Address *</label>
                    <input type="text" name="reg_email"
                           placeholder="your@email.com"
                           value="<?= htmlspecialchars($_POST['reg_email'] ?? '') ?>" required>
                </div>

                <div class="form-group" style="margin-bottom:13px;">
                    <label>Vehicle Number * <span style="font-size:11px;color:var(--text-muted);">(must be registered by admin)</span></label>
                    <input type="text" name="vehicle_number"
                           placeholder="e.g. MH04AB1234"
                           style="text-transform:uppercase;"
                           value="<?= htmlspecialchars($_POST['vehicle_number'] ?? '') ?>"
                           oninput="this.value=this.value.toUpperCase()" required>
                </div>

                <div class="form-group" style="margin-bottom:13px;">
                    <label>Contact Number *</label>
                    <input type="text" name="contact"
                           placeholder="10-digit mobile number"
                           maxlength="10"
                           value="<?= htmlspecialchars($_POST['contact'] ?? '') ?>" required>
                </div>

                <div class="form-group" style="margin-bottom:4px;">
                    <label>Password * <span style="font-size:11px;color:var(--text-muted);">(min 6 chars)</span></label>
                    <input type="password" name="reg_password" id="reg_password"
                           placeholder="Create a strong password"
                           oninput="checkStrength(this.value)" required>
                    <div class="strength-bar"><div class="strength-fill" id="str-fill"></div></div>
                    <div id="str-label" style="font-size:11px;color:var(--text-muted);margin-top:3px;"></div>
                </div>

                <div class="form-group" style="margin-bottom:13px;">
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm_password"
                           placeholder="Re-enter password" required>
                </div>

                <button type="submit" class="btn btn-primary"
                        style="width:100%;justify-content:center;padding:12px;margin-top:6px;font-size:15px;">
                    📝 Create My Account
                </button>
            </form>
        </div>

        <hr>
        <div style="text-align:center;font-size:13px;color:var(--text-sub);">
            Admin?  <a href="login.php">→ Go to Admin Login</a>
            &nbsp;|&nbsp;
            <a href="search_vehicle.php">🔍 Public Search</a>
        </div>
    </div>
</div>

<script>
// Tab switching
function showTab(tab) {
    document.getElementById('pane-login').classList.toggle('active', tab === 'login');
    document.getElementById('pane-register').classList.toggle('active', tab === 'register');
    document.getElementById('btn-login').classList.toggle('active', tab === 'login');
    document.getElementById('btn-register').classList.toggle('active', tab === 'register');
}

// Password strength meter
function checkStrength(val) {
    const fill  = document.getElementById('str-fill');
    const label = document.getElementById('str-label');
    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const levels = [
        { pct: '0%',   color: 'transparent',  text: '' },
        { pct: '25%',  color: '#ff3b3b',       text: 'Weak' },
        { pct: '50%',  color: '#ffc107',       text: 'Fair' },
        { pct: '75%',  color: '#17c3b2',       text: 'Good' },
        { pct: '100%', color: '#00c896',       text: 'Strong ✓' },
    ];
    const lvl = levels[Math.min(score, 4)];
    fill.style.width      = lvl.pct;
    fill.style.background = lvl.color;
    label.textContent     = lvl.text;
    label.style.color     = lvl.color;
}
</script>
</body>
</html>
