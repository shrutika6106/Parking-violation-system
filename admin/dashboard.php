<?php
// ============================================
// dashboard.php - Admin Dashboard
// ============================================

require_once 'auth_check.php';

$active_page = 'dashboard';
$page_title  = 'Dashboard';

// --- Fetch Statistics ---

// Total vehicles registered
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM vehicles");
$total_vehicles = mysqli_fetch_assoc($res)['total'];

// Total violations recorded
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM violations");
$total_violations = mysqli_fetch_assoc($res)['total'];

// Total unpaid violations
$res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM violations WHERE status = 'Unpaid'");
$unpaid_count = mysqli_fetch_assoc($res)['total'];

// Total fine amount collected (paid)
$res = mysqli_query($conn, "SELECT SUM(fine_amount) AS total FROM violations WHERE status = 'Paid'");
$collected = mysqli_fetch_assoc($res)['total'] ?? 0;

// Total pending fine amount
$res = mysqli_query($conn, "SELECT SUM(fine_amount) AS total FROM violations WHERE status = 'Unpaid'");
$pending = mysqli_fetch_assoc($res)['total'] ?? 0;

// Fetch last 5 violations for recent activity
$recent_sql = "
    SELECT v.violation_id, vh.owner_name, vh.vehicle_number,
           v.violation_type, v.violation_date, v.fine_amount, v.status
    FROM violations v
    JOIN vehicles vh ON v.vehicle_id = vh.vehicle_id
    ORDER BY v.created_at DESC
    LIMIT 5
";
$recent_result = mysqli_query($conn, $recent_sql);

include 'header.php';
?>

<div class="page-wrapper">
    <h1 class="page-title">📊 Dashboard</h1>

    <!-- Statistics Cards -->
    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-value"><?= $total_vehicles ?></div>
            <div class="stat-label">Vehicles Registered</div>
            <div class="stat-icon">🚗</div>
        </div>

        <div class="stat-card">
            <div class="stat-value"><?= $total_violations ?></div>
            <div class="stat-label">Total Violations</div>
            <div class="stat-icon">📋</div>
        </div>

        <div class="stat-card red">
            <div class="stat-value"><?= $unpaid_count ?></div>
            <div class="stat-label">Unpaid Violations</div>
            <div class="stat-icon">⚠</div>
        </div>

        <div class="stat-card green">
            <div class="stat-value">₹<?= number_format($collected, 0) ?></div>
            <div class="stat-label">Amount Collected</div>
            <div class="stat-icon">💰</div>
        </div>

        <div class="stat-card yellow">
            <div class="stat-value">₹<?= number_format($pending, 0) ?></div>
            <div class="stat-label">Pending Amount</div>
            <div class="stat-icon">⏳</div>
        </div>

    </div>

    <!-- Quick Actions -->
    <div class="card">
        <div class="card-title">⚡ Quick Actions</div>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="add_vehicle.php"    class="btn btn-primary">🚗 Add New Vehicle</a>
            <a href="add_violation.php"  class="btn btn-primary">📋 Record Violation</a>
            <a href="view_violations.php" class="btn btn-ghost">📂 View All Violations</a>
            <a href="payment.php"        class="btn btn-ghost">💳 Payment History</a>
        </div>
    </div>

    <!-- Recent Violations Table -->
    <div class="card">
        <div class="card-title">🕐 Recent Violations</div>

        <?php if (mysqli_num_rows($recent_result) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Owner</th>
                        <th>Vehicle No.</th>
                        <th>Violation</th>
                        <th>Date</th>
                        <th>Fine</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($recent_result)): ?>
                    <tr>
                        <td><?= $row['violation_id'] ?></td>
                        <td><?= htmlspecialchars($row['owner_name']) ?></td>
                        <td><strong><?= htmlspecialchars($row['vehicle_number']) ?></strong></td>
                        <td><?= htmlspecialchars($row['violation_type']) ?></td>
                        <td><?= date('d M Y', strtotime($row['violation_date'])) ?></td>
                        <td class="fine-amount">₹<?= number_format($row['fine_amount'], 0) ?></td>
                        <td>
                            <span class="badge <?= $row['status'] === 'Paid' ? 'badge-paid' : 'badge-unpaid' ?>">
                                <?= $row['status'] ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px;">
            <a href="view_violations.php" class="btn btn-ghost btn-sm">View All →</a>
        </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon">📋</div>
                <p>No violations recorded yet. <a href="add_violation.php">Record first violation</a></p>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php include 'footer.php'; ?>
