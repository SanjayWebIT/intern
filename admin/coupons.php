<?php
// admin/coupons.php — Full Coupon Management
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$success = '';
$error   = '';

// ── POST Actions ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── Create Coupon ─────────────────────────────────────────────────
    if ($action === 'create_coupon') {
        $code         = strtoupper(trim($_POST['code']         ?? ''));
        $description  = trim($_POST['description']  ?? '');
        $type         = $_POST['type']  ?? 'percentage';
        $discount_val = (float)($_POST['discount_value'] ?? 0);
        $min_order    = (float)($_POST['min_order_amount'] ?? 0);
        $max_discount = $_POST['max_discount'] !== '' ? (float)$_POST['max_discount'] : null;
        $max_uses     = $_POST['max_uses'] !== '' ? (int)$_POST['max_uses'] : null;
        $course_id    = $_POST['course_id'] !== '' ? (int)$_POST['course_id'] : null;
        $valid_from   = $_POST['valid_from']  !== '' ? $_POST['valid_from']  : null;
        $valid_until  = $_POST['valid_until'] !== '' ? $_POST['valid_until'] : null;
        $is_active    = isset($_POST['is_active']) ? 1 : 0;

        if (empty($code) || $discount_val <= 0) {
            $error = 'Code and discount value are required.';
        } elseif (!preg_match('/^[A-Z0-9_\-]{3,20}$/', $code)) {
            $error = 'Code must be 3–20 chars: uppercase letters, digits, _ or -.';
        } elseif ($type === 'percentage' && $discount_val > 100) {
            $error = 'Percentage discount cannot exceed 100%.';
        } else {
            // Check unique
            $chk = $pdo->prepare("SELECT id FROM coupons WHERE code = ?");
            $chk->execute([$code]);
            if ($chk->fetch()) {
                $error = "Coupon code \"$code\" already exists.";
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO coupons
                        (code, description, type, discount_value, min_order_amount, max_discount,
                         max_uses, course_id, valid_from, valid_until, is_active, created_by)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
                ");
                if ($ins->execute([
                    $code, $description, $type, $discount_val, $min_order, $max_discount,
                    $max_uses, $course_id, $valid_from, $valid_until, $is_active, $_SESSION['user_id']
                ])) {
                    $success = "Coupon <strong>$code</strong> created successfully!";
                } else {
                    $error = 'Database error creating coupon.';
                }
            }
        }
    }

    // ── Toggle Active ─────────────────────────────────────────────────
    if ($action === 'toggle_active') {
        $id  = (int)$_POST['coupon_id'];
        $val = (int)$_POST['new_val'];
        $pdo->prepare("UPDATE coupons SET is_active = ? WHERE id = ?")->execute([$val, $id]);
        $success = 'Coupon status updated.';
    }

    // ── Delete Coupon ─────────────────────────────────────────────────
    if ($action === 'delete_coupon') {
        $id = (int)$_POST['coupon_id'];
        $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([$id]);
        $success = 'Coupon deleted.';
    }
}

// ── Fetch Data ────────────────────────────────────────────────────────
$filter_type   = $_GET['type']   ?? '';
$filter_status = $_GET['status'] ?? '';
$search        = trim($_GET['search'] ?? '');

$where    = ['1=1'];
$params   = [];
if ($filter_type !== '') {
    $where[] = 'c.type = :type'; $params[':type'] = $filter_type;
}
if ($filter_status === 'active')   { $where[] = 'c.is_active = 1'; }
if ($filter_status === 'inactive') { $where[] = 'c.is_active = 0'; }
if ($filter_status === 'expired')  { $where[] = 'c.valid_until < CURDATE() AND c.valid_until IS NOT NULL'; }
if ($search !== '') {
    $where[] = '(c.code LIKE :s OR c.description LIKE :s)';
    $params[':s'] = "%$search%";
}

$sql = "
    SELECT c.*,
           co.title AS course_title,
           u.name   AS created_by_name,
           (SELECT COUNT(*) FROM coupon_uses cu WHERE cu.coupon_id = c.id) AS actual_uses,
           (SELECT COALESCE(SUM(cu2.discount_amount),0) FROM coupon_uses cu2 WHERE cu2.coupon_id = c.id) AS total_saved
    FROM coupons c
    LEFT JOIN courses co ON c.course_id = co.id
    LEFT JOIN users   u  ON c.created_by = u.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY c.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$coupons = $stmt->fetchAll();

// Stats
$cnt_total   = $pdo->query("SELECT COUNT(*)   FROM coupons")->fetchColumn();
$cnt_active  = $pdo->query("SELECT COUNT(*)   FROM coupons WHERE is_active=1")->fetchColumn();
$cnt_expired = $pdo->query("SELECT COUNT(*)   FROM coupons WHERE valid_until < CURDATE() AND valid_until IS NOT NULL")->fetchColumn();
$total_saved = $pdo->query("SELECT COALESCE(SUM(discount_amount),0) FROM coupon_uses")->fetchColumn();
$total_uses  = $pdo->query("SELECT COUNT(*)   FROM coupon_uses")->fetchColumn();

// All courses for dropdown
$all_courses = $pdo->query("SELECT id, title FROM courses WHERE status='published' ORDER BY title")->fetchAll();
?>

<div class="row g-0">
<!-- ── Sidebar ──────────────────────────────────────────────────────── -->
<?php include 'sidebar.php'; ?>

<!-- ── Main ──────────────────────────────────────────────────────────── -->
<div class="col-lg-10 p-4 min-vh-100">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-0"><i class="bi bi-ticket-perforated-fill text-primary me-2"></i>Coupon Management</h3>
            <small class="text-muted"><?= count($coupons) ?> coupons found</small>
        </div>
        <a href="create_coupon.php" class="btn btn-primary-custom">
            <i class="bi bi-plus-circle-fill me-2"></i>Create Coupon
        </a>
    </div>

    <!-- Flash -->
    <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 shadow-sm mb-4">
        <i class="bi bi-check-circle-fill fs-5"></i><div><?= $success ?></div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible d-flex align-items-center gap-2 shadow-sm mb-4">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <?php foreach ([
            ['Total Coupons', $cnt_total,   'primary', 'bi-ticket-perforated-fill'],
            ['Active',        $cnt_active,  'success', 'bi-check-circle-fill'],
            ['Expired',       $cnt_expired, 'danger',  'bi-clock-history'],
            ['Total Uses',    $total_uses,  'info',    'bi-people-fill'],
        ] as [$lbl, $val, $clr, $ico]): ?>
        <div class="col-6 col-md-3">
            <div class="card card-glass border-0 border-start border-<?= $clr ?> border-4 p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small"><?= $lbl ?></div>
                        <div class="fw-bold fs-3 text-<?= $clr ?>"><?= $val ?></div>
                    </div>
                    <i class="bi <?= $ico ?> fs-2 text-<?= $clr ?> opacity-25"></i>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Savings banner -->
    <div class="coupon-banner mb-4 p-4 rounded-4 d-flex align-items-center gap-4">
        <div class="coupon-scissors"><i class="bi bi-scissors"></i></div>
        <div>
            <div class="text-white opacity-75 small fw-semibold">TOTAL DISCOUNT GIVEN TO STUDENTS</div>
            <div class="fw-bold text-white" style="font-size:2rem;">&#8377;<?= number_format($total_saved, 0) ?></div>
        </div>
        <div class="ms-auto text-white text-end">
            <div class="opacity-75 small">Across</div>
            <div class="fw-bold fs-4"><?= $total_uses ?> uses</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card card-glass border-0 p-3 mb-3">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <div class="input-group" style="max-width:250px;">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search code…" value="<?= htmlspecialchars($search) ?>">
            </div>
            <select name="type" class="form-select w-auto" onchange="this.form.submit()">
                <option value="">All Types</option>
                <option value="percentage" <?= $filter_type === 'percentage' ? 'selected' : '' ?>>% Percentage</option>
                <option value="flat"       <?= $filter_type === 'flat'       ? 'selected' : '' ?>>&#8377; Flat Amount</option>
            </select>
            <select name="status" class="form-select w-auto" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="active"   <?= $filter_status === 'active'   ? 'selected' : '' ?>>✅ Active</option>
                <option value="inactive" <?= $filter_status === 'inactive' ? 'selected' : '' ?>>⛔ Inactive</option>
                <option value="expired"  <?= $filter_status === 'expired'  ? 'selected' : '' ?>>⏰ Expired</option>
            </select>
            <button type="submit" class="btn btn-primary px-4">Filter</button>
            <?php if ($search || $filter_type || $filter_status): ?>
            <a href="coupons.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle me-1"></i>Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Coupons Table -->
    <div class="card card-glass border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="min-width:900px;">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Discount</th>
                        <th>Min Order</th>
                        <th>Uses</th>
                        <th>Saved</th>
                        <th>Course</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($coupons)): ?>
                <tr><td colspan="10" class="text-center py-5 text-muted">No coupons found.</td></tr>
                <?php endif; ?>
                <?php foreach ($coupons as $cp):
                    $is_expired = ($cp['valid_until'] && date('Y-m-d') > $cp['valid_until']);
                    $max_uses   = $cp['max_uses'] ?? '∞';
                    $uses_pct   = $cp['max_uses'] ? min(100, round($cp['actual_uses'] / $cp['max_uses'] * 100)) : 0;
                ?>
                <tr class="<?= $is_expired ? 'table-secondary' : '' ?>">
                    <td>
                        <div class="coupon-code-pill"><?= htmlspecialchars($cp['code']) ?></div>
                        <?php if ($cp['description']): ?>
                        <small class="text-muted d-block mt-1"><?= htmlspecialchars($cp['description']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($cp['type'] === 'percentage'): ?>
                        <span class="badge bg-info-subtle text-info-emphasis px-2"><i class="bi bi-percent me-1"></i>Percent</span>
                        <?php else: ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis px-2"><i class="bi bi-currency-rupee me-1"></i>Flat</span>
                        <?php endif; ?>
                    </td>
                    <td class="fw-bold text-primary">
                        <?= $cp['type'] === 'percentage'
                            ? $cp['discount_value'] . '%'
                            : '&#8377;' . number_format($cp['discount_value'], 0) ?>
                        <?php if ($cp['max_discount']): ?>
                        <div><small class="text-muted">max &#8377;<?= number_format($cp['max_discount'], 0) ?></small></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $cp['min_order_amount'] > 0
                            ? '&#8377;' . number_format($cp['min_order_amount'], 0)
                            : '<span class="text-muted">None</span>' ?>
                    </td>
                    <td>
                        <div class="fw-semibold"><?= $cp['actual_uses'] ?> / <?= $max_uses ?></div>
                        <?php if ($cp['max_uses']): ?>
                        <div class="progress mt-1" style="height:4px;width:80px;">
                            <div class="progress-bar <?= $uses_pct >= 90 ? 'bg-danger' : 'bg-primary' ?>"
                                 style="width:<?= $uses_pct ?>%;"></div>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td class="text-success fw-semibold">&#8377;<?= number_format($cp['total_saved'], 0) ?></td>
                    <td>
                        <?php if ($cp['course_title']): ?>
                        <small class="text-muted text-truncate d-block" style="max-width:140px;" title="<?= htmlspecialchars($cp['course_title']) ?>">
                            <i class="bi bi-lock-fill me-1 text-warning"></i><?= htmlspecialchars($cp['course_title']) ?>
                        </small>
                        <?php else: ?>
                        <span class="badge bg-success-subtle text-success-emphasis">All Courses</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($is_expired): ?>
                        <span class="badge bg-danger"><i class="bi bi-clock me-1"></i>Expired</span>
                        <?php elseif ($cp['valid_until']): ?>
                        <small class="text-muted"><?= date('M j, Y', strtotime($cp['valid_until'])) ?></small>
                        <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis">No Expiry</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="coupon_id" value="<?= $cp['id'] ?>">
                            <input type="hidden" name="new_val" value="<?= $cp['is_active'] ? 0 : 1 ?>">
                            <button type="submit" class="badge border-0 <?= $cp['is_active'] ? 'bg-success' : 'bg-secondary' ?> p-2">
                                <?= $cp['is_active'] ? '✅ Active' : '⛔ Inactive' ?>
                            </button>
                        </form>
                    </td>
                    <td class="text-end">
                        <!-- View uses -->
                        <button class="btn btn-sm btn-outline-info me-1" title="View Usage"
                                data-bs-toggle="modal" data-bs-target="#usageModal"
                                data-coupon-id="<?= $cp['id'] ?>" data-coupon-code="<?= htmlspecialchars($cp['code']) ?>">
                            <i class="bi bi-bar-chart-fill"></i>
                        </button>
                        <!-- Delete -->
                        <form method="POST" class="d-inline"
                              onsubmit="return confirm('Delete coupon <?= htmlspecialchars(addslashes($cp['code'])) ?>?')">
                            <input type="hidden" name="action" value="delete_coupon">
                            <input type="hidden" name="coupon_id" value="<?= $cp['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /col-main -->
</div><!-- /row -->

<!-- ═══════════════════════════════════════════
     CREATE COUPON MODAL
════════════════════════════════════════════ -->
<div class="modal fade" id="createCouponModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form method="POST">
                <input type="hidden" name="action" value="create_coupon">
                <div class="modal-header text-white py-3" style="background:linear-gradient(135deg,#4f46e5,#7c3aed);">
                    <h5 class="modal-title fw-bold"><i class="bi bi-ticket-perforated-fill me-2"></i>Create New Coupon</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">

                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Coupon Code <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control font-monospace fw-bold text-uppercase"
                                   required placeholder="e.g. SAVE30" maxlength="20"
                                   oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9_\-]/g,'')">
                            <div class="form-text">3–20 chars. A–Z, 0–9, _ or -</div>
                        </div>

                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Description</label>
                            <input type="text" name="description" class="form-control" placeholder="e.g. 20% off for new users" maxlength="255">
                        </div>

                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Discount Type <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" id="discountType" onchange="toggleDiscountHelp()">
                                <option value="percentage">% Percentage</option>
                                <option value="flat">&#8377; Flat Amount</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Discount Value <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text" id="discountSymbol">%</span>
                                <input type="number" name="discount_value" class="form-control" required
                                       min="1" step="0.01" placeholder="20">
                            </div>
                        </div>

                        <div class="col-md-3" id="maxDiscountWrap">
                            <label class="form-label fw-semibold">Max Discount <small class="text-muted">(&#8377; cap)</small></label>
                            <div class="input-group">
                                <span class="input-group-text">&#8377;</span>
                                <input type="number" name="max_discount" class="form-control" min="0" placeholder="500">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Min Order Amount</label>
                            <div class="input-group">
                                <span class="input-group-text">&#8377;</span>
                                <input type="number" name="min_order_amount" class="form-control" min="0" value="0" step="1">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Max Uses <small class="text-muted">(blank=∞)</small></label>
                            <input type="number" name="max_uses" class="form-control" min="1" placeholder="Unlimited">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Course Restriction</label>
                            <select name="course_id" class="form-select">
                                <option value="">All Courses</option>
                                <?php foreach ($all_courses as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars(substr($c['title'], 0, 45)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Valid From</label>
                            <input type="date" name="valid_from" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Valid Until</label>
                            <input type="date" name="valid_until" class="form-control">
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="activeCheck"
                                       checked style="width:2.5rem;height:1.3rem;">
                                <label class="form-check-label fw-semibold ms-2" for="activeCheck">
                                    Activate coupon immediately
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-body-tertiary">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom px-4">
                        <i class="bi bi-plus-circle me-1"></i>Create Coupon
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════
     USAGE DETAIL MODAL
════════════════════════════════════════════ -->
<div class="modal fade" id="usageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Coupon Usage — <span id="modalCouponCode"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" id="usageTable">
                <div class="text-center py-5 text-muted"><i class="bi bi-arrow-repeat fs-3 spin"></i> Loading…</div>
            </div>
        </div>
    </div>
</div>

<style>
.coupon-banner {
    background: linear-gradient(135deg, #059669 0%, #047857 50%, #065f46 100%);
    position: relative; overflow: hidden;
}
.coupon-scissors {
    font-size: 3rem; color: rgba(255,255,255,.25); flex-shrink: 0;
}
.coupon-code-pill {
    display: inline-block;
    font-family: monospace; font-size: .9rem; font-weight: 700;
    background: linear-gradient(135deg, #4f46e510, #7c3aed15);
    border: 1.5px dashed #6366f1;
    color: #4f46e5; padding: .3rem .75rem; border-radius: 8px;
    letter-spacing: .05em;
}
.spin { animation: spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>

<script>
// Discount type UI toggle
function toggleDiscountHelp() {
    const type   = document.getElementById('discountType').value;
    const sym    = document.getElementById('discountSymbol');
    const maxWrp = document.getElementById('maxDiscountWrap');
    sym.textContent    = type === 'percentage' ? '%' : '&#8377;';
    maxWrp.style.display = type === 'percentage' ? '' : 'none';
}
toggleDiscountHelp();

// Usage modal — load via AJAX
const usageModal = document.getElementById('usageModal');
usageModal.addEventListener('show.bs.modal', function(e) {
    const btn       = e.relatedTarget;
    const couponId  = btn.dataset.couponId;
    const couponCode= btn.dataset.couponCode;
    document.getElementById('modalCouponCode').textContent = couponCode;
    document.getElementById('usageTable').innerHTML =
        '<div class="text-center py-5 text-muted p-4"><i class="bi bi-arrow-repeat fs-3"></i> Loading…</div>';

    fetch('../api/coupon_uses.php?coupon_id=' + couponId)
        .then(r => r.json())
        .then(data => {
            if (!data.length) {
                document.getElementById('usageTable').innerHTML =
                    '<div class="text-center py-5 text-muted p-4"><i class="bi bi-person-x fs-3 d-block mb-2 opacity-50"></i>No usage yet.</div>';
                return;
            }
            let html = '<div class="table-responsive"><table class="table table-hover mb-0 align-middle"><thead class="table-light"><tr>' +
                '<th>Student</th><th>Course</th><th>Saved</th><th>Date</th></tr></thead><tbody>';
            data.forEach(r => {
                html += `<tr>
                    <td><strong>${r.user_name}</strong><br><small class="text-muted">${r.email}</small></td>
                    <td><small>${r.course_title}</small></td>
                    <td class="text-success fw-bold">&#8377;${parseInt(r.discount_amount).toLocaleString('en-IN')}</td>
                    <td><small class="text-muted">${r.used_at}</small></td>
                </tr>`;
            });
            html += '</tbody></table></div>';
            document.getElementById('usageTable').innerHTML = html;
        })
        .catch(() => {
            document.getElementById('usageTable').innerHTML =
                '<div class="text-center py-4 text-danger p-4">Failed to load usage data.</div>';
        });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
