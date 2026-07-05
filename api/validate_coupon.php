<?php
// api/validate_coupon.php — AJAX endpoint for coupon validation
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';

if (!isLoggedIn() || !hasRole('student')) {
    echo json_encode(['valid' => false, 'message' => 'You must be logged in as a student.']);
    exit;
}

$code      = strtoupper(trim($_POST['code']      ?? ''));
$course_id = (int)($_POST['course_id'] ?? 0);
$user_id   = $_SESSION['user_id'];

if ($code === '' || $course_id <= 0) {
    echo json_encode(['valid' => false, 'message' => 'Invalid request.']);
    exit;
}

// Fetch course price
$stmt = $pdo->prepare("SELECT price FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();
if (!$course) {
    echo json_encode(['valid' => false, 'message' => 'Course not found.']);
    exit;
}
$original_price = (float)$course['price'];

// Fetch coupon
$stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1");
$stmt->execute([$code]);
$coupon = $stmt->fetch();

if (!$coupon) {
    echo json_encode(['valid' => false, 'message' => '❌ Invalid or inactive coupon code.']);
    exit;
}

// ── Validations ──────────────────────────────────────────────────────

// 1. Expiry
if ($coupon['valid_until'] && date('Y-m-d') > $coupon['valid_until']) {
    echo json_encode(['valid' => false, 'message' => '⏰ This coupon has expired.']);
    exit;
}

// 2. Valid from
if ($coupon['valid_from'] && date('Y-m-d') < $coupon['valid_from']) {
    echo json_encode(['valid' => false, 'message' => '📅 This coupon is not yet active.']);
    exit;
}

// 3. Max uses
if ($coupon['max_uses'] !== null && $coupon['used_count'] >= $coupon['max_uses']) {
    echo json_encode(['valid' => false, 'message' => '🚫 This coupon has reached its usage limit.']);
    exit;
}

// 4. Course restriction
if ($coupon['course_id'] !== null && (int)$coupon['course_id'] !== $course_id) {
    echo json_encode(['valid' => false, 'message' => '🔒 This coupon is not valid for this course.']);
    exit;
}

// 5. Minimum order
if ($original_price < (float)$coupon['min_order_amount']) {
    echo json_encode([
        'valid'   => false,
        'message' => '🛒 Minimum order amount of &#8377;' . number_format($coupon['min_order_amount'], 0) . ' required for this coupon.'
    ]);
    exit;
}

// 6. Already used by this user for this course
$chk = $pdo->prepare("SELECT id FROM coupon_uses WHERE coupon_id = ? AND user_id = ? AND course_id = ?");
$chk->execute([$coupon['id'], $user_id, $course_id]);
if ($chk->fetch()) {
    echo json_encode(['valid' => false, 'message' => '⚠️ You have already used this coupon for this course.']);
    exit;
}

// ── Calculate Discount ───────────────────────────────────────────────
$discount = 0.0;
if ($coupon['type'] === 'percentage') {
    $discount = ($original_price * $coupon['discount_value']) / 100;
    if ($coupon['max_discount'] !== null) {
        $discount = min($discount, (float)$coupon['max_discount']);
    }
} else { // flat
    $discount = min((float)$coupon['discount_value'], $original_price);
}

$discount    = round($discount, 2);
$final_price = max(0, $original_price - $discount);
$final_paise = to_paise($final_price);

echo json_encode([
    'valid'          => true,
    'message'        => '✅ Coupon applied! You save &#8377;' . number_format($discount, 0),
    'coupon_id'      => $coupon['id'],
    'coupon_code'    => $coupon['code'],
    'type'           => $coupon['type'],
    'discount_value' => $coupon['discount_value'],
    'discount_label' => $coupon['type'] === 'percentage'
                        ? $coupon['discount_value'] . '% OFF'
                        : '&#8377;' . number_format($coupon['discount_value'], 0) . ' OFF',
    'original_price' => $original_price,
    'discount'       => $discount,
    'final_price'    => $final_price,
    'final_paise'    => $final_paise,
    'description'    => $coupon['description'],
]);
