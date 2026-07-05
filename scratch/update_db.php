<?php
require_once __DIR__ . '/../includes/config.php';

try {
    // Update internship_tasks
    $pdo->exec("ALTER TABLE internship_tasks ADD COLUMN IF NOT EXISTS objectives TEXT");
    $pdo->exec("ALTER TABLE internship_tasks ADD COLUMN IF NOT EXISTS deliverables TEXT");
    
    // Add Institute support (Multi-tenant foundation)
    $pdo->exec("ALTER TABLE courses ADD COLUMN IF NOT EXISTS institute_id INT DEFAULT 0");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS institute_id INT DEFAULT 0");
    
    // Create institutes table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS institutes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        domain VARCHAR(255),
        logo_path VARCHAR(255),
        settings JSON,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    echo "Database updated successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
