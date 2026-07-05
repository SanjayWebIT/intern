<?php
require_once 'includes/config.php';

// 1. Create the Course
$course_title = "Junior Full Stack Developer Intern";
$course_desc = "A comprehensive 6-week internship program covering project planning, frontend, backend, integration, testing, and deployment.";
$duration = 6;
$instructor_id = 1; // Assuming admin/default instructor

$stmt = $pdo->prepare("INSERT INTO courses (title, description, instructor_id, teaching_mode, duration_weeks, required_tasks, price, status) VALUES (?, ?, ?, 'task', ?, ?, 0, 'published')");
$stmt->execute([$course_title, $course_desc, $instructor_id, $duration, $duration]);
$course_id = $pdo->lastInsertId();

// 2. Add the 6 Tasks
$tasks = [
    [1, "Project Planning & Architecture", "Objective: Plan and design a web application.\nTask: Create project idea, features list, wireframes, and architecture diagram.", "PDF/DOCX report"],
    [2, "Frontend Development", "Objective: Build UI of the application.\nTask: Develop responsive pages (Landing, Dashboard, Detail).", "ZIP (source code + README)"],
    [3, "Backend Development", "Objective: Build APIs and database.\nTask: Create CRUD APIs and connect database.", "ZIP (backend code + API docs)"],
    [4, "Integration", "Objective: Connect frontend with backend.\nTask: Integrate APIs and test full application.", "ZIP + Demo video / Live link"],
    [5, "Testing & Optimization", "Objective: Test and improve performance.\nTask: Write test cases, debug errors, optimize code.", "ZIP (test files + report)"],
    [6, "Deployment & Reflection", "Objective: Deploy and analyze project.\nTask: Deploy app and write project reflection.", "ZIP (deployment guide + reflection report)"]
];

$t_stmt = $pdo->prepare("INSERT INTO internship_tasks (course_id, week_number, title, description) VALUES (?, ?, ?, ?)");

foreach ($tasks as $t) {
    $t_stmt->execute([$course_id, $t[0], $t[1], $t[2] . "\n\nDeliverable: " . $t[3]]);
}

echo "Sample Course created with ID: $course_id and 6 tasks added successfully.";
?>
