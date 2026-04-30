<?php
// ============================================
// user_dashboard.php  –  User Dashboard
// ============================================

require_once 'user_auth_check.php';

$user_active_page = 'dashboard';
$page_title       = 'My Dashboard';
$vehicle_number   = $_SESSION['user_vehicle_number'];

// ── Get vehicle info ──────────────────────────
$v_stmt = mysqli_prepare($conn, "SELECT * FROM vehicles WHERE vehicle_number = ?");
mysqli_stmt_bind_param($v_stmt, 's', $vehicle_number);
mysqli_stmt_execute($v_stmt);
$vehicle = mysqli_fetch_assoc(mysqli_stmt_get_result($v_stmt));
mysqli_stmt_close($v_stmt);

// ── Stats ─────────────────────────────────────
$vid = $vehicle['vehicle_id'] ?? 0;

$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM violations WHERE vehicle_id = $vid");
$total_violations = mysqli_fetch_assoc($r)['c'];

$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM violations WHERE vehicle_id = $vid AND status='Unpaid'");
$unpaid_count = mysqli_fetch_assoc($r)['c'];

$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM violations WHERE vehicle_id = $vid AND status='Paid'");
$paid_count = mysqli_fetch_assoc($r)['c'];

$r = mysqli_query($conn, "SELECT SUM(fine_amount) AS s FROM violations WHERE vehicle_id = $vid AND status='Unpaid'");
$pending_amount = mysqli_fetch_assoc($r)['s'] ?? 0;

$r = mysqli_query($conn, "SELECT SUM(fine_amount) AS s FROM violations WHERE vehicle_id = $vid AND status='Paid'");
$paid_amount = mysqli_fetch_assoc($r)['s'] ?? 0;

// ── Recent violations (last 4) ────────────────
$recent = mysqli_query($conn,
    "SELECT * FROM violations WHERE vehicle_id = $vid ORDER BY violation_date DESC LIMIT 4");

// ── Last payment ──────────────────────────────
$last_pay = mysqli_query($conn,
    "SELECT p.*, v.violation_type FROM payments p
     JOIN violations v ON p.violation_id = v.violation_id
     WHERE v.vehicle_id = $vid
     ORDER BY p.payment_date DESC LIMIT 1");
$last_payment = mysqli_fetch_assoc($last_pay);

include 'user_header.php';
?>

<div class="page-wrapper">

    <!-- Welcome Banner -->
    <div style="
        background: linear-gradient(120deg, #0f2027, #1a2a2a);
        border: 1px solid var(--user-accent);
        border-radius: 12px;
        padding: 28px 32px;
        margin-bottom: 26px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: 0 0 40px rgba(23,195,178,0.07);
    ">
        <div>
            <div style="font-size:13px;color:var(--user-accent);font-weight:600;letter-spacing:1px;text-transform:uppercase;margin-bottom:6px;">
                Welcome back
            </div>
            <div style="font-family:'Rajdhani',sans-serif;font-size:30px;font-weight:700;color:var(--text-main);">
                <?= htmlspecialchars($_SESSION['user_name']) ?>
            </div>
            <div style="font-size:14px;color:var(--text-sub);margin-top:4px;">
                🚘 <?= htmlspecialchars($vehicle_number) ?>
                &nbsp;·&nbsp;
                <?= htmlspecialchars($vehicle['vehicle_type'] ?? '') ?>
                &nbsp;·&nbsp;
                <?= htmlspecialchars($vehicle['contact'] ?? '') ?>
            </div>
        </div>
        <?php if ($unpaid_count > 0): ?>
        <div style="background:var(--red-dim);border:1px solid var(--red);border-radius:10px;padding:16px 22px;text-align:center;">
            <div style="font-size:11px;color:var(--red);text-transform:uppercase;letter-spacing:0.5px;">Dues Pending</div>
            <div style="font-family:'Rajdhani',sans-serif;font-size:32px;font-weight:700;color:var(--red);">
                ₹<?= number_format($pending_amount, 0) ?>
            </div>
            <a href="user_violations.php?filter=Unpaid" class="btn btn-danger btn-sm" style="margin-top:8px;">View Dues →</a>
        </div>
        <?php else: ?>
        <div style="background:var(--green-dim);border:1px solid var(--green);border-radius:10px;padding:16px 22px;text-align:center;">
            <div style="font-size:28px;">✅</div>
            <div style="font-size:13px;color:var(--green);font-weight:600;margin-top:4px;">All Clear!</div>
            <div style="font-size:11px;color:var(--text-sub);">No pending dues</div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-value"><?= $total_violations ?></div>
            <div class="stat-label">Total Violations</div>
            <div class="stat-icon">📋</div>
        </div>

        <div class="stat-card red">
            <div class="stat-value"><?= $unpaid_count ?></div>
            <div class="stat-label">Unpaid</div>
            <div class="stat-icon">⚠</div>
        </div>

        <div class="stat-card green">
            <div class="stat-value"><?= $paid_count ?></div>
            <div class="stat-label">Paid</div>
            <div class="stat-icon">✅</div>
        </div>

        <div class="stat-card" style="--accent:#17c3b2;">
            <div class="stat-value" style="color:var(--user-accent);">₹<?= number_format($paid_amount, 0) ?></div>
            <div class="stat-label">Amount Paid</div>
            <div class="stat-icon">💰</div>
        </div>

        <div class="stat-card red">
            <div class="stat-value">₹<?= number_format($pending_amount, 0) ?></div>
            <div class="stat-label">Amount Due</div>
            <div class="stat-icon">⏳</div>
        </div>

    </div>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start;flex-wrap:wrap;">

        <!-- Recent Violations -->
        <div class="card">
            <div class="card-title" style="color:var(--user-accent);">🕐 Recent Violations</div>

            <?php if (mysqli_num_rows($recent) > 0): ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Violation</th>
                            <th>Date</th>
                            <th>Location</th>
                            <th>Fine</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($recent)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['violation_type']) ?></td>
                            <td><?= date('d M Y', strtotime($row['violation_date'])) ?></td>
                            <td style="font-size:12px;color:var(--text-sub);max-width:140px;">
                                <?= htmlspecialchars($row['location']) ?>
                            </td>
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
                <a href="user_violations.php" class="btn btn-ghost btn-sm">View All →</a>
            </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">🎉</div>
                    <p>No violations on record. Keep it up!</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Side Panel -->
        <div>
            <!-- Vehicle Card -->
            <div class="card">
                <div class="card-title" style="color:var(--user-accent);">🚗 My Vehicle</div>
                <?php if ($vehicle): ?>
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <?php
                    $details = [
                        'Owner'   => $vehicle['owner_name'],
                        'Veh. No' => $vehicle['vehicle_number'],
                        'Type'    => $vehicle['vehicle_type'],
                        'Contact' => $vehicle['contact'],
                    ];
                    foreach ($details as $label => $val): ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;border-bottom:1px solid var(--border);">
                        <span style="font-size:12px;color:var(--text-sub);text-transform:uppercase;letter-spacing:0.4px;"><?= $label ?></span>
                        <span style="font-weight:600;font-size:14px;"><?= htmlspecialchars($val) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                    <p style="color:var(--text-sub);font-size:14px;">Vehicle details not found.</p>
                <?php endif; ?>
            </div>

            <!-- Last Payment -->
            <?php if ($last_payment): ?>
            <div class="card">
                <div class="card-title" style="color:var(--user-accent);">💳 Last Payment</div>
                <div style="text-align:center;padding:10px 0;">
                    <div style="font-family:'Rajdhani',sans-serif;font-size:36px;font-weight:700;color:var(--green);">
                        ₹<?= number_format($last_payment['amount_paid'], 0) ?>
                    </div>
                    <div style="font-size:13px;color:var(--text-sub);margin-top:4px;">
                        <?= htmlspecialchars($last_payment['violation_type']) ?>
                    </div>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">
                        <?= date('d M Y', strtotime($last_payment['payment_date'])) ?>
                        · <?= htmlspecialchars($last_payment['payment_method']) ?>
                    </div>
                </div>
                <a href="user_payments.php" class="btn btn-ghost btn-sm" style="width:100%;justify-content:center;margin-top:8px;">
                    Full History →
                </a>
            </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-title" style="color:var(--user-accent);">⚡ Quick Links</div>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <a href="user_violations.php?filter=Unpaid" class="btn btn-ghost" style="justify-content:flex-start;">⚠ View Unpaid Dues</a>
                    <a href="user_payments.php"  class="btn btn-ghost" style="justify-content:flex-start;">💳 Payment History</a>
                    <a href="user_profile.php"   class="btn btn-ghost" style="justify-content:flex-start;">⚙ Edit Profile</a>
                    <a href="search_vehicle.php" class="btn btn-ghost" style="justify-content:flex-start;">🔍 Public Vehicle Search</a>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>
