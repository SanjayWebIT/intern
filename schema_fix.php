<?php
require_once __DIR__ . '/includes/config.php';

function columnExists($pdo, $table, $column) {
    $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $stmt->fetch() !== false;
}

try {
    if (!columnExists($pdo, 'task_submissions', 'checked_at')) {
        $pdo->exec("ALTER TABLE task_submissions ADD COLUMN checked_at TIMESTAMP NULL DEFAULT NULL");
        echo "Added checked_at to task_submissions.\n";
    }
    
    if (!columnExists($pdo, 'courses', 'approval_authority')) {
        $pdo->exec("ALTER TABLE courses ADD COLUMN approval_authority ENUM('admin','instructor','both') DEFAULT 'admin'");
        echo "Added approval_authority to courses.\n";
    }

    if (!columnExists($pdo, 'task_submissions', 'reviewed_by')) {
        $pdo->exec("ALTER TABLE task_submissions ADD COLUMN reviewed_by ENUM('admin','instructor') DEFAULT NULL");
        echo "Added reviewed_by to task_submissions.\n";
    }

    echo "Schema check completed.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
