<?php
// api/check_project_subs.php
require_once __DIR__ . '/../includes/config.php';
$subs = $pdo->query("SELECT * FROM project_submissions")->fetchAll(PDO::FETCH_ASSOC);
print_r($subs);
