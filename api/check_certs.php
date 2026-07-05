<?php
// api/check_certs.php
require_once __DIR__ . '/../includes/header.php';
$certs = $pdo->query("SELECT * FROM certificates")->fetchAll();
echo "Total Certs: " . count($certs) . "\n";
foreach($certs as $c) {
    echo "ID: {$c['id']}, User: {$c['user_id']}, Course: {$c['course_id']}, Status: {$c['status']}\n";
}
