<?php
// api/describe_certs.php
require_once __DIR__ . '/../includes/config.php';
$cols = $pdo->query("DESCRIBE certificates")->fetchAll(PDO::FETCH_ASSOC);
print_r($cols);
