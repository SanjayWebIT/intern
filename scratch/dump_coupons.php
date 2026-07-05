<?php
require_once __DIR__ . '/../includes/config.php';
try {
    $stmt = $pdo->query("SELECT * FROM coupons");
    $coupons = $stmt->fetchAll();
    file_put_contents(__DIR__ . '/coupons_dump.txt', print_r($coupons, true));
} catch (Exception $e) {
    file_put_contents(__DIR__ . '/coupons_dump.txt', $e->getMessage());
}
