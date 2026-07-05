<?php
// api/check_projects.php
require_once __DIR__ . '/../includes/config.php';
$projects = $pdo->query("SELECT * FROM projects")->fetchAll(PDO::FETCH_ASSOC);
print_r($projects);
