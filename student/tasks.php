<?php
// student/tasks.php — Simple Task-Based Certificate Page
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('auth/login.php');
}

$course_id = (int)($_GET['course_id'] ?? 0);
if (!$course_id) redirect('student/index.php');

// Fetch course + enrollment
$stmt = $pdo->prepare("
    SELECT c.*, e.enrolled_at, u.name as instructor_name
    FROM courses c
    JOIN enrollments e ON c.id = e.course_id
    JOIN users u ON c.instructor_id = u.id
    WHERE c.id = ? AND e.user_id = ?
");
$stmt->execute([$course_id, $_SESSION['user_id']]);
$course = $stmt->fetch();
if (!$course) {
    echo '<div class="container py-5"><div class="alert alert-danger rounded-3">Course not found or you are not enrolled. <a href="index.php">Back to Dashboard</a></div></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$msg = '';
$err = '';

// ── Handle Task Submission (before fetching submissions so redirect is clean) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_task'])) {
    $task_id = (int)$_POST['task_id'];
    $do_submit = true;

    // 1. Validate task belongs to this course
    $tv = $pdo->prepare("SELECT id FROM internship_tasks WHERE id = ? AND course_id = ?");
    $tv->execute([$task_id, $course_id]);
    if (!$tv->fetch()) {
        $err = "Invalid task.";
        $do_submit = false;
    }

    // 2. Check not already approved
    if ($do_submit) {
        $check_sub = $pdo->prepare("
            SELECT status FROM task_submissions ts
            JOIN internship_tasks it ON ts.task_id = it.id
            WHERE ts.task_id = ? AND ts.user_id = ?
        ");
        $check_sub->execute([$task_id, $_SESSION['user_id']]);
        $existing = $check_sub->fetch();
        if ($existing && $existing['status'] === 'approved') {
            $err = "This task is already approved and cannot be resubmitted.";
            $do_submit = false;
        }
    }

    // 3. Handle file upload
    $file_path = null;
    if ($do_submit && isset($_FILES['task_file']) && $_FILES['task_file']['error'] === UPLOAD_ERR_OK) {
        $up_dir = __DIR__ . '/../uploads/submissions/';
        if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
        $ext = strtolower(pathinfo($_FILES['task_file']['name'], PATHINFO_EXTENSION));
        $fn  = 'sub_' . $task_id . '_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['task_file']['tmp_name'], $up_dir . $fn)) {
            $file_path = 'uploads/submissions/' . $fn;
        }
    }

    $notes = trim($_POST['notes'] ?? '');

    // 4. Require at least a file or notes
    if ($do_submit && !$file_path && !$notes) {
        $err = "Please upload a file or add notes to submit this task.";
        $do_submit = false;
    }

    // 5. Save submission
    if ($do_submit) {
        $pdo->prepare("
            INSERT INTO task_submissions (task_id, user_id, file_path, notes, status)
            VALUES (?, ?, ?, ?, 'pending')
            ON DUPLICATE KEY UPDATE
                file_path = VALUES(file_path),
                notes     = VALUES(notes),
                status    = 'pending',
                feedback  = NULL,
                submitted_at = NOW()
        ")->execute([$task_id, $_SESSION['user_id'], $file_path, $notes]);

        // Trigger certificate check (will only succeed if everything is done)
        checkAndGenerateCertificate($_SESSION['user_id'], $course_id);

        header("Location: tasks.php?course_id=$course_id&submitted=1");
        exit;
    }
}

// ── Handle Project Submission ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_project'])) {
    $project_id = (int)$_POST['project_id'];
    
    // Validate project
    $pv = $pdo->prepare("SELECT id FROM projects WHERE id = ? AND course_id = ?");
    $pv->execute([$project_id, $course_id]);
    if ($pv->fetch()) {
        $file_path = null;
        if (isset($_FILES['project_zip']) && $_FILES['project_zip']['error'] === UPLOAD_ERR_OK) {
            $up_dir = __DIR__ . '/../uploads/projects/';
            if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['project_zip']['name'], PATHINFO_EXTENSION));
            if ($ext === 'zip') {
                $fn = 'proj_' . $project_id . '_' . $_SESSION['user_id'] . '_' . time() . '.zip';
                if (move_uploaded_file($_FILES['project_zip']['tmp_name'], $up_dir . $fn)) {
                    $file_path = 'uploads/projects/' . $fn;
                    
                    $pdo->prepare("
                        INSERT INTO project_submissions (project_id, user_id, zip_file, status)
                        VALUES (?, ?, ?, 'submitted')
                        ON DUPLICATE KEY UPDATE
                            zip_file = VALUES(zip_file),
                            status = 'submitted',
                            submitted_at = NOW()
                    ")->execute([$project_id, $_SESSION['user_id'], $file_path]);

                    // Trigger certificate check
                    checkAndGenerateCertificate($_SESSION['user_id'], $course_id);

                    header("Location: tasks.php?course_id=$course_id&proj_submitted=1");
                    exit;
                }
            } else {
                $err = "Please upload a ZIP file for the project.";
            }
        } else {
            $err = "Project file upload failed.";
        }
    }
}

if (isset($_GET['proj_submitted'])) {
    $msg = "Project submitted successfully! It will be reviewed by the instructor.";
}

if (isset($_GET['submitted'])) {
    $msg = "Task submitted successfully! It's now under review.";
}

// ── Fetch Tasks ──
$stmt = $pdo->prepare("SELECT * FROM internship_tasks WHERE course_id = ? AND status = 'published' ORDER BY week_number ASC");
$stmt->execute([$course_id]);
$tasks = $stmt->fetchAll();

// ── Fetch My Submissions (keyed by task_id) ──
$stmt = $pdo->prepare("
    SELECT ts.* FROM task_submissions ts
    JOIN internship_tasks it ON ts.task_id = it.id
    WHERE it.course_id = ? AND ts.user_id = ? AND it.status = 'published'
");
$stmt->execute([$course_id, $_SESSION['user_id']]);
$submissions = [];
while ($row = $stmt->fetch()) {
    $submissions[$row['task_id']] = $row;
}

// ── Fetch Project ──
$stmt = $pdo->prepare("SELECT * FROM projects WHERE course_id = ?");
$stmt->execute([$course_id]);
$project = $stmt->fetch();
$project_sub = null;
if ($project) {
    $stmt = $pdo->prepare("SELECT * FROM project_submissions WHERE project_id = ? AND user_id = ?");
    $stmt->execute([$project['id'], $_SESSION['user_id']]);
    $project_sub = $stmt->fetch();
}

// ── Progress ──
$approved_count = count(array_filter($submissions, fn($s) => $s['status'] === 'approved'));
$total_tasks    = count($tasks);
$is_completed   = ($total_tasks > 0 && $approved_count >= $total_tasks);
$progress_pct   = $total_tasks > 0 ? round(($approved_count / $total_tasks) * 100) : 0;

// ── Certificate ──
$cert = null;
if ($is_completed) {
    $cs = $pdo->prepare("SELECT * FROM certificates WHERE user_id = ? AND course_id = ?");
    $cs->execute([$_SESSION['user_id'], $course_id]);
    $cert = $cs->fetch();
    if (!$cert) {
        $code = strtoupper('CERT-' . bin2hex(random_bytes(6)));
        try {
            $pdo->prepare("INSERT IGNORE INTO certificates (user_id, course_id, unique_code, status) VALUES (?, ?, ?, 'pending')")
                ->execute([$_SESSION['user_id'], $course_id, $code]);
        } catch (Exception $e) {}
        $cs->execute([$_SESSION['user_id'], $course_id]);
        $cert = $cs->fetch();
    }
}
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="index.php">My Dashboard</a></li>
                        <li class="breadcrumb-item active"><?= htmlspecialchars($course['title']) ?></li>
                    </ol>
                </nav>
                <h2 class="fw-bold mb-1"><?= htmlspecialchars($course['title']) ?></h2>
                <p class="text-muted small mb-0">
                    <i class="bi bi-person-fill me-1"></i>Instructor: <?= htmlspecialchars($course['instructor_name']) ?>
                </p>
            </div>
            <a href="index.php" class="btn btn-outline-dark rounded-pill px-4">
                <i class="bi bi-grid me-2"></i>Dashboard
            </a>
        </div>

    <!-- Alerts -->
    <?php if ($msg): ?>
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill fs-5"></i><?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-circle-fill fs-5"></i><?= htmlspecialchars($err) ?>
        </div>
    <?php endif; ?>

    <!-- Progress Banner -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 text-white"
         style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 60%, #a855f7 100%);">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="bg-white bg-opacity-20 rounded-3 px-3 py-1 small fw-bold">
                        <?= $approved_count ?> / <?= $total_tasks ?> Tasks Done
                    </div>
                    <?php if ($is_completed): ?>
                    <span class="badge" style="background:rgba(255,255,255,0.2);">✅ All Complete!</span>
                    <?php endif; ?>
                </div>
                <h5 class="fw-bold mb-2">Your Internship Progress</h5>
                <div class="progress mb-2" style="height: 10px; background: rgba(255,255,255,0.25); border-radius: 10px;">
                    <div class="progress-bar bg-white" style="width: <?= $progress_pct ?>%; border-radius: 10px; transition: width 1s ease;"
                         aria-valuenow="<?= $progress_pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <small class="opacity-75"><?= $progress_pct ?>% complete · <?= $total_tasks - $approved_count ?> task<?= ($total_tasks - $approved_count) !== 1 ? 's' : '' ?> remaining</small>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <?php if ($is_completed && $cert): ?>
                    <a href="view_certificate.php?course_id=<?= $course_id ?>"
                       class="btn btn-light fw-bold px-4 rounded-pill shadow">
                        <i class="bi bi-trophy-fill text-warning me-2"></i>View Certificate
                    </a>
                <?php else: ?>
                    <div class="d-inline-flex flex-column align-items-center opacity-80">
                        <div class="rounded-circle border border-white border-opacity-50 d-flex align-items-center justify-content-center fw-bold"
                             style="width:64px;height:64px;font-size:1.2rem;background:rgba(255,255,255,0.15);">
                            <?= $progress_pct ?>%
                        </div>
                        <div class="small mt-1 opacity-75">Complete</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- No Tasks State -->
    <?php if (empty($tasks)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
            <i class="bi bi-hourglass text-muted d-block mb-3" style="font-size: 4rem; opacity: 0.3;"></i>
            <h5 class="fw-bold">No Tasks Yet</h5>
            <p class="text-muted mb-0">Your instructor hasn't added tasks for this course yet. Check back soon!</p>
        </div>

    <?php else: ?>
        <!-- Task Cards -->
        <div class="row g-4">
            <?php foreach ($tasks as $i => $task): ?>
                <?php
                    $sub    = $submissions[$task['id']] ?? null;
                    $status = $sub ? $sub['status'] : 'none';
                    $header_bg = match($status) {
                        'approved' => 'linear-gradient(135deg, #d1fae5, #a7f3d0)',
                        'rejected' => 'linear-gradient(135deg, #fee2e2, #fecaca)',
                        'pending'  => 'linear-gradient(135deg, #fef9c3, #fef08a)',
                        default    => 'linear-gradient(135deg, #f8fafc, #f1f5f9)',
                    };
                ?>
                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden">

                        <!-- Task Header Bar -->
                        <div class="p-4 border-bottom" style="background: <?= $header_bg ?>;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge rounded-pill px-3 py-1" style="background:rgba(0,0,0,0.15);font-size:0.72rem;">
                                            Week <?= $task['week_number'] ?>
                                        </span>
                                        <span class="badge bg-dark px-3 py-1 rounded-pill" style="font-size:0.72rem;">
                                            Task <?= $i + 1 ?>
                                        </span>
                                    </div>
                                    <h5 class="fw-bold mb-0"><?= htmlspecialchars($task['title']) ?></h5>
                                </div>
                                <!-- Status icon -->
                                <?php if ($status === 'approved'): ?>
                                    <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:40px;height:40px;">
                                        <i class="bi bi-check-lg fw-bold"></i>
                                    </div>
                                <?php elseif ($status === 'rejected'): ?>
                                    <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:40px;height:40px;">
                                        <i class="bi bi-x-lg"></i>
                                    </div>
                                <?php elseif ($status === 'pending'): ?>
                                    <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:40px;height:40px;">
                                        <i class="bi bi-hourglass-split"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="bg-light border rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:40px;height:40px;">
                                        <span class="fw-bold text-muted small"><?= $i + 1 ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Task Body -->
                        <div class="p-4">
                            <?php if ($task['description']): ?>
                                <p class="text-secondary small mb-3"><?= nl2br(htmlspecialchars($task['description'])) ?></p>
                            <?php endif; ?>

                            <?php if ($task['deadline']): ?>
                                <div class="small text-danger mb-3">
                                    <i class="bi bi-clock-history me-1"></i>
                                    Deadline: <?= date('d M Y, H:i', strtotime($task['deadline'])) ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($task['reference_file']): ?>
                                <a href="../<?= htmlspecialchars($task['reference_file']) ?>"
                                   class="btn btn-sm btn-outline-secondary rounded-pill mb-3" download>
                                    <i class="bi bi-download me-1"></i>Reference Material
                                </a>
                            <?php endif; ?>

                            <!-- ── APPROVED ── -->
                            <?php if ($status === 'approved'): ?>
                                <div class="alert alert-success border-0 rounded-3 py-2 mb-0">
                                    <i class="bi bi-check-circle-fill me-2"></i>
                                    <strong>Approved!</strong> Great work.
                                    <?php if ($sub['feedback']): ?>
                                        <div class="mt-2 small border-top pt-2"><?= nl2br(htmlspecialchars($sub['feedback'])) ?></div>
                                    <?php endif; ?>
                                </div>

                            <!-- ── PENDING ── -->
                            <?php elseif ($status === 'pending'): ?>
                                <div class="alert alert-warning border-0 rounded-3 py-2 mb-3">
                                    <i class="bi bi-hourglass-split me-2"></i>
                                    <strong>Under Review</strong> — Submitted <?= date('d M Y', strtotime($sub['submitted_at'])) ?>
                                </div>
                                <!-- Collapsible resubmit -->
                                <div class="text-center">
                                    <button class="btn btn-sm btn-outline-secondary rounded-pill"
                                            type="button" data-bs-toggle="collapse"
                                            data-bs-target="#resubmit<?= $task['id'] ?>">
                                        <i class="bi bi-arrow-repeat me-1"></i>Update Submission
                                    </button>
                                </div>
                                <div class="collapse mt-3" id="resubmit<?= $task['id'] ?>">
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                        <div class="mb-2">
                                            <label class="form-label small fw-bold">Replace File</label>
                                            <input type="file" name="task_file" class="form-control form-control-sm"
                                                   accept=".pdf,.zip,.doc,.docx,.jpg,.jpeg,.png">
                                        </div>
                                        <textarea name="notes" class="form-control form-control-sm mb-2"
                                                  rows="2" placeholder="Optional note..."></textarea>
                                        <button type="submit" name="submit_task"
                                                class="btn btn-warning btn-sm w-100 rounded-pill fw-bold">
                                            Update &amp; Resubmit
                                        </button>
                                    </form>
                                </div>

                            <!-- ── REJECTED ── -->
                            <?php elseif ($status === 'rejected'): ?>
                                <?php if (!empty($sub['feedback'])): ?>
                                    <div class="alert alert-danger border-0 rounded-3 mb-3 py-2">
                                        <strong><i class="bi bi-exclamation-triangle me-1"></i>Feedback:</strong>
                                        <div class="mt-1 small"><?= nl2br(htmlspecialchars($sub['feedback'])) ?></div>
                                    </div>
                                <?php endif; ?>
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold">Re-upload Your Work</label>
                                        <input type="file" name="task_file" class="form-control form-control-sm"
                                               accept=".pdf,.zip,.doc,.docx,.jpg,.jpeg,.png">
                                    </div>
                                    <textarea name="notes" class="form-control form-control-sm mb-2"
                                              rows="2" placeholder="Notes for reviewer (optional)..."></textarea>
                                    <button type="submit" name="submit_task"
                                            class="btn btn-danger btn-sm w-100 rounded-pill fw-bold">
                                        <i class="bi bi-arrow-repeat me-1"></i>Resubmit Task
                                    </button>
                                </form>

                            <!-- ── NOT SUBMITTED YET ── -->
                            <?php else: ?>
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold">Upload Your Work</label>
                                        <input type="file" name="task_file" class="form-control form-control-sm"
                                               accept=".pdf,.zip,.doc,.docx,.jpg,.jpeg,.png">
                                        <div class="form-text">PDF, ZIP, Word, or Image accepted</div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">
                                            Notes <span class="text-muted fw-normal">(optional)</span>
                                        </label>
                                        <textarea name="notes" class="form-control form-control-sm"
                                                  rows="2" placeholder="Any notes about your submission..."></textarea>
                                    </div>
                                    <button type="submit" name="submit_task"
                                            class="btn btn-primary w-100 rounded-pill fw-bold">
                                        <i class="bi bi-cloud-upload me-2"></i>Submit Task
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div><!-- /card body -->
                    </div>
                </div>
            <?php endforeach; ?>
        </div><!-- /row -->

        </div><!-- /row -->
        
        <?php if ($project): ?>
        <!-- ── Capstone Project Section ── -->
        <div class="mt-5 pt-4">
            <h4 class="fw-bold mb-3"><i class="bi bi-rocket-takeoff-fill text-primary me-2"></i>Capstone Project</h4>
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden border-start border-primary border-5">
                <div class="row g-0">
                    <div class="col-md-7 p-4 p-md-5">
                        <h5 class="fw-bold mb-2"><?= htmlspecialchars($project['title']) ?></h5>
                        <p class="text-secondary mb-4"><?= nl2br(htmlspecialchars($project['description'])) ?></p>
                        
                        <?php if ($project['reference_file']): ?>
                            <a href="../<?= htmlspecialchars($project['reference_file']) ?>" class="btn btn-outline-primary rounded-pill btn-sm mb-4" download>
                                <i class="bi bi-download me-1"></i>Download Project Guidelines
                            </a>
                        <?php endif; ?>

                        <div class="p-4 bg-light rounded-4 border">
                            <h6 class="fw-bold mb-3">Project Submission</h6>
                            <?php if (!$project_sub): ?>
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="project_id" value="<?= $project['id'] ?>">
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Upload Final Project (ZIP Only)</label>
                                        <input type="file" name="project_zip" class="form-control" accept=".zip" required>
                                    </div>
                                    <button type="submit" name="submit_project" class="btn btn-primary-custom w-100 rounded-pill py-2">
                                        Submit Final Project
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="flex-shrink-0">
                                        <i class="bi bi-file-earmark-zip-fill text-primary fs-1"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold text-dark">Submission: <?= basename($project_sub['zip_file']) ?></div>
                                        <div class="small text-muted">Uploaded on <?= date('d M Y, h:i A', strtotime($project_sub['submitted_at'])) ?></div>
                                    </div>
                                    <div class="flex-shrink-0 text-end">
                                        <?php 
                                        $p_status = $project_sub['status'];
                                        $p_badge = match($p_status) {
                                            'completed' => 'success',
                                            'reviewed'  => 'info',
                                            'submitted' => 'warning',
                                            default     => 'secondary'
                                        };
                                        ?>
                                        <span class="badge bg-<?= $p_badge ?>-subtle text-<?= $p_badge ?>-emphasis px-3 py-2 rounded-pill">
                                            <?= ucfirst($p_status === 'completed' ? 'Approved' : $p_status) ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if ($p_status !== 'completed'): ?>
                                    <hr class="my-3">
                                    <button class="btn btn-sm btn-outline-secondary rounded-pill" type="button" data-bs-toggle="collapse" data-bs-target="#reSubmitProject">
                                        <i class="bi bi-arrow-repeat me-1"></i>Update Project Submission
                                    </button>
                                    <div class="collapse mt-3" id="reSubmitProject">
                                        <form method="POST" enctype="multipart/form-data">
                                            <input type="hidden" name="project_id" value="<?= $project['id'] ?>">
                                            <input type="file" name="project_zip" class="form-control mb-3" accept=".zip" required>
                                            <button type="submit" name="submit_project" class="btn btn-warning btn-sm w-100 rounded-pill">Re-upload ZIP</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-5 bg-primary bg-opacity-10 d-none d-md-flex align-items-center justify-content-center p-5">
                        <div class="text-center">
                            <i class="bi bi-award-fill text-primary mb-3" style="font-size: 5rem; opacity: 0.2;"></i>
                            <h6 class="fw-bold text-primary">Final Requirement</h6>
                            <p class="small text-primary text-opacity-75">The Capstone Project is the last step to verify your mastery and unlock your official certificate.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ── Certificate Banner ── -->
        <?php 
        $project_required = ($project !== false);
        $project_done = ($project_sub && $project_sub['status'] === 'completed');
        $all_requirements_met = ($is_completed && (!$project_required || $project_done));
        ?>

        <?php if ($all_requirements_met && $cert): ?>
        <div class="card border-0 shadow-lg rounded-4 p-5 mt-5 text-center"
             style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <i class="bi bi-trophy-fill text-warning" style="font-size: 4rem;"></i>
            <h3 class="fw-bold mt-3 mb-2">Congratulations!</h3>
            <p class="lead opacity-90 mb-4">
                You've successfully fulfilled all requirements for
                <strong><?= htmlspecialchars($course['title']) ?></strong>
            </p>
            <?php if ($cert['status'] === 'approved'): ?>
                <div class="d-flex gap-3 justify-content-center flex-wrap">
                    <a href="view_certificate.php?course_id=<?= $course_id ?>"
                       class="btn btn-light fw-bold px-5 rounded-pill shadow">
                        <i class="bi bi-download me-2"></i>Download Certificate
                    </a>
                    <a href="certificates.php" class="btn btn-outline-light rounded-pill px-4">
                        My Certificates
                    </a>
                </div>
            <?php else: ?>
                <div class="d-inline-block bg-white bg-opacity-15 rounded-3 px-4 py-3">
                    <i class="bi bi-hourglass-split me-2"></i>
                    Your certificate is <strong>pending admin approval</strong>.
                    <div class="small mt-1 opacity-75">
                        Status: <span class="badge bg-warning text-dark"><?= ucfirst($cert['status']) ?></span>
                        &nbsp;— Check back soon or visit
                        <a href="certificates.php" class="text-white fw-bold">My Certificates</a>
                    </div>
                </div>
            <?php endif; ?>
        <?php elseif ($is_completed && $project_required && !$project_done): ?>
            <div class="alert bg-primary bg-opacity-10 border-primary border-opacity-25 rounded-4 p-4 mt-5 d-flex align-items-center gap-4">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 60px; height: 60px;">
                    <i class="bi bi-rocket-takeoff fs-3"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-primary mb-1">Tasks Complete! One Final Step...</h5>
                    <p class="text-secondary mb-0">All your module tasks are approved. Now, please submit your **Capstone Project** above to earn your certificate.</p>
                </div>
            </div>
        <?php endif; ?>

    <?php endif; ?>
    </div><!-- /col main -->
</div><!-- /row g-0 -->

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
