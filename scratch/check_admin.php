<?php
require_once __DIR__ . '/../includes/config.php';
$stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE email = 'demo_admin@skillgrow.com'");
$stmt->execute();
$user = $stmt->fetch();
if ($user) {
    echo "User found: " . print_r($user, true);
} else {
    echo "User demo_admin@skillgrow.com NOT found.";
    // Re-create it just in case
    $pass = password_hash('password123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES ('Demo Admin', 'demo_admin@skillgrow.com', ?, 'admin')")
        ->execute([$pass]);
    echo "\nRe-created demo_admin@skillgrow.com with password123";
}
unlink(__FILE__);
