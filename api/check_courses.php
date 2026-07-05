<?php
// api/check_courses.php
require_once __DIR__ . '/../includes/config.php';
$courses = $pdo->query("SELECT id, title FROM courses")->fetchAll(PDO::FETCH_ASSOC);
print_r($courses);
