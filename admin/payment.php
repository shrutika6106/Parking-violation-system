<?php
// ============================================
// payment.php - Payment History & Management
// ============================================

require_once 'auth_check.php';

$active_page = 'payment';
$page_title  = 'Payments';

$success = '';
$error   = '';

// Handle manual payment recording
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    $violation_id    = intval($_POST['violation_id'] ?? 0);
    $amount_paid     = floatval($_POST['amount_paid'] ?? 0);
    $payment_date    = trim($_POST['payment_date'] ?? '');
    $payment_method  = trim($_POST['payment_method'] ?? '');

    if (!$violation_id || !$amount_paid || empty($payment_date) || empty($payment_method)) {
        $error = 'All payment fields are required.';
    } else {
        // Record the payment
        $sql = "INSERT INTO payments (violation_id, amount_paid, payment_date, payment_method)
                VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'idss', $violation_id, $amount_paid, $payment_date, $payment_method);

        if (mysqli_stmt_execute($stmt)) {
            // Also update violation status to Paid
            mysqli_query($conn, "UPDATE violations SET status = 'Paid' WHERE violation_id = $violation_id");
            $success = "Payment of ₹{$amount_paid} recorded successfully!";
        } else {
            $error = 'Failed to record payment: ' . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

// Fetch all payment records with violation and vehicle info
$payments_sql = "
    SELECT p.payment_id, p.amount_paid, p.payment_date, p.payment_method,
           v.violation_id, v.violation_type, v.fine_amount,
           vh.owner_name, vh.vehicle_number
    FROM payments p
    JOIN violations v ON p.violation_id = v.violation_id
    JOIN vehicles vh  ON v.vehicle_id   = vh.vehicle_id
    ORDER BY p.payment_date DESC
";
$payments = mysqli_query($conn, $payments_sql);

// Fetch unpaid violations for the "Record Payment" form
$unpaid = mysqli_query($conn,
    "SELECT v.violation_id, v.violation_type, v.fine_amount, vh.vehicle_number, vh.owner_name
     FROM violations v
     JOIN vehicles vh ON v.vehicle_id = vh.vehicle_id
     WHERE v.status = 'Unpaid'
     ORDER BY v.violation_date DESC"
);

// Total amount collected
$total_res = mysqli_query($conn, "SELECT SUM(amount_paid) AS total FROM payments");
$total_collected = mysqli_fetch_assoc($total_res)['total'] ?? 0;

include 'header.php';
?>

<div class="page-wrapper">
    <h1 class="page-title">💳 Payment Management</h1>

    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error">⚠ <?= $error ?></div>
    <?php endif; ?>

    <!-- Stats Row -->
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));">
        <div class="stat-card green">
            <div class="stat-value">₹<?= number_format($total_collected, 0) ?></div>
            <div class="stat-label">Total Collected</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= mysqli_num_rows($payments) ?></div>
            <div class="stat-label">Total Payments</div>
        </div>
        <div class="stat-card red">
            <div class="stat-value"><?= mysqli_num_rows($unpaid) ?></div>
            <div class="stat-label">Unpaid Violations</div>
        </div>
    </div>

    <!-- Record Payment Form -->
    <?php if (mysqli_num_rows($unpaid) > 0): ?>
    <div class="card">
        <div class="card-title">➕ Record New Payment</div>
        <form method="POST" action="payment.php">
            <input type="hidden" name="record_payment" value="1">
            <div class="form-grid">

                <div class="form-group">
                    <label for="violation_id">Select Unpaid Violation *</label>
                    <select id="violation_id" name="violation_id" required onchange="fillAmount(this)">
                        <option value="">-- Choose Violation --</option>
                        <?php
                        mysqli_data_seek($unpaid, 0);
                        while ($u = mysqli_fetch_assoc($unpaid)):
                        ?>
                        <option value="<?= $u['violation_id'] ?>" data-fine="<?= $u['fine_amount'] ?>">
                            #<?= $u['violation_id'] ?> – <?= htmlspecialchars($u['vehicle_number']) ?>
                            (<?= htmlspecialchars($u['owner_name']) ?>) – <?= $u['violation_type'] ?>
                            – ₹<?= number_format($u['fine_amount'], 0) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="amount_paid">Amount Paid (₹) *</label>
                    <input type="number" id="amount_paid" name="amount_paid"
                           placeholder="Enter amount" min="1" step="0.01" required>
                </div>

                <div class="form-group">
                    <label for="payment_date">Payment Date *</label>
                    <input type="date" id="payment_date" name="payment_date"
                           value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label for="payment_method">Payment Method *</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="">-- Select Method --</option>
                        <option value="Cash">💵 Cash</option>
                        <option value="UPI">📱 UPI / QR Code</option>
                        <option value="Card">💳 Debit / Credit Card</option>
                        <option value="Online">🌐 Online Transfer</option>
                        <option value="Counter Payment">🏢 Counter Payment</option>
                    </select>
                </div>

            </div>
            <hr>
            <button type="submit" class="btn btn-success">💳 Record Payment</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Payment History Table -->
    <div class="card" style="padding:0;">
        <div style="padding:20px 24px 0;">
            <div class="card-title">📜 Payment History</div>
        </div>

        <?php
        mysqli_data_seek($payments, 0);
        if (mysqli_num_rows($payments) > 0):
        ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pay #</th>
                        <th>Violation #</th>
                        <th>Vehicle</th>
                        <th>Owner</th>
                        <th>Violation Type</th>
                        <th>Fine</th>
                        <th>Amount Paid</th>
                        <th>Date</th>
                        <th>Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($p = mysqli_fetch_assoc($payments)): ?>
                    <tr>
                        <td><?= $p['payment_id'] ?></td>
                        <td>#<?= $p['violation_id'] ?></td>
                        <td><strong><?= htmlspecialchars($p['vehicle_number']) ?></strong></td>
                        <td><?= htmlspecialchars($p['owner_name']) ?></td>
                        <td><?= htmlspecialchars($p['violation_type']) ?></td>
                        <td style="color:var(--text-sub);">₹<?= number_format($p['fine_amount'], 0) ?></td>
                        <td class="fine-amount" style="color:var(--green);">₹<?= number_format($p['amount_paid'], 0) ?></td>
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
                <div class="icon">💳</div>
                <p>No payments recorded yet.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- JS: Auto-fill amount when violation is selected -->
<script>
function fillAmount(select) {
    const option = select.options[select.selectedIndex];
    const fine   = option.getAttribute('data-fine');
    if (fine) {
        document.getElementById('amount_paid').value = parseFloat(fine).toFixed(2);
    }
}
</script>

<?php include 'footer.php'; ?>
