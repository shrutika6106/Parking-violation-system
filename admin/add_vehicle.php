<?php
// ============================================
// add_vehicle.php - Add New Vehicle
// ============================================

require_once 'auth_check.php';

$active_page = 'add_vehicle';
$page_title  = 'Add Vehicle';

$success = '';
$error   = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get and clean input values
    $owner_name     = trim($_POST['owner_name'] ?? '');
    $vehicle_number = strtoupper(trim($_POST['vehicle_number'] ?? ''));
    $vehicle_type   = trim($_POST['vehicle_type'] ?? '');
    $contact        = trim($_POST['contact'] ?? '');

    // Basic validation
    if (empty($owner_name) || empty($vehicle_number) || empty($vehicle_type) || empty($contact)) {
        $error = 'All fields are required. Please fill in the form completely.';

    } elseif (!preg_match('/^[0-9]{10}$/', $contact)) {
        $error = 'Contact number must be exactly 10 digits.';

    } else {
        // Check if vehicle number already exists
        $check_sql = "SELECT vehicle_id FROM vehicles WHERE vehicle_number = ?";
        $stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($stmt, 's', $vehicle_number);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = "Vehicle number <strong>{$vehicle_number}</strong> is already registered.";
        } else {
            // Insert the new vehicle into database
            $insert_sql = "INSERT INTO vehicles (owner_name, vehicle_number, vehicle_type, contact) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($stmt, 'ssss', $owner_name, $vehicle_number, $vehicle_type, $contact);

            if (mysqli_stmt_execute($stmt)) {
                $success = "Vehicle <strong>{$vehicle_number}</strong> registered successfully for {$owner_name}!";
                // Clear form values after success
                $owner_name = $vehicle_number = $vehicle_type = $contact = '';
            } else {
                $error = 'Database error: ' . mysqli_error($conn);
            }
        }
        mysqli_stmt_close($stmt);
    }
}

include 'header.php';
?>

<div class="page-wrapper">
    <h1 class="page-title">🚗 Add New Vehicle</h1>

    <!-- Success/Error Messages -->
    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error">⚠ <?= $error ?></div>
    <?php endif; ?>

    <!-- Add Vehicle Form -->
    <div class="card">
        <div class="card-title">🔖 Vehicle Registration Form</div>

        <form method="POST" action="add_vehicle.php">
            <div class="form-grid">

                <div class="form-group">
                    <label for="owner_name">Owner Full Name *</label>
                    <input type="text" id="owner_name" name="owner_name"
                           placeholder="e.g. Rahul Sharma"
                           value="<?= htmlspecialchars($owner_name ?? '') ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="vehicle_number">Vehicle Number *</label>
                    <input type="text" id="vehicle_number" name="vehicle_number"
                           placeholder="e.g. MH04AB1234"
                           value="<?= htmlspecialchars($vehicle_number ?? '') ?>"
                           style="text-transform:uppercase;"
                           required>
                </div>

                <div class="form-group">
                    <label for="vehicle_type">Vehicle Type *</label>
                    <select id="vehicle_type" name="vehicle_type" required>
                        <option value="">-- Select Type --</option>
                        <option value="Car"   <?= ($vehicle_type ?? '') === 'Car'   ? 'selected' : '' ?>>🚗 Car</option>
                        <option value="Bike"  <?= ($vehicle_type ?? '') === 'Bike'  ? 'selected' : '' ?>>🏍 Bike / Scooter</option>
                        <option value="Truck" <?= ($vehicle_type ?? '') === 'Truck' ? 'selected' : '' ?>>🚚 Truck</option>
                        <option value="Bus"   <?= ($vehicle_type ?? '') === 'Bus'   ? 'selected' : '' ?>>🚌 Bus</option>
                        <option value="Auto"  <?= ($vehicle_type ?? '') === 'Auto'  ? 'selected' : '' ?>>🛺 Auto Rickshaw</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="contact">Contact Number *</label>
                    <input type="text" id="contact" name="contact"
                           placeholder="10-digit mobile number"
                           value="<?= htmlspecialchars($contact ?? '') ?>"
                           maxlength="10"
                           required>
                </div>

            </div>

            <hr>

            <div style="display:flex;gap:12px;margin-top:8px;">
                <button type="submit" class="btn btn-primary">✅ Register Vehicle</button>
                <a href="dashboard.php" class="btn btn-ghost">Cancel</a>
            </div>
        </form>
    </div>

    <!-- Recently Added Vehicles -->
    <div class="card">
        <div class="card-title">🕐 Recently Registered Vehicles</div>
        <?php
        $recent = mysqli_query($conn, "SELECT * FROM vehicles ORDER BY created_at DESC LIMIT 5");
        if (mysqli_num_rows($recent) > 0):
        ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Owner Name</th>
                        <th>Vehicle Number</th>
                        <th>Type</th>
                        <th>Contact</th>
                        <th>Registered On</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($v = mysqli_fetch_assoc($recent)): ?>
                    <tr>
                        <td><?= $v['vehicle_id'] ?></td>
                        <td><?= htmlspecialchars($v['owner_name']) ?></td>
                        <td><strong><?= htmlspecialchars($v['vehicle_number']) ?></strong></td>
                        <td><?= htmlspecialchars($v['vehicle_type']) ?></td>
                        <td><?= htmlspecialchars($v['contact']) ?></td>
                        <td><?= date('d M Y', strtotime($v['created_at'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon">🚗</div>
                <p>No vehicles registered yet.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php include 'footer.php'; ?>
