<?php
// api/check_enrollments.php
require_once __DIR__ . '/../includes/config.php';
$enrolls = $pdo->query("SELECT * FROM enrollments")->fetchAll(PDO::FETCH_ASSOC);
print_r($enrolls);
