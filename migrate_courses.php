<?php
require_once __DIR__ . '/includes/config.php';

try {
    // Add required_tasks column to courses
    $pdo->exec("ALTER TABLE courses ADD COLUMN IF NOT EXISTS required_tasks INT DEFAULT 3");
    
    echo "Migration successful: Added 'required_tasks' column to 'courses' table.";
} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage();
}
