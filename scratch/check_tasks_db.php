<?php
require_once 'includes/config.php';
$stmt = $pdo->query("DESCRIBE task_submissions");
print_r($stmt->fetchAll());
