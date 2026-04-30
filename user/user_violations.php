<?php
// ============================================
// user_violations.php  –  User's Violations
// ============================================

require_once 'user_auth_check.php';

$user_active_page = 'violations';
$page_title       = 'My Violations';
$vehicle_number   = $_SESSION['user_vehicle_number'];

// Get vehicle_id
$v = mysqli_prepare($conn, "SELECT vehicle_id FROM vehicles WHERE vehicle_number = ?");
mysqli_stmt_bind_param($v, 's', $vehicle_number);
mysqli_stmt_execute($v);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($v));
mysqli_stmt_close($v);
$vid = $row['vehicle_id'] ?? 0;

// Filter
$filter = $_GET['filter'] ?? 'All';
$where  = "WHERE vehicle_id = $vid";
if ($filter === 'Paid')   $where .= " AND status = 'Paid'";
if ($filter === 'Unpaid') $where .= " AND status = 'Unpaid'";

$result = mysqli_query($conn, "SELECT * FROM violations $where ORDER BY violation_date DESC");

// Summary counts
$r = mysqli_query($conn, "SELECT status, COUNT(*) AS c, SUM(fine_amount) AS s FROM violations WHERE vehicle_id=$vid GROUP BY status");
$summary = ['Paid' => ['c' => 0, 's' => 0], 'Unpaid' => ['c' => 0, 's' => 0]];
while ($row = mysqli_fetch_assoc($r)) $summary[$row['status']] = ['c' => $row['c'], 's' => $row['s']];

include 'user_header.php';
?>

<div class="page-wrapper">
    <h1 class="page-title">📋 My Violations</h1>

    <!-- Summary Cards -->
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:22px;">
        <div class="stat-card red">
            <div class="stat-value"><?= $summary['Unpaid']['c'] ?></div>
            <div class="stat-label">Unpaid Violations</div>
        </div>
        <div class="stat-card red">
            <div class="stat-value">₹<?= number_format($summary['Unpaid']['s'], 0) ?></div>
            <div class="stat-label">Amount Due</div>
        </div>
        <div class="stat-card green">
            <div class="stat-value"><?= $summary['Paid']['c'] ?></div>
            <div class="stat-label">Paid Violations</div>
        </div>
        <div class="stat-card green">
            <div class="stat-value">₹<?= number_format($summary['Paid']['s'], 0) ?></div>
            <div class="stat-label">Amount Paid</div>
        </div>
    </div>

    <!-- Filter Buttons -->
    <div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;align-items:center;">
        <span style="font-size:13px;color:var(--text-sub);">Show:</span>
        <a href="?filter=All"    class="btn btn-sm <?= $filter==='All'    ? 'btn-primary' : 'btn-ghost' ?>">All</a>
        <a href="?filter=Unpaid" class="btn btn-sm <?= $filter==='Unpaid' ? 'btn-danger'  : 'btn-ghost' ?>">⚠ Unpaid</a>
        <a href="?filter=Paid"   class="btn btn-sm <?= $filter==='Paid'   ? 'btn-success' : 'btn-ghost' ?>">✅ Paid</a>
    </div>

    <!-- Table -->
    <div class="card" style="padding:0;">
        <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Violation Type</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Fine Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $row['violation_id'] ?></td>
                        <td><strong><?= htmlspecialchars($row['violation_type']) ?></strong></td>
                        <td><?= date('d M Y', strtotime($row['violation_date'])) ?></td>
                        <td style="font-size:13px;color:var(--text-sub);">
                            <?= htmlspecialchars($row['location']) ?>
                        </td>
                        <td class="fine-amount">₹<?= number_format($row['fine_amount'], 0) ?></td>
                        <td>
                            <span class="badge <?= $row['status']==='Paid' ? 'badge-paid' : 'badge-unpaid' ?>">
                                <?= $row['status'] ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon"><?= $filter === 'All' ? '🎉' : '🔍' ?></div>
                <p><?= $filter === 'All' ? 'No violations on record. Great driving!' : "No {$filter} violations found." ?></p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Info Note -->
    <?php if ($summary['Unpaid']['c'] > 0): ?>
    <div class="alert alert-error" style="margin-top:20px;">
        ⚠ You have <strong><?= $summary['Unpaid']['c'] ?> unpaid violation(s)</strong> totalling
        <strong>₹<?= number_format($summary['Unpaid']['s'], 0) ?></strong>.
        Please visit your nearest traffic police station or pay online to clear your dues.
    </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
