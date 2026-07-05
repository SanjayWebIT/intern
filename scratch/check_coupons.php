<?php
require_once __DIR__ . '/../includes/config.php';
$stmt = $pdo->query("DESCRIBE coupons");
$cols = $stmt->fetchAll();
echo "Coupons table schema:\n";
foreach ($cols as $col) {
    echo $col['Field'] . " - " . $col['Type'] . "\n";
}

$stmt = $pdo->query("SELECT * FROM coupons LIMIT 5");
$rows = $stmt->fetchAll();
echo "\nSample coupons:\n";
foreach ($rows as $row) {
    print_r($row);
}
unlink(__FILE__);
