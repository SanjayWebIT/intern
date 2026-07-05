<?php
// admin/create_coupon.php — Premium Coupon Creator with Live Preview
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$success = '';
$error   = '';

// ── Fetch Data ────────────────────────────────────────────────────────
$all_courses = $pdo->query("SELECT id, title FROM courses WHERE status='published' ORDER BY title")->fetchAll();

// ── Post Handler ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code         = strtoupper(trim($_POST['code'] ?? ''));
    $description  = trim($_POST['description'] ?? '');
    $type         = $_POST['type'] ?? 'percentage';
    $discount_val = (float)($_POST['discount_value'] ?? 0);
    $min_order    = (float)($_POST['min_order_amount'] ?? 0);
    $max_discount = $_POST['max_discount'] !== '' ? (float)$_POST['max_discount'] : null;
    $max_uses     = $_POST['max_uses'] !== '' ? (int)$_POST['max_uses'] : null;
    $course_id    = $_POST['course_id'] !== '' ? (int)$_POST['course_id'] : null;
    $valid_from   = $_POST['valid_from'] !== '' ? $_POST['valid_from'] : null;
    $valid_until  = $_POST['valid_until'] !== '' ? $_POST['valid_until'] : null;
    $is_active    = isset($_POST['is_active']) ? 1 : 0;

    if (empty($code) || $discount_val <= 0) {
        $error = 'Coupon code and discount value are required.';
    } else {
        $chk = $pdo->prepare("SELECT id FROM coupons WHERE code = ?");
        $chk->execute([$code]);
        if ($chk->fetch()) {
            $error = "The code \"$code\" already exists. Please choose another.";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO coupons (code, description, type, discount_value, min_order_amount, max_discount, max_uses, course_id, valid_from, valid_until, is_active, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            if ($stmt->execute([$code, $description, $type, $discount_val, $min_order, $max_discount, $max_uses, $course_id, $valid_from, $valid_until, $is_active, $_SESSION['user_id']])) {
                $success = "Coupon <strong>$code</strong> created successfully!";
            } else {
                $error = "Failed to create coupon.";
            }
        }
    }
}
?>

<div class="row g-0">
    <!-- Sidebar -->
    <div class="col-lg-2 d-none d-lg-block sidebar">
        <div class="mb-4 text-center">
            <div class="rounded-circle bg-danger text-white d-inline-flex justify-content-center align-items-center mb-2 fs-3 fw-bold" style="width: 80px; height: 80px;">
                <i class="bi bi-shield-lock"></i>
            </div>
            <h6 class="fw-bold mb-0"><?= htmlspecialchars($_SESSION['user_name']) ?></h6>
            <span class="badge bg-danger mt-1">Administrator</span>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link-custom" href="index.php"><i class="bi bi-pie-chart-fill me-2"></i> Dashboard</a>
            <a class="nav-link-custom" href="users.php"><i class="bi bi-people-fill me-2"></i> Users</a>
            <a class="nav-link-custom" href="courses.php"><i class="bi bi-collection-play-fill me-2"></i> All Courses</a>
            <a class="nav-link-custom active" href="coupons.php"><i class="bi bi-ticket-perforated-fill me-2"></i> Coupons</a>
            <a class="nav-link-custom" href="settings.php"><i class="bi bi-gear-fill me-2"></i> Settings</a>
            <a class="nav-link-custom text-danger mt-auto" href="../auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100 bg-light">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold mb-1">Create Premium Coupon</h3>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="coupons.php">Coupons</a></li>
                            <li class="breadcrumb-item active">New Coupon</li>
                        </ol>
                    </nav>
                </div>
                <a href="coupons.php" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="bi bi-arrow-left me-2"></i> Back to List
                </a>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Left: Form -->
                <div class="col-lg-7">
                    <div class="card card-glass border-0 shadow-sm p-4 p-md-5">
                        <form method="POST" id="couponForm">
                            <div class="row g-4">
                                <!-- Code Generation -->
                                <div class="col-md-12">
                                    <label class="form-label fw-bold">Coupon Code <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="text" name="code" id="inputCode" class="form-control form-control-lg font-monospace fw-bold text-uppercase" placeholder="E.G. SUMMER2026" required maxlength="20">
                                        <button type="button" class="btn btn-primary px-4" onclick="generateRandomCode()">
                                            <i class="bi bi-shuffle me-2"></i> Generate
                                        </button>
                                    </div>
                                    <div class="form-text mt-2 small">Users will enter this code at checkout.</div>
                                </div>

                                <div class="col-md-12">
                                    <label class="form-label fw-bold">Description</label>
                                    <textarea name="description" id="inputDesc" class="form-control" rows="2" placeholder="Describe the offer (e.g., Get 20% off on all AI courses)"></textarea>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Discount Type</label>
                                    <select name="type" id="inputType" class="form-select">
                                        <option value="percentage">Percentage (%)</option>
                                        <option value="flat">Flat Amount (&#8377;)</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Discount Value</label>
                                    <div class="input-group">
                                        <span class="input-group-text" id="typeSymbol">%</span>
                                        <input type="number" name="discount_value" id="inputValue" class="form-control" value="10" min="1" required>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Min Order Amount (&#8377;)</label>
                                    <input type="number" name="min_order_amount" id="inputMin" class="form-control" value="0" min="0">
                                </div>

                                <div class="col-md-6" id="maxDiscountRow">
                                    <label class="form-label fw-bold">Max Discount (&#8377;)</label>
                                    <input type="number" name="max_discount" id="inputMaxDiscount" class="form-control" placeholder="No limit">
                                    <div class="form-text small">Cap on percentage discount.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Max Usage Limit</label>
                                    <input type="number" name="max_uses" class="form-control" placeholder="Unlimited">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Valid Until</label>
                                    <input type="date" name="valid_until" id="inputExpiry" class="form-control">
                                </div>

                                <div class="col-md-12">
                                    <label class="form-label fw-bold">Course Restriction (Optional)</label>
                                    <select name="course_id" id="inputCourse" class="form-select select2">
                                        <option value="">All Courses</option>
                                        <?php foreach ($all_courses as $course): ?>
                                            <option value="<?= $course['id'] ?>"><?= htmlspecialchars($course['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-12">
                                    <div class="form-check form-switch p-2">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="inputActive" checked style="width: 2.5rem; height: 1.25rem;">
                                        <label class="form-check-label fw-bold ms-3" for="inputActive">Enable this coupon immediately</label>
                                    </div>
                                </div>

                                <div class="col-md-12 mt-4 pt-3 border-top">
                                    <button type="submit" class="btn btn-primary-custom w-100 py-3 fw-bold fs-5 shadow">
                                        <i class="bi bi-plus-circle-fill me-2"></i> Create Coupon Now
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Right: Live Preview -->
                <div class="col-lg-5">
                    <div class="sticky-top" style="top: 20px;">
                        <h5 class="fw-bold text-center mb-4">Live Ticket Preview</h5>
                        
                        <!-- Premium Coupon Ticket -->
                        <div class="coupon-ticket-wrapper mx-auto">
                            <div class="coupon-ticket shadow-lg">
                                <div class="ticket-left">
                                    <div class="ticket-brand">SkillPremium</div>
                                    <div class="ticket-value">
                                        <span id="previewValue">10</span><span id="previewSymbol">%</span>
                                        <div class="ticket-off">OFF</div>
                                    </div>
                                    <div class="ticket-holes"></div>
                                </div>
                                <div class="ticket-right">
                                    <div class="ticket-header">VALID FOR ANY COURSE</div>
                                    <div class="ticket-code-wrap">
                                        <div class="ticket-code" id="previewCode">COUPON_CODE</div>
                                        <button type="button" class="btn btn-sm btn-light rounded-pill px-3 py-1 fw-bold text-primary">COPY</button>
                                    </div>
                                    <div class="ticket-body" id="previewDesc">Get an exclusive discount on professional IT courses.</div>
                                    <div class="ticket-footer">
                                        <div class="ticket-expiry">EXP: <span id="previewExpiry">NEVER</span></div>
                                        <div class="ticket-min">MIN: &#8377;<span id="previewMin">0</span></div>
                                    </div>
                                </div>
                                <div class="ticket-notches">
                                    <span></span><span></span><span></span><span></span><span></span>
                                    <span></span><span></span><span></span><span></span><span></span>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info border-0 shadow-sm mt-5 rounded-4">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-info-circle-fill fs-2 me-3"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Coupon Tip</h6>
                                    <p class="mb-0 small opacity-75">Percentage coupons (~20-50%) usually have higher conversion rates than flat discounts for educational products.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Sidebar / General */
.sidebar { background-color: var(--surface-color); border-right: 1px solid var(--border-color); min-height: 100vh; padding: 20px; position: sticky; top: 0; z-index: 1000; }
.nav-link-custom { color: var(--text-secondary); padding: 12px 15px; border-radius: 10px; transition: all 0.2s ease; margin-bottom: 8px; display: block; text-decoration: none; font-weight: 500; }
.nav-link-custom:hover, .nav-link-custom.active { background-color: rgba(99, 102, 241, 0.1); color: var(--primary-color); }

/* Coupon Ticket Design */
.coupon-ticket-wrapper { transform: perspective(1000px) rotateY(-5deg); transition: transform 0.3s; }
.coupon-ticket-wrapper:hover { transform: perspective(1000px) rotateY(0deg); }

.coupon-ticket {
    width: 380px; height: 180px; display: flex;
    background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
    border-radius: 15px; color: white; position: relative; overflow: hidden;
    filter: drop-shadow(0 15px 30px rgba(79, 70, 229, 0.4));
}

.ticket-left {
    width: 120px; padding: 20px; display: flex; flex-direction: column;
    justify-content: center; align-items: center; text-align: center;
    border-right: 2px dashed rgba(255, 255, 255, 0.3);
    position: relative;
    background: rgba(255, 255, 255, 0.1);
}

.ticket-left::before, .ticket-left::after {
    content: ''; position: absolute; right: -11px; width: 22px; height: 22px;
    background: #f8fafc; /* Backround match */
    border-radius: 50%; z-index: 2;
}
.ticket-left::before { top: -11px; }
.ticket-left::after { bottom: -11px; }

.ticket-brand { font-size: 0.65rem; font-weight: 800; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 10px; opacity: 0.9; }
.ticket-value { font-size: 2.8rem; font-weight: 900; line-height: 1; }
.ticket-off { font-size: 0.8rem; font-weight: 700; background: white; color: #4f46e5; padding: 2px 8px; border-radius: 4px; margin-top: 5px; }

.ticket-right { flex: 1; padding: 20px; display: flex; flex-direction: column; }
.ticket-header { font-size: 0.7rem; font-weight: 800; opacity: 0.8; letter-spacing: 1px; margin-bottom: 8px; }
.ticket-code-wrap { display: flex; align-items: center; justify-content: space-between; margin-bottom: 15px; }
.ticket-code { font-family: 'Courier New', monospace; font-size: 1.2rem; font-weight: 900; letter-spacing: 1px; }

.ticket-body { font-size: 0.75rem; opacity: 0.9; height: 40px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; line-height: 1.4; margin-bottom: auto; }

.ticket-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 10px; border-top: 1px solid rgba(255, 255, 255, 0.2); }
.ticket-expiry, .ticket-min { font-size: 0.6rem; font-weight: 700; }

.ticket-notches { position: absolute; bottom: 0; left: 0; width: 100%; display: flex; justify-content: space-around; transform: translateY(5px); }
.ticket-notches span { width: 10px; height: 10px; background: #f8fafc; border-radius: 50%; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputCode       = document.getElementById('inputCode');
    const inputDesc       = document.getElementById('inputDesc');
    const inputType       = document.getElementById('inputType');
    const inputValue       = document.getElementById('inputValue');
    const inputMin        = document.getElementById('inputMin');
    const inputExpiry     = document.getElementById('inputExpiry');
    const inputCourse     = document.getElementById('inputCourse');
    
    // Preview Elements
    const previewCode     = document.getElementById('previewCode');
    const previewDesc     = document.getElementById('previewDesc');
    const previewValue    = document.getElementById('previewValue');
    const previewSymbol   = document.getElementById('previewSymbol');
    const previewExpiry   = document.getElementById('previewExpiry');
    const previewMin      = document.getElementById('previewMin');
    const previewCourse   = document.querySelector('.ticket-header');
    const typeBtnSymbol   = document.getElementById('typeSymbol');
    const maxDiscountRow  = document.getElementById('maxDiscountRow');

    function updatePreview() {
        previewCode.textContent = inputCode.value || 'COUPON_CODE';
        previewDesc.textContent = inputDesc.value || 'Get an exclusive discount on professional IT courses.';
        previewValue.textContent = inputValue.value || '0';
        previewMin.textContent = inputMin.value || '0';
        
        previewSymbol.textContent = inputType.value === 'percentage' ? '%' : '';
        typeBtnSymbol.textContent = inputType.value === 'percentage' ? '%' : '&#8377;';
        
        if (inputType.value === 'flat') {
            previewValue.textContent = '&#8377;' + (inputValue.value || '0');
            maxDiscountRow.style.display = 'none';
        } else {
            maxDiscountRow.style.display = 'block';
        }

        if (inputExpiry.value) {
            const date = new Date(inputExpiry.value);
            previewExpiry.textContent = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        } else {
            previewExpiry.textContent = 'NEVER';
        }

        const courseText = inputCourse.options[inputCourse.selectedIndex].text;
        previewCourse.textContent = inputCourse.value ? 'VALID FOR: ' + courseText.substring(0, 20).toUpperCase() : 'VALID FOR ANY COURSE';
    }

    [inputCode, inputDesc, inputType, inputValue, inputMin, inputExpiry, inputCourse].forEach(el => {
        el.addEventListener('input', updatePreview);
        el.addEventListener('change', updatePreview);
    });

    window.generateRandomCode = function() {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // No zero/O
        let code = '';
        for (let i = 0; i < 8; i++) {
            code += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        inputCode.value = 'DEAL-' + code;
        updatePreview();
    };
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
