<?php
require_once __DIR__ . '/includes/config.php';

$email = 'demo_student@example.com';
$password = 'password';
$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    // Delete existing
    $pdo->prepare("DELETE FROM users WHERE email = ?")->execute([$email]);
    
    // Insert new
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, is_active) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['Rahul Sharma (Demo)', $email, $hash, 'student', 1]);
    $user_id = $pdo->lastInsertId();
    
    // Find a course
    $course = $pdo->query("SELECT id FROM courses LIMIT 1")->fetch();
    if ($course) {
        $course_id = $course['id'];
        $pdo->prepare("INSERT IGNORE INTO enrollments (user_id, course_id, progress_percent, completed_at) VALUES (?, ?, 100, NOW())")
            ->execute([$user_id, $course_id]);
            
        // Final sanity check
        echo "<h1>SUCCESS!</h1>";
        echo "<p>User <strong>$email</strong> has been recreated.</p>";
        echo "<p>Password is <strong>$password</strong></p>";
        echo "<p>Course ID: $course_id (Completed)</p>";
        echo "<hr><a href='auth/login.php'>Go to Login Page</a>";
    } else {
        echo "User created but no courses found to enroll in.";
    }

} catch (Exception $e) {
    echo "<h1>ERROR</h1>" . $e->getMessage();
}
?>
