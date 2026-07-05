<?php
/**
 * ADVANCED: Student API Endpoints
 * RESTful API for course progress, certificates, and student data
 * Place in api/student_api.php
 */

require_once __DIR__ . '/../includes/header.php';

// ── API Authentication ───────────────────────────────────────────
if (!isLoggedIn() || !hasRole('student')) {
    jsonResponse(['error' => 'Unauthorized'], 401);
}

// ── Parse Request ───────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];
$action = sanitizeInput($_GET['action'] ?? '');
$student_id = $_SESSION['user_id'];

// ── Rate Limiting ────────────────────────────────────────────────
$cache_key = "api_requests:$student_id:" . date('YmdH');
$requests = apcu_fetch($cache_key) ?: 0;

if ($requests > 100) { // 100 requests per hour
    jsonResponse(['error' => 'Rate limit exceeded'], 429);
}
apcu_store($cache_key, $requests + 1, 3600);

// ── Route Requests ──────────────────────────────────────────────
switch ($method) {
    case 'GET':
        handleGetRequest($action, $student_id);
        break;
    
    case 'POST':
        handlePostRequest($action, $student_id);
        break;
    
    case 'PUT':
        handlePutRequest($action, $student_id);
        break;
    
    default:
        jsonResponse(['error' => 'Method not allowed'], 405);
}

// ── GET Endpoints ───────────────────────────────────────────────
function handleGetRequest($action, $student_id) {
    global $pdo;
    
    switch ($action) {
        case 'courses':
            // Get student's enrolled courses with progress
            $courses = $pdo->prepare("
                SELECT c.id, c.title, c.description, c.category_id,
                       e.progress_percent, e.created_at as enrolled_at,
                       e.completed_at,
                       (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) as total_lessons,
                       (SELECT COUNT(*) FROM lesson_progress lp 
                        WHERE lp.user_id = ? AND lp.lesson_id IN 
                        (SELECT id FROM lessons WHERE course_id = c.id)) as completed_lessons
                FROM enrollments e
                JOIN courses c ON e.course_id = c.id
                WHERE e.user_id = ?
                ORDER BY e.created_at DESC
            ")->execute([$student_id, $student_id])->fetchAll();
            
            jsonResponse(['courses' => $courses]);
            break;

        case 'course_detail':
            // Get single course details with lessons
            $course_id = (int)($_GET['id'] ?? 0);
            $course = $pdo->prepare("
                SELECT c.*, 
                       e.progress_percent, e.created_at as enrolled_at,
                       (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as total_lessons
                FROM courses c
                JOIN enrollments e ON c.id = e.course_id
                WHERE e.user_id = ? AND c.id = ?
            ")->execute([$student_id, $course_id])->fetch();

            if (!$course) {
                jsonResponse(['error' => 'Course not found'], 404);
            }

            // Get lessons
            $lessons = $pdo->prepare("
                SELECT l.id, l.title, l.video_url, l.duration,
                       CASE WHEN lp.id IS NOT NULL THEN 1 ELSE 0 END as completed
                FROM lessons l
                LEFT JOIN lesson_progress lp ON l.id = lp.lesson_id AND lp.user_id = ?
                WHERE l.course_id = ?
                ORDER BY l.order ASC
            ")->execute([$student_id, $course_id])->fetchAll();

            jsonResponse([
                'course' => $course,
                'lessons' => $lessons
            ]);
            break;

        case 'progress':
            // Get overall learning progress
            $progress = $pdo->prepare("
                SELECT COUNT(DISTINCT e.course_id) as enrolled_courses,
                       COUNT(DISTINCT CASE WHEN e.completed_at IS NOT NULL THEN e.course_id END) as completed_courses,
                       COALESCE(AVG(e.progress_percent), 0) as avg_progress
                FROM enrollments e
                WHERE e.user_id = ?
            ")->execute([$student_id])->fetch();

            jsonResponse($progress);
            break;

        case 'certificates':
            // Get earned certificates
            $certs = $pdo->prepare("
                SELECT c.id, c.certificate_code, c.course_id, co.title,
                       c.issued_at, c.verified_at
                FROM certificates c
                JOIN courses co ON c.course_id = co.id
                WHERE c.user_id = ? AND c.status = 'issued'
                ORDER BY c.issued_at DESC
            ")->execute([$student_id])->fetchAll();

            jsonResponse(['certificates' => $certs]);
            break;

        case 'stats':
            // Get learning statistics
            $stats = $pdo->prepare("
                SELECT 
                    COUNT(DISTINCT e.course_id) as total_courses,
                    SUM(CASE WHEN e.completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed,
                    COALESCE(AVG(e.progress_percent), 0) as avg_progress,
                    SUM(l.duration) as total_hours,
                    (SELECT COUNT(*) FROM certificates WHERE user_id = ? AND status = 'issued') as certificates
                FROM enrollments e
                LEFT JOIN lessons l ON e.course_id = l.course_id
                WHERE e.user_id = ?
            ")->execute([$student_id, $student_id])->fetch();

            jsonResponse($stats);
            break;

        default:
            jsonResponse(['error' => 'Unknown action'], 400);
    }
}

// ── POST Endpoints ──────────────────────────────────────────────
function handlePostRequest($action, $student_id) {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'mark_lesson_complete':
            $lesson_id = (int)($input['lesson_id'] ?? 0);
            $course_id = (int)($input['course_id'] ?? 0);

            if (!$lesson_id || !$course_id) {
                jsonResponse(['error' => 'Missing lesson_id or course_id'], 400);
            }

            // Verify student is enrolled
            $enrolled = $pdo->prepare("
                SELECT id FROM enrollments 
                WHERE user_id = ? AND course_id = ?
            ")->execute([$student_id, $course_id])->fetch();

            if (!$enrolled) {
                jsonResponse(['error' => 'Not enrolled in course'], 403);
            }

            // Mark lesson complete
            $pdo->prepare("
                INSERT IGNORE INTO lesson_progress (user_id, lesson_id, completed_at)
                VALUES (?, ?, NOW())
            ")->execute([$student_id, $lesson_id]);

            // Update course progress
            $progress = $pdo->prepare("
                SELECT 
                    (SELECT COUNT(*) FROM lessons WHERE course_id = ?) as total,
                    (SELECT COUNT(*) FROM lesson_progress 
                     WHERE user_id = ? AND lesson_id IN 
                     (SELECT id FROM lessons WHERE course_id = ?)) as completed
            ")->execute([$course_id, $student_id, $course_id])->fetch();

            $progress_percent = $progress['total'] > 0 
                ? round(($progress['completed'] / $progress['total']) * 100) 
                : 0;

            $pdo->prepare("
                UPDATE enrollments 
                SET progress_percent = ?
                WHERE user_id = ? AND course_id = ?
            ")->execute([$progress_percent, $student_id, $course_id]);

            jsonResponse([
                'success' => true,
                'progress_percent' => $progress_percent,
                'completed' => $progress['completed'],
                'total' => $progress['total']
            ]);
            break;

        case 'submit_assignment':
            $course_id = (int)($input['course_id'] ?? 0);
            $submission_text = sanitizeInput($input['submission'] ?? '');

            if (!$course_id || empty($submission_text)) {
                jsonResponse(['error' => 'Missing required fields'], 400);
            }

            $submission_id = $pdo->prepare("
                INSERT INTO task_submissions 
                (user_id, course_id, submission_text, status, created_at)
                VALUES (?, ?, ?, 'pending', NOW())
            ")->execute([$student_id, $course_id, $submission_text])->lastInsertId();

            logEvent('info', 'Assignment submitted', [
                'submission_id' => $submission_id,
                'student_id' => $student_id
            ]);

            jsonResponse([
                'success' => true,
                'submission_id' => $submission_id
            ]);
            break;

        default:
            jsonResponse(['error' => 'Unknown action'], 400);
    }
}

// ── PUT Endpoints ────────────────────────────────────────────────
function handlePutRequest($action, $student_id) {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'update_profile':
            $name = sanitizeInput($input['name'] ?? '');
            $bio = sanitizeInput($input['bio'] ?? '');

            if (empty($name)) {
                jsonResponse(['error' => 'Name is required'], 400);
            }

            $pdo->prepare("
                UPDATE users 
                SET name = ?, bio = ?
                WHERE id = ?
            ")->execute([$name, $bio, $student_id]);

            jsonResponse(['success' => true, 'message' => 'Profile updated']);
            break;

        default:
            jsonResponse(['error' => 'Unknown action'], 400);
    }
}

?>
