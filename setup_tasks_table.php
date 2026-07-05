<?php
require 'includes/config.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS internship_tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NOT NULL,
        week_number INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT NULL,
        objectives TEXT NULL,
        deliverables TEXT NULL,
        deadline DATETIME NULL,
        reference_file VARCHAR(255) NULL,
        status ENUM('draft', 'published') DEFAULT 'draft',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $pdo->exec($sql);
    echo "Table internship_tasks verified/created successfully.\n";
    
    // Also try altering to add columns just in case it existed but was missing them
    $cols = [
        "status ENUM('draft', 'published') DEFAULT 'draft'",
        "objectives TEXT NULL",
        "deliverables TEXT NULL",
        "deadline DATETIME NULL",
        "reference_file VARCHAR(255) NULL"
    ];
    
    foreach ($cols as $col) {
        try {
            $pdo->exec("ALTER TABLE internship_tasks ADD COLUMN $col");
            echo "Added column: $col\n";
        } catch (Exception $e) {
            // Column exists or other error, ignore
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
