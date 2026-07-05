<?php
require_once 'includes/config.php';

try {
    // 1. Add student_comments to task_submissions
    $pdo->exec("ALTER TABLE task_submissions ADD COLUMN student_comments TEXT NULL AFTER file_path");
    echo "Added student_comments to task_submissions.<br>";
} catch (Exception $e) { echo "student_comments might already exist or: " . $e->getMessage() . "<br>"; }

try {
    // 2. Ensure unique key for task_id, user_id to support ON DUPLICATE KEY UPDATE
    $pdo->exec("ALTER TABLE task_submissions ADD UNIQUE KEY unique_task_user (task_id, user_id)");
    echo "Added UNIQUE KEY to task_submissions.<br>";
} catch (Exception $e) { echo "UNIQUE KEY might already exist or: " . $e->getMessage() . "<br>"; }

echo "Migration completed!";
