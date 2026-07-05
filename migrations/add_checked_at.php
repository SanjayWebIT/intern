<?php
require_once __DIR__ . '/../includes/config.php';

try {
    $pdo->exec("ALTER TABLE task_submissions ADD COLUMN checked_at TIMESTAMP NULL DEFAULT NULL");
    echo "Added checked_at successfully.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column checked_at already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
?>
