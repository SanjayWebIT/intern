<?php
require_once __DIR__ . '/../includes/config.php';
$stmt = $pdo->query("SELECT * FROM coupons");
$coupons = $stmt->fetchAll();
echo json_encode($coupons, JSON_PRETTY_PRINT);
unlink(__FILE__);
