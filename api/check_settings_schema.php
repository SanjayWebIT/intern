<?php
// api/check_settings_schema.php
require_once __DIR__ . '/../includes/config.php';
$cols = $pdo->query("DESCRIBE certificate_settings")->fetchAll(PDO::FETCH_ASSOC);
print_r($cols);
