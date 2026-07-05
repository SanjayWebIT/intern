<?php
require_once __DIR__ . '/includes/config.php';

$email = 'demo_student@example.com';
$password = 'password';
$hash = password_hash($password, PASSWORD_DEFAULT);

// Delete if exists and recreate
$pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$email]);

$stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, is_active) VALUES (?, ?, ?, ?, ?)");
if ($stmt->execute(['Rahul Sharma (Demo)', $email, $hash, 'student', 1])) {
    echo "SUCCESS: User '$email' created with password '$password'.\n";
    echo "Hash used: $hash\n";
    
    // Enroll them too
    $user_id = $pdo->lastInsertId();
    $course_id = $pdo->query("SELECT id FROM courses LIMIT 1")->fetchColumn();
    if ($course_id) {
        $pdo->prepare("INSERT INTO enrollments (user_id, course_id, progress_percent, completed_at) VALUES (?, ?, 100, NOW())")
            ->execute([$user_id, $course_id]);
        echo "SUCCESS: Enrolled in course ID $course_id at 100%.\n";
    }
} else {
    echo "ERROR: Could not create user.\n";
}
?>
