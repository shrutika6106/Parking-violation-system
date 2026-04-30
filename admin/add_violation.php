<?php
// ============================================
// add_violation.php - Record a New Violation
// ============================================

require_once 'auth_check.php';

$active_page = 'add_violation';
$page_title  = 'Record Violation';

$success = '';
$error   = '';

// Fine amounts per violation type (defined here so JS can also use them)
$fine_map = [
    'No Helmet'     => 500,
    'Wrong Parking' => 300,
    'Signal Break'  => 1000,
    'Overspeeding'  => 800,
    'No License'    => 1500,
    'Triple Riding' => 500,
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $vehicle_id     = intval($_POST['vehicle_id'] ?? 0);
    $violation_type = trim($_POST['violation_type'] ?? '');
    $violation_date = trim($_POST['violation_date'] ?? '');
    $location       = trim($_POST['location'] ?? '');

    // Validate all fields
    if (!$vehicle_id || empty($violation_type) || empty($violation_date) || empty($location)) {
        $error = 'All fields are required.';
    } else {
        // Automatically calculate fine based on violation type
        $fine_amount = $fine_map[$violation_type] ?? 0;

        if ($fine_amount === 0) {
            $error = 'Invalid violation type selected.';
        } else {
            // Insert violation into database
            $sql = "INSERT INTO violations (vehicle_id, violation_type, violation_date, location, fine_amount, status)
                    VALUES (?, ?, ?, ?, ?, 'Unpaid')";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'isssd', $vehicle_id, $violation_type, $violation_date, $location, $fine_amount);

            if (mysqli_stmt_execute($stmt)) {
                $success = "Violation recorded! Fine of ₹{$fine_amount} applied for <strong>{$violation_type}</strong>.";
            } else {
                $error = 'Database error: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Fetch all vehicles for the dropdown
$vehicles = mysqli_query($conn, "SELECT vehicle_id, owner_name, vehicle_number, vehicle_type FROM vehicles ORDER BY owner_name ASC");

include 'header.php';
?>

<div class="page-wrapper">
    <h1 class="page-title">📋 Record Violation</h1>

    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error">⚠ <?= $error ?></div>
    <?php endif; ?>

    <!-- Fine Reference Table -->
    <div class="card">
        <div class="card-title">💰 Fine Reference Chart</div>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <?php foreach ($fine_map as $type => $amount): ?>
            <div style="background:var(--bg-input);border:1px solid var(--border);border-radius:6px;padding:10px 16px;text-align:center;min-width:130px;">
                <div style="font-size:11px;color:var(--text-sub);text-transform:uppercase;margin-bottom:4px;"><?= $type ?></div>
                <div style="font-family:'Rajdhani',sans-serif;font-size:22px;font-weight:700;color:var(--accent);">₹<?= $amount ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Add Violation Form -->
    <div class="card">
        <div class="card-title">📝 Violation Details</div>

        <?php if (mysqli_num_rows($vehicles) === 0): ?>
            <div class="alert alert-info">
                ℹ No vehicles registered yet.
                <a href="add_vehicle.php">Register a vehicle first</a>.
            </div>
        <?php else: ?>

        <form method="POST" action="add_violation.php">
            <div class="form-grid">

                <div class="form-group">
                    <label for="vehicle_id">Select Vehicle *</label>
                    <select id="vehicle_id" name="vehicle_id" required>
                        <option value="">-- Choose Vehicle --</option>
                        <?php
                        // Reset pointer in case it was used before
                        mysqli_data_seek($vehicles, 0);
                        while ($v = mysqli_fetch_assoc($vehicles)):
                        ?>
                        <option value="<?= $v['vehicle_id'] ?>"
                            <?= (isset($_POST['vehicle_id']) && $_POST['vehicle_id'] == $v['vehicle_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($v['vehicle_number']) ?> – <?= htmlspecialchars($v['owner_name']) ?> (<?= $v['vehicle_type'] ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="violation_type">Violation Type *</label>
                    <select id="violation_type" name="violation_type" required onchange="updateFine(this.value)">
                        <option value="">-- Select Violation --</option>
                        <?php foreach ($fine_map as $type => $amount): ?>
                        <option value="<?= $type ?>"
                            <?= (isset($_POST['violation_type']) && $_POST['violation_type'] === $type) ? 'selected' : '' ?>>
                            <?= $type ?> – ₹<?= $amount ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="violation_date">Violation Date *</label>
                    <input type="date" id="violation_date" name="violation_date"
                           value="<?= htmlspecialchars($_POST['violation_date'] ?? date('Y-m-d')) ?>"
                           max="<?= date('Y-m-d') ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Fine Amount (Auto-calculated)</label>
                    <input type="text" id="fine_display" value="Select a violation type..."
                           readonly
                           style="color:var(--accent);font-family:'Rajdhani',sans-serif;font-size:18px;font-weight:700;cursor:not-allowed;opacity:0.8;">
                </div>

                <div class="form-group full">
                    <label for="location">Location / Address *</label>
                    <input type="text" id="location" name="location"
                           placeholder="e.g. Station Road, Near Police Chowky, Bhiwandi"
                           value="<?= htmlspecialchars($_POST['location'] ?? '') ?>"
                           required>
                </div>

            </div>

            <hr>

            <div style="display:flex;gap:12px;margin-top:8px;">
                <button type="submit" class="btn btn-primary">📋 Record Violation</button>
                <a href="view_violations.php" class="btn btn-ghost">View All Violations</a>
            </div>
        </form>

        <?php endif; ?>
    </div>

</div>

<!-- JavaScript: Auto-fill fine amount when violation type changes -->
<script>
const fineMap = <?= json_encode($fine_map) ?>;

function updateFine(violationType) {
    const display = document.getElementById('fine_display');
    if (fineMap[violationType]) {
        display.value = '₹' + fineMap[violationType].toLocaleString('en-IN');
    } else {
        display.value = 'Select a violation type...';
    }
}

// Run on page load if a value is already selected (e.g., after validation failure)
window.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('violation_type');
    if (sel && sel.value) updateFine(sel.value);
});
</script>

<?php include 'footer.php'; ?>
