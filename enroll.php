<?php
// enroll.php
require_once __DIR__ . '/includes/config.php';

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

if (!hasRole('student')) {
    die("Only students can enroll in courses.");
}

$course_id = $_GET['id'] ?? null;
if (!$course_id) {
    redirect('courses.php');
}

$stmt = $pdo->prepare("SELECT price FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    redirect('courses.php');
}

if ($course['price'] > 0) {
    // Redirect to checkout for paid courses
    redirect('checkout.php?id=' . $course_id);
}

// Check if already enrolled
$stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$_SESSION['user_id'], $course_id]);
if ($stmt->fetch()) {
    redirect('student/player.php?course_id=' . $course_id);
}

// Enroll for free
$stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, progress_percent) VALUES (?, ?, 0)");
if ($stmt->execute([$_SESSION['user_id'], $course_id])) {
    redirect('student/player.php?course_id=' . $course_id);
} else {
    die("Failed to enroll. Please try again later.");
}
?>
