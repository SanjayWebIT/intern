<?php
require 'includes/config.php';
try {
    $stmt = $pdo->prepare("INSERT INTO internship_tasks (course_id, week_number, title, description, objectives, deliverables, deadline, reference_file, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'draft')");
    $stmt->execute([2, 1, 'Test', 'Test desc', 'Obj', 'Del', null, '']);
    echo "SUCCESS";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
