<?php
// create_test_flow.php
require_once __DIR__ . '/includes/config.php';

try {
    // 1. Create a new Student
    $name = "Test Student " . rand(100, 999);
    $email = "student" . rand(1000, 9999) . "@example.com";
    $password = password_hash('password', PASSWORD_DEFAULT);
    $role = 'student';

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $email, $password, $role]);
    $user_id = $pdo->lastInsertId();
    echo "User Created: $name ($email)\n";

    // 2. Find a course
    $course = $pdo->query("SELECT id, title FROM courses LIMIT 1")->fetch();
    if (!$course) {
        die("No courses found. Please create a course first.");
    }
    $course_id = $course['id'];
    echo "Enrolling in: " . $course['title'] . "\n";

    // 3. Enroll and set progress to 100%
    $stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, progress_percent) VALUES (?, ?, 100)");
    $stmt->execute([$user_id, $course_id]);
    echo "Enrollment complete (100% progress)\n";

    // 4. Handle Project (since it's now a requirement)
    $stmt = $pdo->prepare("SELECT id FROM projects WHERE course_id = ?");
    $stmt->execute([$course_id]);
    $project = $stmt->fetch();

    if ($project) {
        $project_id = $project['id'];
        $zip_path = 'uploads/projects/test_demo.zip';
        // Create dummy zip if not exists
        if (!is_dir('uploads/projects')) mkdir('uploads/projects', 0777, true);
        file_put_contents($zip_path, 'dummy content');

        $stmt = $pdo->prepare("INSERT INTO project_submissions (project_id, user_id, zip_file, status) VALUES (?, ?, ?, 'completed')");
        $stmt->execute([$project_id, $user_id, $zip_path]);
        echo "Project submitted and marked as 'completed' (Approved)\n";
    }

    echo "\nSuccess! You can now login with:\n";
    echo "Email: $email\n";
    echo "Password: password\n";
    echo "\nAfter login, the certificate will be waiting in the 'Certificates' section.";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
