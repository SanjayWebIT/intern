<?php
require_once __DIR__ . '/../includes/config.php';
$cols = $pdo->query("SHOW COLUMNS FROM courses")->fetchAll(PDO::FETCH_COLUMN);
echo json_encode($cols);
