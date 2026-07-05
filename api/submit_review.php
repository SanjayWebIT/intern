<?php
// api/submit_review.php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to submit a review.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$course_id = (int)($_POST['course_id'] ?? 0);
$rating    = (int)($_POST['rating']    ?? 0);
$comment   = trim($_POST['comment']    ?? '');
$user_id   = $_SESSION['user_id'];

if ($course_id <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields or invalid rating.']);
    exit;
}

// 1. Check if user is enrolled
$stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$user_id, $course_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'You must be enrolled in the course to leave a review.']);
    exit;
}

try {
    // 2. Insert or Update review (Upsert)
    $stmt = $pdo->prepare("
        INSERT INTO reviews (course_id, user_id, rating, comment) 
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = NOW()
    ");
    $stmt->execute([$course_id, $user_id, $rating, $comment]);

    echo json_encode(['success' => true, 'message' => 'Thank you! Your review has been submitted.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
