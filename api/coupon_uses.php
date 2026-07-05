<?php
// api/coupon_uses.php — admin AJAX: fetch usage records for a coupon
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    echo json_encode([]); exit;
}

$coupon_id = (int)($_GET['coupon_id'] ?? 0);
if (!$coupon_id) { echo json_encode([]); exit; }

$stmt = $pdo->prepare("
    SELECT cu.discount_amount, cu.used_at,
           u.name AS user_name, u.email,
           c.title AS course_title
    FROM coupon_uses cu
    JOIN users u   ON cu.user_id   = u.id
    JOIN courses c ON cu.course_id = c.id
    WHERE cu.coupon_id = ?
    ORDER BY cu.used_at DESC
");
$stmt->execute([$coupon_id]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
