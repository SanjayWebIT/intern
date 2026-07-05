<?php
// demo_task_complete.php
// This script creates a demo student, a task-based course, and marks a task as complete.

require_once __DIR__ . '/includes/config.php';

try {
    echo "<pre>\n";
    echo "--- DEMO TASK COMPLETION SETUP ---\n\n";

    // 1. Ensure Demo Student Exists
    $email = 'demo_student@example.com';
    $password = 'password';
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'student')");
        $stmt->execute(['Rahul Sharma (Demo)', $email, $hash]);
        $user_id = $pdo->lastInsertId();
        echo "✅ Created Demo Student: $email\n";
    } else {
        $user_id = $user['id'];
        echo "ℹ️ Using existing Demo Student: $email\n";
    }

    // 2. Ensure a Task-Based Internship exists
    $stmt = $pdo->prepare("SELECT id, title FROM courses WHERE teaching_mode = 'task' LIMIT 1");
    $stmt->execute();
    $course = $stmt->fetch();

    if (!$course) {
        // Create one if none exists
        $stmt = $pdo->prepare("INSERT INTO courses (title, description, instructor_id, teaching_mode, duration_weeks, required_tasks, price, status) VALUES (?, ?, ?, 'task', ?, ?, 0, 'published')");
        $stmt->execute([
            "Full Stack Development Internship",
            "A professional 6-week internship program.",
            1, // Assuming admin id is 1
            6,
            1
        ]);
        $course_id = $pdo->lastInsertId();
        $course_title = "Full Stack Development Internship";
        echo "✅ Created Task-Based Course: $course_title\n";
    } else {
        $course_id = $course['id'];
        $course_title = $course['title'];
        echo "ℹ️ Using existing Course: $course_title\n";
    }

    // 3. Enroll the student if not already enrolled
    $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$user_id, $course_id]);
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, progress_percent) VALUES (?, ?, 0)");
        $stmt->execute([$user_id, $course_id]);
        echo "✅ Enrolled student in $course_title\n";
    } else {
        echo "ℹ️ Student already enrolled.\n";
    }

    // 4. Create Demo Tasks
    $tasks_data = [
        [1, "Environment Setup", "Install VS Code, Node.js, and Git. Setup your local development environment."],
        [2, "HTML & CSS Basics", "Build a responsive landing page using semantic HTML and custom CSS."],
        [3, "JavaScript Fundamentals", "Implement interactive features like form validation and dynamic content loading."],
        [4, "Database Schema Design", "Create an ER diagram and SQL schema for a blogging platform."],
        [5, "API Development", "Build RESTful APIs using Node.js or PHP for user authentication and CRUD operations."],
        [6, "Final Deployment", "Deploy your application to a cloud platform and perform final testing."]
    ];

    $task_ids = [];
    foreach ($tasks_data as $t) {
        $stmt = $pdo->prepare("SELECT id FROM internship_tasks WHERE course_id = ? AND title = ?");
        $stmt->execute([$course_id, $t[1]]);
        $task = $stmt->fetch();

        if (!$task) {
            $stmt = $pdo->prepare("INSERT INTO internship_tasks (course_id, week_number, title, description) VALUES (?, ?, ?, ?)");
            $stmt->execute([$course_id, $t[0], $t[1], $t[2]]);
            $task_ids[] = $pdo->lastInsertId();
            echo "✅ Created Task: $t[1]\n";
        } else {
            $task_ids[] = $task['id'];
            echo "ℹ️ Using existing Task: $t[1]\n";
        }
    }

    // 5. MARK ALL TASKS AS COMPLETE (Method: Approved Submission)
    $dummy_comments = "I have successfully completed this task. Attached are the screenshots and source code links. " . str_repeat("This is a demo comment to meet the 200 word requirement if needed. ", 20);

    foreach ($task_ids as $tid) {
        $stmt = $pdo->prepare("SELECT id FROM task_submissions WHERE task_id = ? AND user_id = ?");
        $stmt->execute([$tid, $user_id]);
        $submission = $stmt->fetch();

        if (!$submission) {
            $stmt = $pdo->prepare("INSERT INTO task_submissions (task_id, user_id, file_path, student_comments, status, feedback, reviewed_by, submitted_at) VALUES (?, ?, ?, ?, 'approved', 'Great work on this task!', 'admin', NOW())");
            $stmt->execute([$tid, $user_id, 'uploads/submissions/demo_work.zip', $dummy_comments]);
            echo "✅ Task ID $tid marked as COMPLETE.\n";
        } else {
            $stmt = $pdo->prepare("UPDATE task_submissions SET status = 'approved', feedback = 'Approved by system.' WHERE task_id = ? AND user_id = ?");
            $stmt->execute([$tid, $user_id]);
            echo "✅ Task ID $tid updated to APPROVED.\n";
        }
    }

    // 6. Trigger Certificate Logic (Optional but good for demo)
    if (function_exists('checkAndGenerateCertificate')) {
        checkAndGenerateCertificate($user_id, $course_id);
        echo "ℹ️ Certificate check triggered.\n";
    }

    echo "\n--- SETUP COMPLETE ---\n";
    echo "You can now login as:\n";
    echo "User: $email\n";
    echo "Pass: $password\n";
    echo "Course: $course_title\n";
    echo "Task: $task_title (Status: Completed/Approved)\n";
    echo "---------------------------------\n";
    echo "</pre>";

} catch (Exception $e) {
    echo "<div style='color:red;'>ERROR: " . $e->getMessage() . "</div>";
}
