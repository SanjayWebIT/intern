<?php
// api/progress.php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !hasRole('student')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (isset($input['course_id']) && isset($input['progress'])) {
    $course_id = (int)$input['course_id'];
    $progress = (int)$input['progress'];

    // Ensure progress is not sent backwards by malicious request or logic bug
    $stmt = $pdo->prepare("SELECT progress_percent FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    $current = $stmt->fetchColumn();

    if ($current !== false && $progress > $current) {
        $progress = min($progress, 100); // Max 100
        $stmt = $pdo->prepare("UPDATE enrollments SET progress_percent = ? WHERE user_id = ? AND course_id = ?");
        if ($stmt->execute([$progress, $_SESSION['user_id'], $course_id])) {
            
            // If progress reached 100%, check if we can auto-generate a certificate record
            if ($progress == 100) {
                checkAndGenerateCertificate($_SESSION['user_id'], $course_id);
            }

            echo json_encode(['success' => true]);
            exit;
        }
    }
    
    // Return success true even if progress didn't increase to avoid UI errors, since it's already caught up
    echo json_encode(['success' => true, 'message' => 'No update needed']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid data']);
