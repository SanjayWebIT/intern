<?php
require_once __DIR__ . '/../includes/config.php';
$stmt = $pdo->query("DESCRIBE payments");
$cols = $stmt->fetchAll();
foreach ($cols as $col) {
    echo $col['Field'] . " - " . $col['Type'] . "\n";
}
unlink(__FILE__);
