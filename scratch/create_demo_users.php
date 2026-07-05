<?php
require_once __DIR__ . '/../includes/config.php';

$roles = ['admin', 'instructor', 'student'];
$demo_users = [];

foreach ($roles as $role) {
    $email = "demo_$role@skillgrow.com";
    $pass  = "password123";
    $hash  = password_hash($pass, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if (!$stmt->fetch()) {
        $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)")
            ->execute([ucfirst($role) . " Demo", $email, $hash, $role]);
        $demo_users[] = "$role created";
    } else {
        $demo_users[] = "$role exists";
    }
}

echo implode(", ", $demo_users);
