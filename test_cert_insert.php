<?php
require_once __DIR__ . '/includes/config.php';
session_start();

$user_id = $_GET['user_id'] ?? 4; // Default to student
$course_id = $_GET['course_id'] ?? 1;

echo "<h1>Manual Cert Generator</h1>";
echo "User: $user_id | Course: $course_id <br>";

try {
    $code = 'DEBUG-' . strtoupper(uniqid());
    $stmt = $pdo->prepare("INSERT INTO certificates (user_id, course_id, unique_code) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $course_id, $code]);
    echo "SUCCESS! Cert generated: $code";
} catch (Exception $e) {
    echo "FAILED: " . $e->getMessage();
}
