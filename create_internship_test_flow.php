<?php
// create_internship_test_flow.php
// This script automatically creates a test student, enrolls them in a task-based internship,
// submits and approves all required tasks, submits a capstone project, and generates a certificate.

require_once __DIR__ . '/includes/config.php';

try {
    echo "<pre>\n";
    // 1. Create a new Student
    $name = "Intern Student " . rand(100, 999);
    $email = "intern" . rand(1000, 9999) . "@example.com";
    $password = password_hash('password', PASSWORD_DEFAULT);
    $role = 'student';

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $email, $password, $role]);
    $user_id = $pdo->lastInsertId();
    echo "1. User Created: $name ($email)\n";

    // 2. Find an internship (task-based course)
    $course = $pdo->query("SELECT id, title, required_tasks FROM courses WHERE teaching_mode = 'task' LIMIT 1")->fetch();
    if (!$course) {
        die("No internship (task-based courses) found. Please run add_sample_internship.php first.");
    }
    $course_id = $course['id'];
    echo "2. Enrolling in Internship: " . $course['title'] . "\n";

    // 3. Enroll
    $stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, progress_percent, enrolled_at) VALUES (?, ?, 100, NOW())");
    $stmt->execute([$user_id, $course_id]);
    echo "3. Enrollment complete.\n";

    // 4. Find tasks and submit/approve them
    $stmt = $pdo->prepare("SELECT id, title FROM internship_tasks WHERE course_id = ?");
    $stmt->execute([$course_id]);
    $tasks = $stmt->fetchAll();

    if (empty($tasks)) {
        echo "   -> No tasks found for this internship. Skipping task approval.\n";
    } else {
        $t_stmt = $pdo->prepare("INSERT INTO task_submissions (task_id, user_id, file_path, student_comments, status, feedback, submitted_at) VALUES (?, ?, ?, ?, 'approved', 'Great work!', NOW())");
        foreach ($tasks as $t) {
            $t_stmt->execute([$t['id'], $user_id, 'uploads/submissions/dummy_task.zip', 'This is a sample 200 word submission to bypass validation. ' . str_repeat('dummy ', 190)]);
            echo "   -> Task Approved: " . $t['title'] . "\n";
        }
        echo "4. All " . count($tasks) . " tasks submitted and approved.\n";
    }

    // 5. Handle Capstone Project (if exists)
    $stmt = $pdo->prepare("SELECT id FROM projects WHERE course_id = ?");
    $stmt->execute([$course_id]);
    $project = $stmt->fetch();

    if ($project) {
        $project_id = $project['id'];
        $zip_path = 'uploads/projects/test_demo.zip';
        if (!is_dir('uploads/projects')) mkdir('uploads/projects', 0777, true);
        if (!file_exists($zip_path)) file_put_contents($zip_path, 'dummy content');

        $stmt = $pdo->prepare("INSERT INTO project_submissions (project_id, user_id, zip_file, status, submitted_at) VALUES (?, ?, ?, 'completed', NOW())");
        $stmt->execute([$project_id, $user_id, $zip_path]);
        echo "5. Capstone Project submitted and marked as 'completed'.\n";
    } else {
        echo "5. No capstone project required for this internship.\n";
    }

    // 6. Generate the Final Certificate
    // This requires checkAndGenerateCertificate function which is in config.php
    checkAndGenerateCertificate($user_id, $course_id);

    $stmt = $pdo->prepare("SELECT status, unique_code FROM certificates WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$user_id, $course_id]);
    $cert = $stmt->fetch();

    if ($cert) {
        // Automatically approve the certificate for the demo flow
        $pdo->prepare("UPDATE certificates SET status = 'approved' WHERE user_id = ? AND course_id = ?")->execute([$user_id, $course_id]);
        echo "6. Certificate generated and APPROVED. (Code: " . $cert['unique_code'] . ")\n";
    } else {
        echo "6. Warning: Certificate was not generated.\n";
    }

    echo "\n-------------------------------------------------\n";
    echo "SUCCESS! The internship flow is complete.\n";
    echo "You can now login to check the final certificate:\n";
    echo "Email: $email\n";
    echo "Password: password\n";
    echo "Login URL: /auth/login.php\n";
    echo "-------------------------------------------------\n";
    echo "</pre>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
