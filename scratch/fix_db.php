<?php
require_once __DIR__ . '/../includes/config.php';

try {
    // Add columns if they don't exist
    $cols = $pdo->query("SHOW COLUMNS FROM task_submissions")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('checked_at', $cols)) {
        $pdo->exec("ALTER TABLE task_submissions ADD COLUMN checked_at TIMESTAMP NULL DEFAULT NULL");
    }
    if (!in_array('file_path', $cols)) {
        $pdo->exec("ALTER TABLE task_submissions ADD COLUMN file_path VARCHAR(255)");
    }
    if (!in_array('feedback', $cols)) {
        $pdo->exec("ALTER TABLE task_submissions ADD COLUMN feedback TEXT");
    }
    if (!in_array('student_comments', $cols)) {
        $pdo->exec("ALTER TABLE task_submissions ADD COLUMN student_comments TEXT");
    }

    echo "Migration Success!";
} catch (Exception $e) {
    echo "Migration Error: " . $e->getMessage();
}
