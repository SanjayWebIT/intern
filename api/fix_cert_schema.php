<?php
// api/fix_cert_schema.php
require_once __DIR__ . '/../includes/config.php';
try {
    // 1. Check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM certificates LIKE 'status'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE certificates ADD COLUMN status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'");
        $pdo->exec("UPDATE certificates SET status = 'approved'"); // Approve existing ones
        echo "Column 'status' added successfully.\n";
    } else {
        echo "Column 'status' already exists.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
