<?php
// ============================================
// user_profile.php  –  User Profile & Settings
// ============================================

require_once 'user_auth_check.php';

$user_active_page = 'profile';
$page_title       = 'My Profile';
$user_id          = $_SESSION['user_id'];

$success = '';
$error   = '';

// Fetch current user data
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// ── Handle Profile Update ─────────────────────
if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $full_name = trim($_POST['full_name'] ?? '');
    $contact   = trim($_POST['contact']   ?? '');

    if (empty($full_name) || empty($contact)) {
        $error = 'Name and contact cannot be empty.';
    } elseif (!preg_match('/^[0-9]{10}$/', $contact)) {
        $error = 'Contact must be exactly 10 digits.';
    } else {
        $upd = mysqli_prepare($conn, "UPDATE users SET full_name=?, contact=? WHERE user_id=?");
        mysqli_stmt_bind_param($upd, 'ssi', $full_name, $contact, $user_id);
        if (mysqli_stmt_execute($upd)) {
            $_SESSION['user_name'] = $full_name;
            $success = 'Profile updated successfully!';
            $user['full_name'] = $full_name;
            $user['contact']   = $contact;
        } else {
            $error = 'Update failed: ' . mysqli_error($conn);
        }
        mysqli_stmt_close($upd);
    }
}

// ── Handle Password Change ────────────────────
$pw_success = '';
$pw_error   = '';

if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $old_pw  = trim($_POST['old_password']     ?? '');
    $new_pw  = trim($_POST['new_password']     ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    if (empty($old_pw) || empty($new_pw) || empty($confirm)) {
        $pw_error = 'All password fields are required.';
    } elseif (hash('sha256', $old_pw) !== $user['password']) {
        $pw_error = 'Current password is incorrect.';
    } elseif ($new_pw !== $confirm) {
        $pw_error = 'New passwords do not match.';
    } elseif (strlen($new_pw) < 6) {
        $pw_error = 'New password must be at least 6 characters.';
    } else {
        $hashed = hash('sha256', $new_pw);
        $upd = mysqli_prepare($conn, "UPDATE users SET password=? WHERE user_id=?");
        mysqli_stmt_bind_param($upd, 'si', $hashed, $user_id);
        if (mysqli_stmt_execute($upd)) {
            $pw_success = 'Password changed successfully!';
            $user['password'] = $hashed;
        } else {
            $pw_error = 'Failed: ' . mysqli_error($conn);
        }
        mysqli_stmt_close($upd);
    }
}

include 'user_header.php';
?>

<div class="page-wrapper">
    <h1 class="page-title">⚙ My Profile</h1>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;align-items:start;">

        <!-- Profile Update Form -->
        <div class="card">
            <div class="card-title" style="color:#17c3b2;">👤 Personal Information</div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="user_profile.php">
                <input type="hidden" name="action" value="update_profile">

                <div class="form-group" style="margin-bottom:14px;">
                    <label>Full Name *</label>
                    <input type="text" name="full_name"
                           value="<?= htmlspecialchars($user['full_name']) ?>" required>
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label>Email Address <span style="color:var(--text-muted);font-size:11px;">(cannot change)</span></label>
                    <input type="text" value="<?= htmlspecialchars($user['email']) ?>"
                           readonly style="opacity:0.5;cursor:not-allowed;">
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label>Vehicle Number <span style="color:var(--text-muted);font-size:11px;">(cannot change)</span></label>
                    <input type="text"
                           value="<?= htmlspecialchars($user['vehicle_number']) ?>"
                           readonly
                           style="opacity:0.5;cursor:not-allowed;font-family:'Rajdhani',sans-serif;font-size:16px;font-weight:700;color:#17c3b2;">
                </div>

                <div class="form-group" style="margin-bottom:18px;">
                    <label>Contact Number *</label>
                    <input type="text" name="contact" maxlength="10"
                           value="<?= htmlspecialchars($user['contact']) ?>" required>
                </div>

                <button type="submit" class="btn btn-primary">💾 Save Changes</button>
            </form>
        </div>

        <!-- Change Password Form -->
        <div class="card">
            <div class="card-title" style="color:#17c3b2;">🔐 Change Password</div>

            <?php if ($pw_success): ?>
                <div class="alert alert-success">✅ <?= htmlspecialchars($pw_success) ?></div>
            <?php endif; ?>
            <?php if ($pw_error): ?>
                <div class="alert alert-error">⚠ <?= htmlspecialchars($pw_error) ?></div>
            <?php endif; ?>

            <form method="POST" action="user_profile.php">
                <input type="hidden" name="action" value="change_password">

                <div class="form-group" style="margin-bottom:14px;">
                    <label>Current Password *</label>
                    <input type="password" name="old_password"
                           placeholder="Enter current password" required>
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label>New Password * <span style="font-size:11px;color:var(--text-muted);">(min 6 chars)</span></label>
                    <input type="password" name="new_password"
                           placeholder="Enter new password"
                           oninput="checkStr(this.value)" required>
                    <div class="strength-bar" style="height:4px;border-radius:4px;background:var(--border);margin-top:6px;overflow:hidden;">
                        <div id="sf" style="height:100%;border-radius:4px;width:0%;transition:width 0.3s,background 0.3s;"></div>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:18px;">
                    <label>Confirm New Password *</label>
                    <input type="password" name="confirm_password"
                           placeholder="Re-enter new password" required>
                </div>

                <button type="submit" class="btn btn-primary">🔐 Change Password</button>
            </form>
        </div>

    </div>

    <!-- Account Info Card -->
    <div class="card" style="margin-top:4px;">
        <div class="card-title" style="color:#17c3b2;">ℹ Account Info</div>
        <div style="display:flex;gap:40px;flex-wrap:wrap;">
            <div>
                <div style="font-size:11px;color:var(--text-sub);text-transform:uppercase;margin-bottom:4px;">Member Since</div>
                <div style="font-weight:600;"><?= date('d M Y', strtotime($user['created_at'])) ?></div>
            </div>
            <div>
                <div style="font-size:11px;color:var(--text-sub);text-transform:uppercase;margin-bottom:4px;">User ID</div>
                <div style="font-weight:600;">#<?= str_pad($user['user_id'], 5, '0', STR_PAD_LEFT) ?></div>
            </div>
            <div>
                <div style="font-size:11px;color:var(--text-sub);text-transform:uppercase;margin-bottom:4px;">Linked Vehicle</div>
                <div style="font-family:'Rajdhani',sans-serif;font-size:18px;font-weight:700;color:#17c3b2;">
                    <?= htmlspecialchars($user['vehicle_number']) ?>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function checkStr(val) {
    const sf = document.getElementById('sf');
    let s = 0;
    if (val.length >= 6)  s++;
    if (val.length >= 10) s++;
    if (/[A-Z]/.test(val)) s++;
    if (/[0-9]/.test(val)) s++;
    const cols = ['transparent','#ff3b3b','#ffc107','#17c3b2','#00c896'];
    const pcts = ['0%','25%','50%','75%','100%'];
    sf.style.width      = pcts[Math.min(s,4)];
    sf.style.background = cols[Math.min(s,4)];
}
</script>

<?php include 'footer.php'; ?>
