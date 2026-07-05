<?php
// api/migrate_approval_system.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    die('Unauthorized');
}

try {
    // 1. Add status to certificates
    $pdo->exec("ALTER TABLE certificates ADD COLUMN IF NOT EXISTS status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'");

    // 2. Add template_bg to certificate_settings
    $pdo->exec("ALTER TABLE certificate_settings ADD COLUMN IF NOT EXISTS template_bg VARCHAR(255) DEFAULT NULL");
    
    // 3. Mark existing certificates as approved (so current users don't get locked out)
    $pdo->exec("UPDATE certificates SET status = 'approved'");

    echo "Migration Successful!";
} catch (PDOException $e) {
    echo "Migration Failed: " . $e->getMessage();
}
