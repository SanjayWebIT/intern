<?php
// api/list_tables.php
require_once __DIR__ . '/../includes/config.php';
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
print_r($tables);
