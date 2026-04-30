<?php
// ============================================
// view_violations.php - View & Manage Violations
// ============================================

require_once 'auth_check.php';

$active_page = 'view_violations';
$page_title  = 'All Violations';

$success = '';
$error   = '';

// Handle status toggle (Mark as Paid / Unpaid)
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $vid        = intval($_GET['id']);
    $new_status = ($_GET['toggle_status'] === 'Paid') ? 'Paid' : 'Unpaid';

    // If marking as Paid, also insert a payment record
    if ($new_status === 'Paid') {
        // Get the violation details first
        $v_res = mysqli_query($conn, "SELECT fine_amount FROM violations WHERE violation_id = $vid");
        if ($v_res && mysqli_num_rows($v_res) > 0) {
            $v_data = mysqli_fetch_assoc($v_res);
            $amount = $v_data['fine_amount'];

            // Insert into payments table
            $pay_sql = "INSERT INTO payments (violation_id, amount_paid, payment_date, payment_method)
                        VALUES ($vid, $amount, CURDATE(), 'Counter Payment')";
            mysqli_query($conn, $pay_sql);
        }
    }

    // Update violation status
    $update_sql = "UPDATE violations SET status = ? WHERE violation_id = ?";
    $stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($stmt, 'si', $new_status, $vid);
    if (mysqli_stmt_execute($stmt)) {
        $success = "Violation #$vid marked as <strong>{$new_status}</strong>.";
    } else {
        $error = 'Update failed: ' . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// Handle filter by status
$filter = $_GET['filter'] ?? 'All';
$where = '';
if ($filter === 'Paid')   $where = "WHERE v.status = 'Paid'";
if ($filter === 'Unpaid') $where = "WHERE v.status = 'Unpaid'";

// Fetch all violations with vehicle owner details
$sql = "
    SELECT v.violation_id, vh.owner_name, vh.vehicle_number, vh.vehicle_type,
           v.violation_type, v.violation_date, v.location, v.fine_amount, v.status
    FROM violations v
    JOIN vehicles vh ON v.vehicle_id = vh.vehicle_id
    $where
    ORDER BY v.violation_date DESC
";
$result = mysqli_query($conn, $sql);

include 'header.php';
?>

<div class="page-wrapper">
    <h1 class="page-title">📂 All Violations</h1>

    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error">⚠ <?= $error ?></div>
    <?php endif; ?>

    <!-- Filter Buttons -->
    <div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;align-items:center;">
        <span style="font-size:13px;color:var(--text-sub);">Filter by:</span>
        <a href="?filter=All"    class="btn btn-sm <?= $filter === 'All'    ? 'btn-primary' : 'btn-ghost' ?>">All</a>
        <a href="?filter=Unpaid" class="btn btn-sm <?= $filter === 'Unpaid' ? 'btn-danger'  : 'btn-ghost' ?>">⚠ Unpaid</a>
        <a href="?filter=Paid"   class="btn btn-sm <?= $filter === 'Paid'   ? 'btn-success' : 'btn-ghost' ?>">✅ Paid</a>
        <span style="margin-left:auto;">
            <a href="add_violation.php" class="btn btn-primary btn-sm">+ Record New</a>
        </span>
    </div>

    <!-- Violations Table -->
    <div class="card" style="padding:0;">
        <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Owner</th>
                        <th>Vehicle No.</th>
                        <th>Type</th>
                        <th>Violation</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Fine</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $row['violation_id'] ?></td>
                        <td><?= htmlspecialchars($row['owner_name']) ?></td>
                        <td><strong><?= htmlspecialchars($row['vehicle_number']) ?></strong></td>
                        <td style="color:var(--text-sub);font-size:12px;"><?= htmlspecialchars($row['vehicle_type']) ?></td>
                        <td><?= htmlspecialchars($row['violation_type']) ?></td>
                        <td><?= date('d M Y', strtotime($row['violation_date'])) ?></td>
                        <td style="font-size:12px;color:var(--text-sub);max-width:160px;">
                            <?= htmlspecialchars($row['location']) ?>
                        </td>
                        <td class="fine-amount">₹<?= number_format($row['fine_amount'], 0) ?></td>
                        <td>
                            <span class="badge <?= $row['status'] === 'Paid' ? 'badge-paid' : 'badge-unpaid' ?>">
                                <?= $row['status'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($row['status'] === 'Unpaid'): ?>
                                <!-- Mark as Paid with confirmation -->
                                <a href="?id=<?= $row['violation_id'] ?>&toggle_status=Paid&filter=<?= $filter ?>"
                                   class="btn btn-success btn-sm"
                                   onclick="return confirm('Mark violation #<?= $row['violation_id'] ?> as PAID?')">
                                   ✅ Mark Paid
                                </a>
                            <?php else: ?>
                                <a href="?id=<?= $row['violation_id'] ?>&toggle_status=Unpaid&filter=<?= $filter ?>"
                                   class="btn btn-ghost btn-sm"
                                   onclick="return confirm('Revert to UNPAID?')">
                                   ↩ Unpaid
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon">📂</div>
                <p>No violations found for this filter.<br>
                   <a href="add_violation.php">Record a violation</a> or <a href="?filter=All">view all</a>.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php include 'footer.php'; ?>
