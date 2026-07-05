<?php
// student/certificate.php — Redundant file, redirecting to view_certificate.php
require_once __DIR__ . '/../includes/config.php';

$course_id = $_GET['course_id'] ?? ($_GET['id'] ?? null);
if ($course_id) {
    header("Location: view_certificate.php?course_id=" . $course_id);
    exit;
} else {
    header("Location: certificates.php");
    exit;
}
