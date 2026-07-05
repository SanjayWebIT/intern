<?php
// api/fix_project_feedback.php
require_once __DIR__ . '/../includes/config.php';
try {
    $pdo->exec("ALTER TABLE project_submissions ADD COLUMN IF NOT EXISTS feedback TEXT AFTER zip_file");
    echo "Column 'feedback' added to project_submissions successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
