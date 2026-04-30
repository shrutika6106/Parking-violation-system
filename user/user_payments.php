<?php
// ============================================
// user_payments.php  –  User Payment History
// ============================================

require_once 'user_auth_check.php';

$user_active_page = 'payments';
$page_title       = 'Payment History';
$vehicle_number   = $_SESSION['user_vehicle_number'];

// Get vehicle_id
$v = mysqli_prepare($conn, "SELECT vehicle_id FROM vehicles WHERE vehicle_number = ?");
mysqli_stmt_bind_param($v, 's', $vehicle_number);
mysqli_stmt_execute($v);
$vrow = mysqli_fetch_assoc(mysqli_stmt_get_result($v));
mysqli_stmt_close($v);
$vid = $vrow['vehicle_id'] ?? 0;

// All payments for this vehicle
$payments = mysqli_query($conn,
    "SELECT p.*, v.violation_type, v.fine_amount, v.violation_date, v.location
     FROM payments p
     JOIN violations v ON p.violation_id = v.violation_id
     WHERE v.vehicle_id = $vid
     ORDER BY p.payment_date DESC"
);

// Totals
$totals = mysqli_query($conn,
    "SELECT SUM(p.amount_paid) AS total_paid, COUNT(p.payment_id) AS count
     FROM payments p
     JOIN violations v ON p.violation_id = v.violation_id
     WHERE v.vehicle_id = $vid"
);
$t = mysqli_fetch_assoc($totals);
$total_paid  = $t['total_paid'] ?? 0;
$total_count = $t['count'] ?? 0;

include 'user_header.php';
?>

<div class="page-wrapper">
    <h1 class="page-title">💳 Payment History</h1>

    <!-- Summary -->
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:26px;">
        <div class="stat-card green">
            <div class="stat-value">₹<?= number_format($total_paid, 0) ?></div>
            <div class="stat-label">Total Paid</div>
            <div class="stat-icon">💰</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= $total_count ?></div>
            <div class="stat-label">Payments Made</div>
            <div class="stat-icon">🧾</div>
        </div>
    </div>

    <!-- Payments Table -->
    <div class="card" style="padding:0;">
        <?php if (mysqli_num_rows($payments) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Receipt #</th>
                        <th>Violation</th>
                        <th>Violation Date</th>
                        <th>Location</th>
                        <th>Fine</th>
                        <th>Paid</th>
                        <th>Paid On</th>
                        <th>Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($p = mysqli_fetch_assoc($payments)): ?>
                    <tr>
                        <td>
                            <span style="font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--user-accent);">
                                #<?= str_pad($p['payment_id'], 5, '0', STR_PAD_LEFT) ?>
                            </span>
                        </td>
                        <td><strong><?= htmlspecialchars($p['violation_type']) ?></strong></td>
                        <td><?= date('d M Y', strtotime($p['violation_date'])) ?></td>
                        <td style="font-size:12px;color:var(--text-sub);max-width:140px;">
                            <?= htmlspecialchars($p['location']) ?>
                        </td>
                        <td style="color:var(--text-sub);">₹<?= number_format($p['fine_amount'], 0) ?></td>
                        <td style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:16px;color:var(--green);">
                            ₹<?= number_format($p['amount_paid'], 0) ?>
                        </td>
                        <td><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
                        <td>
                            <span style="background:var(--bg-input);padding:3px 9px;border-radius:4px;font-size:12px;">
                                <?= htmlspecialchars($p['payment_method']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon">🧾</div>
                <p>No payments recorded yet for your vehicle.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
