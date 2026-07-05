<?php
/**
 * ADVANCED: Coupon Management & Analytics
 * Create, track, and analyze coupon performance
 * Place in admin/coupons-advanced.php
 */

require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$error = '';
$success = '';

// ── POST: Create Coupon ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired.';
    } else {
        $code = strtoupper(sanitizeInput($_POST['code'] ?? ''));
        $type = sanitizeInput($_POST['type'] ?? '');
        $value = (float)($_POST['value'] ?? 0);
        $max_discount = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : null;
        $max_uses = !empty($_POST['max_uses']) ? (int)$_POST['max_uses'] : null;
        $valid_from = !empty($_POST['valid_from']) ? $_POST['valid_from'] : null;
        $valid_to = !empty($_POST['valid_to']) ? $_POST['valid_to'] : null;

        $errors = [];

        if (empty($code) || strlen($code) < 3 || strlen($code) > 50) {
            $errors[] = 'Coupon code must be 3-50 characters';
        }

        if (!in_array($type, ['percentage', 'fixed'])) {
            $errors[] = 'Invalid coupon type';
        }

        if ($value <= 0 || $value > 100 && $type === 'percentage') {
            $errors[] = 'Invalid discount value';
        }

        if ($type === 'percentage' && $max_discount && $max_discount <= 0) {
            $errors[] = 'Max discount must be positive';
        }

        // Check code doesn't exist
        $existing = $pdo->prepare("SELECT id FROM coupons WHERE code = ?")->execute([$code])->fetch();
        if ($existing) {
            $errors[] = 'Coupon code already exists';
        }

        if (empty($errors)) {
            try {
                $pdo->prepare("
                    INSERT INTO coupons 
                    (code, type, discount_value, max_discount, max_uses, valid_from, valid_to, is_active, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                ")->execute([$code, $type, $value, $max_discount, $max_uses, $valid_from, $valid_to]);

                $success = "Coupon '$code' created successfully";
                logEvent('info', 'Coupon created', ['code' => $code]);
            } catch (Exception $e) {
                $error = 'Failed to create coupon';
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
}

// ── GET: Fetch Coupons with Performance Data ─────────────────
$coupons = $pdo->query("
    SELECT c.*,
           COUNT(cu.id) as total_uses,
           COALESCE(SUM(p.discount_amount), 0) as total_discount_given,
           COALESCE(SUM(p.amount), 0) as revenue_after_discount,
           COUNT(DISTINCT p.user_id) as unique_users
    FROM coupons c
    LEFT JOIN coupon_uses cu ON c.id = cu.coupon_id
    LEFT JOIN payments p ON c.id = p.coupon_id AND p.status = 'successful'
    GROUP BY c.id
    ORDER BY c.created_at DESC
")->fetchAll();

?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">
                <i class="bi bi-ticket-perforated text-primary me-2"></i>Coupon Management
            </h3>
            <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#createCouponModal">
                <i class="bi bi-plus-circle me-2"></i>New Coupon
            </button>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?= $error ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <i class="bi bi-check-circle me-2"></i><?= $success ?>
            </div>
        <?php endif; ?>

        <!-- Coupon Analytics Summary -->
        <div class="row g-3 mb-4">
            <?php
            $total_stats = $pdo->query("
                SELECT COUNT(*) as total_coupons,
                       COUNT(CASE WHEN is_active=1 THEN 1 END) as active_coupons,
                       COALESCE(SUM(used_count), 0) as total_uses,
                       COALESCE(SUM(CASE WHEN DATE(valid_to) < NOW() THEN 1 ELSE 0 END), 0) as expired_coupons
                FROM coupons
            ")->fetch();
            ?>
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <small class="text-muted fw-bold">Total Coupons</small>
                        <h4 class="fw-bold text-primary mt-2"><?= (int)$total_stats['total_coupons'] ?></h4>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <small class="text-muted fw-bold">Active</small>
                        <h4 class="fw-bold text-success mt-2"><?= (int)$total_stats['active_coupons'] ?></h4>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <small class="text-muted fw-bold">Total Uses</small>
                        <h4 class="fw-bold text-info mt-2"><?= (int)$total_stats['total_uses'] ?></h4>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <small class="text-muted fw-bold">Expired</small>
                        <h4 class="fw-bold text-warning mt-2"><?= (int)$total_stats['expired_coupons'] ?></h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Coupons Table -->
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Code</th>
                            <th>Type</th>
                            <th>Value</th>
                            <th>Uses</th>
                            <th>Discount Given</th>
                            <th>Revenue Impact</th>
                            <th>Status</th>
                            <th>Valid Until</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($coupons as $coupon): ?>
                        <tr>
                            <td class="ps-4 font-monospace fw-bold"><?= htmlspecialchars($coupon['code']) ?></td>
                            <td>
                                <span class="badge bg-<?= $coupon['type'] === 'percentage' ? 'info' : 'success' ?>">
                                    <?= ucfirst($coupon['type']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($coupon['type'] === 'percentage'): ?>
                                    <?= (float)$coupon['discount_value'] ?>%
                                    <?php if ($coupon['max_discount']): ?>
                                        <br><small class="text-muted">Max: <?= inr($coupon['max_discount']) ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?= inr($coupon['discount_value']) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= (int)$coupon['total_uses'] ?></strong>
                                <?php if ($coupon['max_uses']): ?>
                                    <br><small class="text-muted">of <?= (int)$coupon['max_uses'] ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-danger">-<?= inr($coupon['total_discount_given']) ?></td>
                            <td>+<?= inr($coupon['revenue_after_discount']) ?></td>
                            <td>
                                <span class="badge bg-<?= $coupon['is_active'] ? 'success' : 'secondary' ?>">
                                    <?= $coupon['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($coupon['valid_to']): ?>
                                    <?= date('M d, Y', strtotime($coupon['valid_to'])) ?>
                                    <?php if (strtotime($coupon['valid_to']) < time()): ?>
                                        <br><span class="badge bg-danger">Expired</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">No limit</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-danger" onclick="toggleCoupon(<?= $coupon['id'] ?>, <?= $coupon['is_active'] ?>)">
                                    <?= $coupon['is_active'] ? 'Disable' : 'Enable' ?>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- Create Coupon Modal -->
<div class="modal fade" id="createCouponModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Create New Coupon</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    <input type="hidden" name="csrf_token" value="<?= getCSRFToken() ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold">Coupon Code</label>
                        <input type="text" name="code" class="form-control" maxlength="50" 
                               placeholder="e.g., SUMMER50" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Discount Type</label>
                        <select name="type" class="form-select" required onchange="updateValueLabel()">
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed">Fixed Amount (₹)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Discount Value <span id="valueLabel">(0-100%)</span></label>
                        <input type="number" name="value" class="form-control" step="0.01" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Max Discount (for percentage)</label>
                        <input type="number" name="max_discount" class="form-control" step="0.01" 
                               placeholder="Optional - max cap on discount">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Max Uses</label>
                        <input type="number" name="max_uses" class="form-control" 
                               placeholder="Optional - leave empty for unlimited">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Valid From</label>
                            <input type="date" name="valid_from" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Valid To</label>
                            <input type="date" name="valid_to" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom">Create Coupon</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateValueLabel() {
    const type = document.querySelector('select[name="type"]').value;
    const label = document.getElementById('valueLabel');
    label.textContent = type === 'percentage' ? '(0-100%)' : '(₹)';
}

function toggleCoupon(couponId, currentStatus) {
    const action = currentStatus ? 'disable' : 'enable';
    if (confirm(`Are you sure you want to ${action} this coupon?`)) {
        // Implement toggle via AJAX
        console.log(`Toggle coupon ${couponId} to ${!currentStatus}`);
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
