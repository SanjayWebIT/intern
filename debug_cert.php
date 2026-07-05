<?php
require_once __DIR__ . '/includes/config.php';
echo "Checking Project & Cert Logic...\n";

$course_id = 1; // Assuming course 1
$user_id = 1;   // Assuming user 1

// 1. Projects for course
$stmt = $pdo->prepare("SELECT * FROM projects WHERE course_id = ?");
$stmt->execute([$course_id]);
$project = $stmt->fetch();
if ($project) {
    echo "Found Project: " . $project['title'] . "\n";
    
    // 2. Submissions
    $stmt = $pdo->prepare("SELECT * FROM project_submissions WHERE project_id = ? AND user_id = ?");
    $stmt->execute([$project['id'], $user_id]);
    $sub = $stmt->fetch();
    if ($sub) {
        echo "Found Submission: Status = " . $sub['status'] . "\n";
    } else {
        echo "No Submission found for User $user_id.\n";
    }
} else {
    echo "No Project task for Course $course_id.\n";
}

// 3. Enrollment progress
$stmt = $pdo->prepare("SELECT progress_percent FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$user_id, $course_id]);
$prog = $stmt->fetchColumn();
echo "Progress: " . ($prog ?? '0') . "%\n";

// 4. Certificate Record
$stmt = $pdo->prepare("SELECT * FROM certificates WHERE user_id = ? AND course_id = ?");
$stmt->execute([$user_id, $course_id]);
$cert = $stmt->fetch();
if ($cert) {
    echo "CERTIFICATE EXISTS: " . $cert['unique_code'] . "\n";
} else {
    echo "CERTIFICATE MISSING.\n";
}
