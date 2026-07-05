<?php
// instructor/evaluate_tasks.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

// Ensure columns exist
try {
    $pdo->exec("ALTER TABLE task_submissions ADD COLUMN IF NOT EXISTS checked_at TIMESTAMP NULL DEFAULT NULL");
} catch (Exception $e) {}

$course_id = $_GET['id'] ?? null;
if (!$course_id) {
    redirect('instructor/index.php');
}

// Instructors have global access to evaluate any course
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();
if (!$course) {
    redirect('instructor/index.php');
}

// Handle Evaluation
$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['evaluate'])) {
    $submission_id = (int)$_POST['submission_id'];
    $status = $_POST['status']; // approved, rejected
    $feedback = trim($_POST['feedback'] ?? '');

    $stmt = $pdo->prepare("UPDATE task_submissions SET status = ?, feedback = ?, checked_at = NOW() WHERE id = ?");
    if ($stmt->execute([$status, $feedback, $submission_id])) {
        // Fetch info for notification and cert check
        $row = $pdo->prepare("
            SELECT ts.user_id, u.name, u.email, it.title as task_title, c.title as course_title
            FROM task_submissions ts
            JOIN internship_tasks it ON ts.task_id = it.id
            JOIN courses c ON it.course_id = c.id
            JOIN users u ON ts.user_id = u.id
            WHERE ts.id = ?
        ");
        $row->execute([$submission_id]);
        $info = $row->fetch();
        
        if ($info) {
            // Notify Student
            $sub = "Task Evaluated: " . $info['task_title'];
            $msg = "Hello " . $info['name'] . ",\n\nYour submission for '" . $info['task_title'] . "' in the course '" . $info['course_title'] . "' has been " . $status . ".\n\nFeedback: " . ($feedback ?: 'No specific feedback provided.') . "\n\nRegards,\n" . SITE_NAME;
            sendEmail($info['email'], $sub, $msg);
            addNotification($info['user_id'], "Your task '" . $info['task_title'] . "' has been " . $status . ".", $status === 'approved' ? 'success' : 'danger');

            if ($status === 'approved') {
                // Auto-generate certificate if all PUBLISHED tasks approved
                $total_q = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ? AND status = 'published'");
                $total_q->execute([$course_id]);
                $total_tasks = $total_q->fetchColumn();

                $done_q = $pdo->prepare("
                    SELECT COUNT(*) FROM task_submissions ts 
                    JOIN internship_tasks it ON ts.task_id = it.id 
                    WHERE it.course_id = ? AND ts.user_id = ? AND ts.status = 'approved'
                    AND it.status = 'published'
                ");
                $done_q->execute([$course_id, $info['user_id']]);
                $done_tasks = $done_q->fetchColumn();

                if ($total_tasks > 0 && $done_tasks >= $total_tasks) {
                    if (checkAndGenerateCertificate($info['user_id'], $course_id)) {
                        $success_msg .= " 🎓 Certificate auto-generated for student!";
                    }
                }
            }
        }
        $success_msg = "Submission updated successfully!";
    }
}

// Handle Bulk Approve
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_approve_tasks'])) {
    // Fetch pending to notify
    $pending = $pdo->prepare("
        SELECT ts.user_id, u.name, u.email, it.title as task_title, c.title as course_title
        FROM task_submissions ts
        JOIN internship_tasks it ON ts.task_id = it.id
        JOIN courses c ON it.course_id = c.id
        JOIN users u ON ts.user_id = u.id
        WHERE it.course_id = ? AND ts.status = 'pending'
    ");
    $pending->execute([$course_id]);
    $to_notify = $pending->fetchAll();

    $stmt = $pdo->prepare("
        UPDATE task_submissions ts
        JOIN internship_tasks it ON ts.task_id = it.id
        SET ts.status = 'approved', ts.feedback = 'Bulk approved by mentor.', ts.checked_at = NOW()
        WHERE it.course_id = ? AND ts.status = 'pending'
    ");
    if ($stmt->execute([$course_id])) {
        $count = $stmt->rowCount();
        
        // Notify and Check Certs
        foreach ($to_notify as $info) {
            $sub = "Task Bulk Approved: " . $info['task_title'];
            $msg = "Hello " . $info['name'] . ",\n\nYour submission for '" . $info['task_title'] . "' has been bulk approved by your mentor.\n\nRegards,\n" . SITE_NAME;
            sendEmail($info['email'], $sub, $msg);
            addNotification($info['user_id'], "Your task '" . $info['task_title'] . "' has been bulk approved.", 'success');

            // Check if this student finished all PUBLISHED tasks
            $total_q = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ? AND status = 'published'");
            $total_q->execute([$course_id]);
            $total_tasks = $total_q->fetchColumn();

            $done_q = $pdo->prepare("
                SELECT COUNT(*) FROM task_submissions ts 
                JOIN internship_tasks it ON ts.task_id = it.id 
                WHERE it.course_id = ? AND ts.user_id = ? AND ts.status = 'approved'
                AND it.status = 'published'
            ");
            $done_q->execute([$course_id, $info['user_id']]);
            $done_tasks = $done_q->fetchColumn();

            if ($total_tasks > 0 && $done_tasks >= $total_tasks) {
                checkAndGenerateCertificate($info['user_id'], $course_id);
            }
        }
        
        $success_msg = "Successfully approved <strong>$count</strong> pending submissions and checked certifications.";
    }
}

// Fetch all submissions for this course's tasks
$stmt = $pdo->prepare("
    SELECT ts.*, it.week_number, it.title as task_title, u.name as student_name, u.email as student_email
    FROM task_submissions ts
    JOIN internship_tasks it ON ts.task_id = it.id
    JOIN users u ON ts.user_id = u.id
    WHERE it.course_id = ?
    ORDER BY ts.submitted_at DESC
");
$stmt->execute([$course_id]);
$submissions = $stmt->fetchAll();

$pending_count  = count(array_filter($submissions, fn($s) => $s['status'] === 'pending'));
$approved_count = count(array_filter($submissions, fn($s) => $s['status'] === 'approved'));
$rejected_count = count(array_filter($submissions, fn($s) => $s['status'] === 'rejected'));
$current_filter = $_GET['filter'] ?? 'all';
$filtered_submissions = array_filter($submissions, fn($s) => $current_filter === 'all' || $s['status'] === $current_filter);
?>
<div class="row g-0">
    <?php include 'sidebar.php'; ?>

    <div class="col-lg-10 p-4 min-vh-100">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="tasks.php">Task Manager</a></li>
                        <li class="breadcrumb-item active"><?= htmlspecialchars($course['title']) ?></li>
                    </ol>
                </nav>
                <h4 class="fw-bold mb-1"><i class="bi bi-clipboard2-check me-2 text-primary"></i>Evaluate Submissions</h4>
                <p class="text-muted small mb-0"><?= htmlspecialchars($course['title']) ?> &mdash; Review student task submissions</p>
            </div>
            <div class="d-flex gap-2">
                <?php if ($pending_count > 0): ?>
                <form method="POST" onsubmit="return confirm('Approve ALL <?= $pending_count ?> pending tasks?');">
                    <button type="submit" name="bulk_approve_tasks" class="btn btn-success rounded-pill px-4">
                        <i class="bi bi-check-all me-1"></i>Approve All (<?= $pending_count ?>)
                    </button>
                </form>
                <?php endif; ?>
                <a href="manage_course.php?id=<?= $course_id ?>" class="btn btn-outline-dark rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i>Back
                </a>
            </div>
        </div>

        <?php if ($success_msg): ?>
        <div class="alert border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center gap-3"
             style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <span class="fw-medium"><?= $success_msg ?></span>
        </div>
        <?php endif; ?>

        <!-- Mini Stats -->
        <div class="row g-3 mb-4">
            <?php
            $sc = [['All', count($submissions), 'secondary', 'bi-collection', 'all'],
                   ['Pending', $pending_count, 'warning', 'bi-hourglass-split', 'pending'],
                   ['Approved', $approved_count, 'success', 'bi-check-circle-fill', 'approved'],
                   ['Rejected', $rejected_count, 'danger', 'bi-x-circle-fill', 'rejected']];
            foreach ($sc as [$label, $cnt, $color, $icon, $fval]):
            ?>
            <div class="col-6 col-md-3">
                <a href="?id=<?= $course_id ?>&filter=<?= $fval ?>" class="text-decoration-none">
                    <div class="card border-0 shadow-sm rounded-4 p-3 text-center h-100 <?= $current_filter === $fval ? "border border-$color border-2" : '' ?>">
                        <div class="rounded-3 mx-auto mb-2 d-flex align-items-center justify-content-center bg-<?= $color ?> bg-opacity-10 text-<?= $color ?>" style="width:38px;height:38px;">
                            <i class="bi <?= $icon ?>"></i>
                        </div>
                        <h5 class="fw-bold mb-0 text-<?= $color ?>"><?= $cnt ?></h5>
                        <div class="x-small text-muted fw-semibold"><?= $label ?></div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Filter Tabs -->
        <div class="card card-glass border-0 shadow-sm rounded-4 mb-3">
            <div class="p-3 d-flex gap-2 flex-wrap align-items-center">
                <?php foreach (['all'=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $fv => $fl): ?>
                <a href="?id=<?= $course_id ?>&filter=<?= $fv ?>"
                   class="btn btn-sm <?= $current_filter === $fv ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3">
                    <?= $fl ?> <span class="opacity-75">(<?= $fv === 'all' ? count($submissions) : count(array_filter($submissions, fn($s) => $s['status'] === $fv)) ?>)</span>
                </a>
                <?php endforeach; ?>
                <span class="ms-auto x-small text-muted">Showing <?= count($filtered_submissions) ?> result<?= count($filtered_submissions) !== 1 ? 's' : '' ?></span>
            </div>
        </div>

        <!-- Table -->
        <div class="card card-glass border-0 shadow-sm rounded-4 overflow-hidden">
            <?php if (empty($filtered_submissions)): ?>
            <div class="text-center py-5 px-4">
                <div class="bg-primary bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:80px;height:80px;">
                    <i class="bi bi-inbox fs-1 text-primary opacity-50"></i>
                </div>
                <h5 class="fw-bold mb-2">No submissions found</h5>
                <p class="text-muted small">No <?= $current_filter !== 'all' ? "<strong>$current_filter</strong>" : '' ?> submissions for this course yet.</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Week</th>
                            <th>Task</th>
                            <th>Submission</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filtered_submissions as $sub): ?>
                        <?php
                            $sc = match($sub['status']) { 'approved' => 'success', 'rejected' => 'danger', default => 'warning' };
                            $sl = match($sub['status']) { 'approved' => '✓ Approved', 'rejected' => '✗ Rejected', default => '⏳ Pending' };
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                         style="width:34px;height:34px;font-size:0.82rem;background:linear-gradient(135deg,#6366f1,#4f46e5);">
                                        <?= strtoupper(substr($sub['student_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold small"><?= htmlspecialchars($sub['student_name']) ?></div>
                                        <div class="x-small text-muted"><?= htmlspecialchars($sub['student_email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-3">
                                    W<?= $sub['week_number'] ?>
                                </span>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= htmlspecialchars($sub['task_title']) ?></div>
                                <div class="x-small text-muted"><?= date('d M Y, h:i A', strtotime($sub['submitted_at'])) ?></div>
                            </td>
                            <td>
                                <?php if ($sub['file_path']): ?>
                                    <a href="../<?= htmlspecialchars($sub['file_path']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3" download>
                                        <i class="bi bi-download me-1"></i>File
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($sub['notes'])): ?>
                                    <div class="x-small text-muted mt-1 text-truncate" style="max-width:140px;" title="<?= htmlspecialchars($sub['notes']) ?>">
                                        <i class="bi bi-chat-left-text me-1"></i><?= htmlspecialchars(substr($sub['notes'], 0, 50)) ?>...
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge rounded-pill bg-<?= $sc ?> bg-opacity-10 text-<?= $sc ?> border border-<?= $sc ?> border-opacity-25 x-small fw-semibold">
                                    <?= $sl ?>
                                </span>
                                <?php if ($sub['checked_at']): ?>
                                    <div class="x-small text-muted mt-1"><?= date('d M', strtotime($sub['checked_at'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-dark rounded-pill px-3"
                                        data-bs-toggle="modal"
                                        data-bs-target="#evalModal<?= $sub['id'] ?>">
                                    <i class="bi bi-pencil-square me-1"></i>Evaluate
                                </button>

                                <!-- Evaluation Modal -->
                                <div class="modal fade" id="evalModal<?= $sub['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered modal-lg text-start">
                                        <div class="modal-content border-0 shadow-2xl rounded-4 overflow-hidden">
                                            <div class="modal-header border-0 p-4 pb-0">
                                                <div>
                                                    <h5 class="modal-title fw-bold mb-1">
                                                        <i class="bi bi-clipboard2-check text-primary me-2"></i>Evaluate Task
                                                    </h5>
                                                    <p class="text-muted small mb-0"><?= htmlspecialchars($sub['student_name']) ?> &mdash; <?= htmlspecialchars($sub['task_title']) ?> (Week <?= $sub['week_number'] ?>)</p>
                                                </div>
                                                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body p-4">
                                                    <input type="hidden" name="evaluate" value="1">
                                                    <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">

                                                    <?php if (!empty($sub['notes'])): ?>
                                                    <div class="mb-4 p-3 rounded-3" style="background:var(--surface-2);border:1px solid var(--border-color);">
                                                        <div class="x-small fw-bold text-muted text-uppercase ls-1 mb-2"><i class="bi bi-chat-left-text me-1"></i>Student Notes</div>
                                                        <p class="small mb-0"><?= nl2br(htmlspecialchars($sub['notes'])) ?></p>
                                                    </div>
                                                    <?php endif; ?>

                                                    <!-- Decision Cards -->
                                                    <div class="mb-4">
                                                        <label class="form-label">Decision</label>
                                                        <div class="row g-3">
                                                            <div class="col-6">
                                                                <label class="d-block" style="cursor:pointer;">
                                                                    <input type="radio" name="status" value="approved" class="d-none" id="app<?= $sub['id'] ?>" <?= $sub['status'] === 'approved' ? 'checked' : '' ?> required>
                                                                    <div class="decision-btn border rounded-3 p-3 text-center border-success <?= $sub['status'] === 'approved' ? 'bg-success bg-opacity-10' : '' ?>">
                                                                        <i class="bi bi-check-circle-fill text-success d-block fs-4 mb-1"></i>
                                                                        <span class="small fw-semibold text-success">Approve</span>
                                                                    </div>
                                                                </label>
                                                            </div>
                                                            <div class="col-6">
                                                                <label class="d-block" style="cursor:pointer;">
                                                                    <input type="radio" name="status" value="rejected" class="d-none" id="rej<?= $sub['id'] ?>" <?= $sub['status'] === 'rejected' ? 'checked' : '' ?> required>
                                                                    <div class="decision-btn border rounded-3 p-3 text-center border-danger <?= $sub['status'] === 'rejected' ? 'bg-danger bg-opacity-10' : '' ?>">
                                                                        <i class="bi bi-x-circle-fill text-danger d-block fs-4 mb-1"></i>
                                                                        <span class="small fw-semibold text-danger">Reject</span>
                                                                    </div>
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Feedback -->
                                                    <div>
                                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                                            <label class="form-label mb-0">Mentor Feedback</label>
                                                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none x-small"
                                                                    onclick="generateAIFeedback(<?= $sub['id'] ?>, '<?= addslashes($sub['task_title']) ?>')">
                                                                <i class="bi bi-magic me-1"></i>AI Suggest
                                                            </button>
                                                        </div>
                                                        <textarea name="feedback" id="feedback_<?= $sub['id'] ?>" class="form-control" rows="4"
                                                                  placeholder="Constructive feedback for the student..."><?= htmlspecialchars($sub['feedback'] ?? '') ?></textarea>
                                                        <div class="x-small text-muted mt-1">This will be emailed to the student.</div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-0 p-4 pt-0 gap-2">
                                                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary-custom rounded-pill px-5">
                                                        <i class="bi bi-save me-2"></i>Save Evaluation
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function generateAIFeedback(id, taskTitle) {
    const status = document.querySelector(`input[name="status"][id^="app${id}"]:checked`) ? 'approved' : 
                   document.querySelector(`input[name="status"][id^="rej${id}"]:checked`) ? 'rejected' : 'approved';
    
    const feedbackBox = document.getElementById(`feedback_${id}`);
    
    const approvedTemplates = [
        `Excellent work on the "${taskTitle}"! Your implementation is clean and follows best practices. Keep up the momentum.`,
        `Great job! The deliverables for "${taskTitle}" meet all the requirements. I particularly liked your attention to detail. Approved.`,
        `Solid submission for "${taskTitle}". Your logic is sound and the documentation is clear. Well done!`
    ];
    
    const rejectedTemplates = [
        `Thank you for your submission for "${taskTitle}". However, it doesn't quite meet the requirements yet. Please review the instructions and resubmit.`,
        `For "${taskTitle}", I noticed some missing components in your deliverables. Please address these and try again.`,
        `The submission for "${taskTitle}" needs more work. Specifically, focus on the implementation details we discussed. Looking forward to your revised version.`
    ];
    
    const templates = (status === 'approved') ? approvedTemplates : rejectedTemplates;
    const randomFeedback = templates[Math.floor(Math.random() * templates.length)];
    
    feedbackBox.value = randomFeedback;
    feedbackBox.focus();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
