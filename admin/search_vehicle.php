<?php
// ============================================
// search_vehicle.php - Public Vehicle Search
// Anyone can search for violation history
// ============================================

require_once 'db.php';

$searched     = false;
$vehicle      = null;
$violations   = [];
$search_query = '';

// Handle search form
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['q'])) {

    $search_query = strtoupper(trim($_POST['vehicle_number'] ?? $_GET['q'] ?? ''));
    $searched = true;

    if (!empty($search_query)) {
        // Find the vehicle by its number
        $sql  = "SELECT * FROM vehicles WHERE vehicle_number = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $search_query);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $vehicle = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        // If vehicle found, get its violations
        if ($vehicle) {
            $v_sql  = "SELECT * FROM violations WHERE vehicle_id = ? ORDER BY violation_date DESC";
            $v_stmt = mysqli_prepare($conn, $v_sql);
            mysqli_stmt_bind_param($v_stmt, 'i', $vehicle['vehicle_id']);
            mysqli_stmt_execute($v_stmt);
            $v_res  = mysqli_stmt_get_result($v_stmt);
            while ($row = mysqli_fetch_assoc($v_res)) {
                $violations[] = $row;
            }
            mysqli_stmt_close($v_stmt);
        }
    }
}

// Calculate summary stats for found vehicle
$total_fine   = array_sum(array_column($violations, 'fine_amount'));
$unpaid_fine  = array_sum(array_map(fn($v) => $v['status'] === 'Unpaid' ? $v['fine_amount'] : 0, $violations));
$paid_fine    = $total_fine - $unpaid_fine;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Vehicle Violations – PVMS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Public Header -->
<header class="public-header">
    <div class="logo" style="font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;color:var(--accent);display:flex;align-items:center;gap:8px;">
        🚔 <span style="color:var(--text-main);">PVMS</span>
    </div>
    <div style="display:flex;gap:14px;align-items:center;">
        <span style="font-size:13px;color:var(--text-sub);">Parking Violation Management System</span>
        <a href="login.php" class="btn btn-ghost btn-sm">Admin Login →</a>
    </div>
</header>

<div class="page-wrapper" style="max-width:860px;">

    <!-- Page Hero -->
    <div style="text-align:center;padding:40px 20px 30px;">
        <div style="font-size:52px;margin-bottom:12px;">🔍</div>
        <h1 style="font-family:'Rajdhani',sans-serif;font-size:32px;font-weight:700;color:var(--text-main);margin-bottom:8px;">
            Check Vehicle Violations
        </h1>
        <p style="color:var(--text-sub);font-size:15px;">
            Enter your vehicle number to view pending fines and violation history.
        </p>
    </div>

    <!-- Search Form -->
    <div class="card">
        <form method="POST" action="search_vehicle.php">
            <div class="search-box">
                <input type="text"
                       name="vehicle_number"
                       id="vehicle_number"
                       placeholder="Enter vehicle number (e.g. MH04AB1234)"
                       value="<?= htmlspecialchars($search_query) ?>"
                       style="text-transform:uppercase;font-size:16px;letter-spacing:1px;"
                       autofocus required>
                <button type="submit" class="btn btn-primary" style="padding:10px 28px;">🔍 Search</button>
            </div>
        </form>
    </div>

    <?php if ($searched): ?>

        <?php if (!$vehicle): ?>
            <!-- Vehicle Not Found -->
            <div class="alert alert-error" style="font-size:15px;">
                ⚠ No vehicle found with number <strong><?= htmlspecialchars($search_query) ?></strong>.
                Please check and try again.
            </div>

        <?php else: ?>

            <!-- Vehicle Info Card -->
            <div class="card">
                <div class="card-title">🚗 Vehicle Information</div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:20px;">
                    <div>
                        <div style="font-size:11px;color:var(--text-sub);text-transform:uppercase;margin-bottom:4px;">Owner Name</div>
                        <div style="font-size:17px;font-weight:600;"><?= htmlspecialchars($vehicle['owner_name']) ?></div>
                    </div>
                    <div>
                        <div style="font-size:11px;color:var(--text-sub);text-transform:uppercase;margin-bottom:4px;">Vehicle Number</div>
                        <div style="font-size:17px;font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);">
                            <?= htmlspecialchars($vehicle['vehicle_number']) ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size:11px;color:var(--text-sub);text-transform:uppercase;margin-bottom:4px;">Vehicle Type</div>
                        <div style="font-size:17px;font-weight:600;"><?= htmlspecialchars($vehicle['vehicle_type']) ?></div>
                    </div>
                    <div>
                        <div style="font-size:11px;color:var(--text-sub);text-transform:uppercase;margin-bottom:4px;">Contact</div>
                        <div style="font-size:17px;font-weight:600;"><?= htmlspecialchars($vehicle['contact']) ?></div>
                    </div>
                </div>

                <!-- Fine Summary -->
                <?php if (count($violations) > 0): ?>
                <hr>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:4px;">
                    <div style="text-align:center;background:var(--bg-input);border-radius:8px;padding:14px;">
                        <div style="font-size:11px;color:var(--text-sub);text-transform:uppercase;margin-bottom:6px;">Total Fine</div>
                        <div style="font-family:'Rajdhani',sans-serif;font-size:24px;font-weight:700;color:var(--text-main);">₹<?= number_format($total_fine, 0) ?></div>
                    </div>
                    <div style="text-align:center;background:var(--red-dim);border:1px solid var(--red);border-radius:8px;padding:14px;">
                        <div style="font-size:11px;color:var(--red);text-transform:uppercase;margin-bottom:6px;">Pending</div>
                        <div style="font-family:'Rajdhani',sans-serif;font-size:24px;font-weight:700;color:var(--red);">₹<?= number_format($unpaid_fine, 0) ?></div>
                    </div>
                    <div style="text-align:center;background:var(--green-dim);border:1px solid var(--green);border-radius:8px;padding:14px;">
                        <div style="font-size:11px;color:var(--green);text-transform:uppercase;margin-bottom:6px;">Paid</div>
                        <div style="font-family:'Rajdhani',sans-serif;font-size:24px;font-weight:700;color:var(--green);">₹<?= number_format($paid_fine, 0) ?></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Violations Table -->
            <div class="card" style="padding:0;">
                <div style="padding:20px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
                    <div class="card-title" style="margin-bottom:0;">📋 Violation History (<?= count($violations) ?>)</div>
                </div>

                <?php if (count($violations) > 0): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Violation</th>
                                <th>Date</th>
                                <th>Location</th>
                                <th>Fine Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($violations as $v): ?>
                            <tr>
                                <td><?= $v['violation_id'] ?></td>
                                <td><strong><?= htmlspecialchars($v['violation_type']) ?></strong></td>
                                <td><?= date('d M Y', strtotime($v['violation_date'])) ?></td>
                                <td style="font-size:13px;color:var(--text-sub);"><?= htmlspecialchars($v['location']) ?></td>
                                <td class="fine-amount">₹<?= number_format($v['fine_amount'], 0) ?></td>
                                <td>
                                    <span class="badge <?= $v['status'] === 'Paid' ? 'badge-paid' : 'badge-unpaid' ?>">
                                        <?= $v['status'] ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($unpaid_fine > 0): ?>
                <div style="padding:16px 24px;background:var(--red-dim);border-top:1px solid var(--border);">
                    <span style="color:var(--red);font-size:14px;">
                        ⚠ You have <strong>₹<?= number_format($unpaid_fine, 0) ?></strong> in unpaid fines.
                        Please visit your nearest traffic police station to clear dues.
                    </span>
                </div>
                <?php else: ?>
                <div style="padding:16px 24px;background:var(--green-dim);border-top:1px solid var(--border);">
                    <span style="color:var(--green);font-size:14px;">
                        ✅ All fines have been paid. Your record is clear!
                    </span>
                </div>
                <?php endif; ?>

                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">✅</div>
                        <p>No violations found for this vehicle. Clean record!</p>
                    </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>
    <?php endif; ?>

    <!-- Footer -->
    <div style="text-align:center;padding:24px;font-size:12px;color:var(--text-muted);">
        PVMS – Parking Violation Management System &nbsp;|&nbsp;
        For queries, contact your nearest traffic office.
    </div>

</div>

<!-- Auto-uppercase vehicle number input -->
<script>
document.getElementById('vehicle_number').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});
</script>

</body>
</html>
