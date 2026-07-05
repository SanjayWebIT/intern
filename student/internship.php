<?php
// student/internship.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('auth/login.php');
}

$course_id = $_GET['course_id'] ?? null;
if (!$course_id) {
    redirect('student/index.php');
}

// Fetch course details and enrollment
$stmt = $pdo->prepare("
    SELECT c.*, e.progress_percent, e.enrolled_at, e.mentor_evaluation, e.mentor_rating_tech, e.mentor_rating_comm, u.name as instructor_name
    FROM courses c
    JOIN enrollments e ON c.id = e.course_id
    JOIN users u ON c.instructor_id = u.id
    WHERE c.id = ? AND e.user_id = ?
");
$stmt->execute([$course_id, $_SESSION['user_id']]);
$course = $stmt->fetch();

if (!$course) {
    die("Course not found or you are not enrolled.");
}

// If it's a video course, redirect to player
if ($course['teaching_mode'] === 'video') {
    redirect("student/player.php?course_id=$course_id");
}

// Fetch tasks
$stmt = $pdo->prepare("SELECT * FROM internship_tasks WHERE course_id = ? AND status = 'published' ORDER BY week_number ASC");
$stmt->execute([$course_id]);
$tasks = $stmt->fetchAll();

// Fetch submissions
$stmt = $pdo->prepare("
    SELECT ts.*, it.week_number 
    FROM task_submissions ts 
    JOIN internship_tasks it ON ts.task_id = it.id 
    WHERE it.course_id = ? AND ts.user_id = ?
");
$stmt->execute([$course_id, $_SESSION['user_id']]);
$submissions = [];
while ($row = $stmt->fetch()) {
    $submissions[$row['task_id']] = $row;
}

// Fetch capstone project if exists
$stmt = $pdo->prepare("SELECT * FROM projects WHERE course_id = ?");
$stmt->execute([$course_id]);
$course_project = $stmt->fetch();

$project_submission = null;
if ($course_project) {
    $stmt = $pdo->prepare("SELECT * FROM project_submissions WHERE project_id = ? AND user_id = ?");
    $stmt->execute([$course_project['id'], $_SESSION['user_id']]);
    $project_submission = $stmt->fetch();
}

// Active Tab
$active_tab = $_GET['tab'] ?? 'offer';

// Handle Submission
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_task'])) {
    $task_id = (int)$_POST['task_id'];
    $comments = trim($_POST['student_comments'] ?? '');
    $word_count = str_word_count($comments);

    if ($word_count < 200) {
        $err = "Your submission description must be at least 200 words (Current: $word_count words). Please provide a detailed summary of your work.";
    } elseif (isset($_FILES['task_file']) && $_FILES['task_file']['error'] === UPLOAD_ERR_OK) {
        $up_dir = __DIR__ . '/../uploads/submissions/';
        if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
        
        $fn = 'sub_' . $task_id . '_' . $_SESSION['user_id'] . '_' . time() . '.' . pathinfo($_FILES['task_file']['name'], PATHINFO_EXTENSION);
        if (move_uploaded_file($_FILES['task_file']['tmp_name'], $up_dir . $fn)) {
            $file_path = 'uploads/submissions/' . $fn;
            
            $stmt = $pdo->prepare("INSERT INTO task_submissions (task_id, user_id, file_path, student_comments) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE file_path = ?, student_comments = ?, status = 'pending', feedback = NULL, submitted_at = NOW()");
            if ($stmt->execute([$task_id, $_SESSION['user_id'], $file_path, $comments, $file_path, $comments])) {
                // Trigger certificate check
                checkAndGenerateCertificate($_SESSION['user_id'], $course_id);
                $msg = "Task submitted successfully!";
            }
        }
    } else {
        $err = "Please upload a file for your task submission.";
    }
}

// Handle Capstone Project Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_project'])) {
    if (isset($_FILES['project_zip']) && $_FILES['project_zip']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['project_zip']['name'], PATHINFO_EXTENSION));
        if ($ext === 'zip') {
            $up_dir = __DIR__ . '/../uploads/projects/';
            if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
            
            $fn = 'proj_' . $course_project['id'] . '_' . $_SESSION['user_id'] . '_' . time() . '.zip';
            if (move_uploaded_file($_FILES['project_zip']['tmp_name'], $up_dir . $fn)) {
                $file_path = 'uploads/projects/' . $fn;
                if ($project_submission) {
                    $stmt = $pdo->prepare("UPDATE project_submissions SET zip_file = ?, status = 'submitted', submitted_at = NOW() WHERE id = ?");
                    $stmt->execute([$file_path, $project_submission['id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO project_submissions (project_id, user_id, zip_file) VALUES (?, ?, ?)");
                    $stmt->execute([$course_project['id'], $_SESSION['user_id'], $file_path]);
                }

                // Trigger certificate check
                checkAndGenerateCertificate($_SESSION['user_id'], $course_id);

                $msg = $msg ?: "Capstone project submitted successfully!";
                // Refresh
                $stmt = $pdo->prepare("SELECT * FROM project_submissions WHERE project_id = ? AND user_id = ?");
                $stmt->execute([$course_project['id'], $_SESSION['user_id']]);
                $project_submission = $stmt->fetch();
            }
        } else {
            $err = $err ?: "Only ZIP files are allowed for the capstone project.";
        }
    }
}

// Calculate Progress for "Complete" status
$total_tasks = count($tasks);
$approved_tasks = 0;
foreach($submissions as $sub) {
    if($sub['status'] === 'approved') $approved_tasks++;
}
$is_completed = ($total_tasks > 0 && $approved_tasks === $total_tasks);

?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <span class="badge bg-primary bg-opacity-10 text-primary mb-2">Internship Dashboard</span>
                <h2 class="fw-bold mb-0"><?= htmlspecialchars($course['title']) ?></h2>
                <p class="text-secondary small mt-1">Mentor: <?= htmlspecialchars($course['instructor_name']) ?></p>
            </div>
            <div class="text-end">
                <div class="small fw-bold text-muted text-uppercase mb-1">Overall Progress</div>
                <div class="d-flex align-items-center gap-3">
                    <div class="progress flex-grow-1" style="height: 8px; min-width: 150px;">
                        <div class="progress-bar bg-primary" style="width: <?= $course['progress_percent'] ?>%"></div>
                    </div>
                    <span class="fw-bold text-primary"><?= $course['progress_percent'] ?>%</span>
                </div>
            </div>
        </div>

        <div class="card border-0 bg-light p-4 rounded-4 mb-5">
            <div class="row g-4">
                <div class="col-md-3">
                    <h6 class="fw-bold mb-3">Step 1: Apply and Get Hired</h6>
                    <p class="small text-secondary mb-0">
                        Browse internships, submit your application, and receive an instant offer letter without waiting.
                    </p>
                </div>
                <div class="col-md-3">
                    <h6 class="fw-bold mb-3">Step 2: Submit Your Tasks</h6>
                    <p class="small text-secondary mb-0">
                        Receive weekly tasks, work at your own pace, and submit your work on time.
                    </p>
                </div>
                <div class="col-md-3">
                    <h6 class="fw-bold mb-3">Step 3: Get Evaluated</h6>
                    <p class="small text-secondary mb-0">
                        Our team reviews your submissions and gives personalized feedback to improve your skills.
                    </p>
                </div>
                <div class="col-md-3">
                    <h6 class="fw-bold mb-3">Step 4: Earn Your Certificate</h6>
                    <p class="small text-secondary mb-0">
                        Complete all tasks and earn a certificate backed by the <strong>National Skill Development Corporation (NSDC)</strong>.
                    </p>
                </div>
            </div>
        </div>

    <!-- Step Navigator -->
    <div class="card card-glass border-0 p-4 mb-5 shadow-sm">
        <div class="row text-center g-0 step-ui">
            <div class="col">
                <a href="?course_id=<?= $course_id ?>&tab=offer" class="step-item <?= $active_tab === 'offer' ? 'active' : '' ?>">
                    <div class="step-icon">1</div>
                    <div class="step-label">Step 1: Offer Letter</div>
                </a>
            </div>
            <div class="col">
                <a href="?course_id=<?= $course_id ?>&tab=tasks" class="step-item <?= $active_tab === 'tasks' ? 'active' : '' ?>">
                    <div class="step-icon">2</div>
                    <div class="step-label">Step 2: Tasks</div>
                </a>
            </div>
            <div class="col">
                <a href="?course_id=<?= $course_id ?>&tab=evaluation" class="step-item <?= $active_tab === 'evaluation' ? 'active' : '' ?>">
                    <div class="step-icon">3</div>
                    <div class="step-label">Step 3: Evaluation</div>
                </a>
            </div>
            <div class="col">
                <a href="?course_id=<?= $course_id ?>&tab=project" class="step-item <?= $active_tab === 'project' ? 'active' : '' ?>">
                    <div class="step-icon">4</div>
                    <div class="step-label">Step 4: Project</div>
                </a>
            </div>
            <div class="col">
                <a href="?course_id=<?= $course_id ?>&tab=certificate" class="step-item <?= $active_tab === 'certificate' ? 'active' : '' ?>">
                    <div class="step-icon">5</div>
                    <div class="step-label">Step 5: Certificate</div>
                </a>
            </div>
        </div>
    </div>

    <?php if(!empty($msg)): ?><div class="alert alert-success shadow-sm rounded-3 border-0"><i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if(!empty($err)): ?><div class="alert alert-danger shadow-sm rounded-3 border-0"><i class="bi bi-exclamation-circle-fill me-2"></i><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <!-- Tab Content -->
    <div class="row">
        <div class="col-lg-12">
            <div class="card card-glass border-0 p-5 shadow-lg min-vh-50">
                
                <?php if($active_tab === 'offer'): ?>
                        <div class="offer-letter-wrapper position-relative">
                            <div class="offer-letter-preview text-start p-5 mb-5 border shadow-lg bg-white position-relative overflow-hidden" 
                                 id="offerLetterArea"
                                 style="min-height: 800px; font-family: 'Georgia', serif; line-height: 1.8; color: #334155; border-radius: 0;">
                                
                                <!-- Letter Header -->
                                <div class="d-flex justify-content-between align-items-center mb-5 border-bottom pb-4">
                                    <div>
                                        <div class="fw-bold fs-3 text-primary tracking-widest text-uppercase" style="font-family: 'Inter', sans-serif;"><?= SITE_NAME ?></div>
                                        <div class="small text-muted">Excellence in Digital Learning</div>
                                    </div>
                                    <div class="text-end small">
                                        <div class="fw-bold">Date: <?= date('F j, Y', strtotime($course['enrolled_at'])) ?></div>
                                        <div>Ref ID: INT-<?= strtoupper(substr(md5($_SESSION['user_id'] . $course_id), 0, 8)) ?></div>
                                    </div>
                                </div>

                                <div class="letter-body mt-5" style="font-size: 1.05rem;">
                                    <?php
                                    $tpl = $settings['internship_offer_template'] ?? '';
                                    if (!$tpl) {
                                        $tpl = "Dear [STUDENT_NAME],\n\nWe are pleased to offer you an internship for the course [COURSE_TITLE].\n\nBest regards,\nThe [SITE_NAME] Team";
                                    }
                                    $tpl = str_replace('[STUDENT_NAME]', '<strong class="text-dark">'.htmlspecialchars($_SESSION['user_name']).'</strong>', $tpl);
                                    $tpl = str_replace('[COURSE_TITLE]', '<strong class="text-primary">'.htmlspecialchars($course['title']).'</strong>', $tpl);
                                    $tpl = str_replace('[SITE_NAME]', '<strong>'.SITE_NAME.'</strong>', $tpl);
                                    echo nl2br($tpl);
                                    ?>
                                </div>

                                <!-- Letter Footer / Signatures -->
                                <div class="mt-5 pt-5 d-flex justify-content-between align-items-end">
                                    <div class="signature-block">
                                        <div class="fst-italic text-dark fs-4 mb-1" style="font-family: 'Great Vibes', cursive;">SkillGrow Team</div>
                                        <div style="height: 2px; width: 150px; background: #e2e8f0; margin-bottom: 8px;"></div>
                                        <div class="fw-bold small text-uppercase ls-1">Authorized Signatory</div>
                                        <div class="x-small text-muted"><?= SITE_NAME ?> Academy</div>
                                    </div>
                                    <div class="letter-seal opacity-25">
                                        <i class="bi bi-patch-check-fill text-primary" style="font-size: 5rem;"></i>
                                    </div>
                                </div>
                                
                                <!-- Artistic Background Watermark -->
                                <div class="position-absolute top-50 start-50 translate-middle opacity-5 pointer-events-none" style="z-index: 0;">
                                    <i class="bi bi-award" style="font-size: 25rem;"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center d-print-none mt-4 d-flex justify-content-center gap-3">
                            <a href="offer_letter.php?course_id=<?= $course_id ?>" target="_blank" class="btn btn-primary-custom btn-lg px-5 rounded-pill shadow">
                                <i class="bi bi-file-earmark-pdf me-2"></i>Official Letter (PDF)
                            </a>
                            <button class="btn btn-outline-dark btn-lg px-4 rounded-pill" onclick="window.print()">
                                <i class="bi bi-printer me-2"></i>Print Preview
                            </button>
                        </div>
                    </div>
                <?php elseif($active_tab === 'evaluation'): ?>
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="bi bi-person-workspace text-primary" style="font-size: 4rem;"></i>
                        </div>
                        <h3 class="fw-bold mb-3">Mentor Evaluation</h3>
                        <p class="text-secondary mx-auto mb-5" style="max-width: 600px;">
                            This section displays the overall assessment of your performance throughout the internship. 
                            Your mentor will provide a final evaluation after all tasks are reviewed.
                        </p>

                        <div class="row g-4 text-start">
                            <div class="col-md-6">
                                <div class="card border-0 bg-light p-4 rounded-4">
                                    <h6 class="fw-bold text-uppercase x-small text-muted mb-3">Skill Assessment</h6>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1 small">
                                            <span>Technical Execution</span>
                                            <span class="fw-bold"><?= $course['mentor_rating_tech'] ?: '0' ?>%</span>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-success" style="width: <?= $course['mentor_rating_tech'] ?: '0' ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1 small">
                                            <span>Communication</span>
                                            <span class="fw-bold"><?= $course['mentor_rating_comm'] ?: '0' ?>%</span>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-primary" style="width: <?= $course['mentor_rating_comm'] ?: '0' ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card border-0 bg-primary bg-opacity-10 p-4 rounded-4 h-100">
                                    <h6 class="fw-bold text-uppercase x-small text-primary mb-3">Instructor Summary</h6>
                                    <?php if (!empty($course['mentor_evaluation'])): ?>
                                        <p class="mb-0 fw-medium"><?= nl2br(htmlspecialchars($course['mentor_evaluation'])) ?></p>
                                    <?php elseif ($approved_tasks >= $total_tasks): ?>
                                        <p class="mb-0">Excellent work! You have successfully completed all the assigned tasks for this internship track. Your mentor is now reviewing your final performance.</p>
                                    <?php else: ?>
                                        <p class="mb-0 text-muted fst-italic">Complete more tasks to receive your final summary from the mentor.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php elseif($active_tab === 'tasks'): ?>
                    <h4 class="fw-bold mb-4">Assigned Tasks</h4>
                    <?php if(empty($tasks)): ?>
                        <div class="text-center py-5">
                            <p class="text-muted">No tasks assigned yet. Stay tuned!</p>
                        </div>
                    <?php else: ?>
                        <div class="row g-4">
                            <?php 
                            $can_see_next = true; 
                            foreach($tasks as $i => $task): 
                                $sub = $submissions[$task['id']] ?? null;
                                $is_locked = !$can_see_next;
                            ?>
                                <div class="col-md-6">
                                    <div class="card h-100 border-0 <?= $is_locked ? 'bg-light opacity-50' : 'bg-surface' ?> p-4 rounded-4 shadow-sm position-relative">
                                        
                                        <!-- Task Header -->
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <span class="badge bg-dark rounded-pill px-3 py-1 mb-2" style="font-size:0.72rem;">Week <?= $task['week_number'] ?></span>
                                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($task['title']) ?></h6>
                                                <?php if($task['description']): ?>
                                                    <p class="small text-muted mb-0"><?= mb_strimwidth(htmlspecialchars($task['description']), 0, 120, '...') ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <?php if($sub && $sub['status'] === 'approved'): ?>
                                                    <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><i class="bi bi-check-lg"></i></div>
                                                <?php elseif($sub && $sub['status'] === 'pending'): ?>
                                                    <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><i class="bi bi-hourglass-split"></i></div>
                                                <?php elseif($sub && $sub['status'] === 'rejected'): ?>
                                                    <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><i class="bi bi-x-lg"></i></div>
                                                <?php elseif($is_locked): ?>
                                                    <div class="bg-secondary bg-opacity-25 text-muted rounded-circle d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><i class="bi bi-lock-fill"></i></div>
                                                <?php else: ?>
                                                    <div class="bg-light border rounded-circle d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><span class="fw-bold text-muted small"><?= $i + 1 ?></span></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if($task['deliverables']): ?>
                                            <div class="small text-dark mb-3 bg-light rounded-3 p-2 border">
                                                <strong class="x-small text-muted text-uppercase">Deliverables:</strong><br>
                                                <?= nl2br(htmlspecialchars($task['deliverables'])) ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if($is_locked): ?>
                                            <!-- Locked Task -->
                                            <div class="text-center py-3">
                                                <i class="bi bi-lock-fill text-muted fs-4 d-block mb-2"></i>
                                                <p class="small text-muted fst-italic mb-0">Complete previous tasks to unlock this one.</p>
                                            </div>
                                        <?php elseif(!$sub || $sub['status'] === 'rejected'): ?>
                                            <!-- Submission Form -->
                                            <?php if($sub && $sub['status'] === 'rejected' && !empty($sub['feedback'])): ?>
                                                <div class="alert alert-danger bg-opacity-10 text-danger border-0 small mb-3">
                                                    <strong>Mentor Feedback:</strong><br><?= nl2br(htmlspecialchars($sub['feedback'])) ?>
                                                </div>
                                            <?php endif; ?>
                                            <form method="POST" enctype="multipart/form-data">
                                                <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold text-primary"><i class="bi bi-file-zip me-1"></i>Upload Work (ZIP File Recommended)</label>
                                                    <input type="file" name="task_file" class="form-control form-control-sm mb-2" accept=".zip,.pdf,.rar,.7z" required>
                                                    <div class="x-small text-muted mb-2">Please compress your project folders into a .zip file before uploading.</div>
                                                    <label class="form-label small fw-bold">Submission Details / Links</label>
                                                    <textarea name="student_comments" id="taskDesc_<?= $task['id'] ?>" class="form-control form-control-sm" rows="3" placeholder="Paste GitHub links, hosted URLs, or work summary here..." oninput="updateWordCount(this, 'wc_<?= $task['id'] ?>')"></textarea>
                                                    <div class="d-flex justify-content-between mt-1">
                                                        <div class="x-small text-muted" id="wc_<?= $task['id'] ?>">0 words</div>
                                                        <div class="x-small text-muted">Min 200 words required</div>
                                                    </div>
                                                </div>
                                                <button type="submit" name="submit_task" class="btn btn-primary btn-sm w-100 rounded-pill mt-2">
                                                    <i class="bi bi-cloud-upload me-1"></i><?= $sub ? 'Resubmit Task' : 'Upload & Submit Task' ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <!-- Already Submitted -->
                                            <div class="mt-auto">
                                                <?php if($sub['status'] === 'approved'): ?>
                                                    <div class="alert alert-success border-0 rounded-3 py-2 mb-0 small">
                                                        <i class="bi bi-check-circle-fill me-1"></i><strong>Approved!</strong> Great work.
                                                        <?php if(!empty($sub['feedback'])): ?>
                                                            <div class="mt-2 border-top pt-2"><?= nl2br(htmlspecialchars($sub['feedback'])) ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php elseif($sub['status'] === 'pending'): ?>
                                                    <div class="bg-warning bg-opacity-10 p-3 rounded-3 border border-warning border-opacity-25 d-flex align-items-center">
                                                        <i class="bi bi-hourglass-split text-warning fs-4 me-3"></i>
                                                        <div>
                                                            <div class="small fw-bold">Under Review</div>
                                                            <small class="text-muted">Submitted <?= date('d M, Y', strtotime($sub['submitted_at'])) ?></small>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php 
                                // Only allow seeing the next task if the current one is approved
                                if (!$sub || $sub['status'] !== 'approved') {
                                    $can_see_next = false;
                                }
                            endforeach; 
                            ?>
                        </div>

                        <!-- Integrated Evaluation / Feedback Section -->
                        <div class="mt-5 pt-5 border-top">
                            <h5 class="fw-bold mb-4 text-primary"><i class="bi bi-chat-left-text me-2"></i>Task Evaluation & Feedback</h5>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle border rounded-4 overflow-hidden">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Week</th>
                                            <th>Task Title</th>
                                            <th>Submitted On</th>
                                            <th>Checked On</th>
                                            <th>Status</th>
                                            <th>Mentor Feedback</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($tasks as $task): ?>
                                            <?php $sub = $submissions[$task['id']] ?? null; ?>
                                            <tr>
                                                <td><strong>Week <?= $task['week_number'] ?></strong></td>
                                                <td><?= htmlspecialchars($task['title']) ?></td>
                                                <td>
                                                    <span class="small text-muted"><?= $sub ? date('d M, Y', strtotime($sub['submitted_at'])) : '—' ?></span>
                                                </td>
                                                <td>
                                                    <span class="small text-muted"><?= ($sub && $sub['checked_at']) ? date('d M, Y', strtotime($sub['checked_at'])) : '—' ?></span>
                                                </td>
                                                <td>
                                                    <?php if($sub): ?>
                                                        <span class="badge bg-<?= $sub['status'] === 'approved' ? 'success' : ($sub['status'] === 'rejected' ? 'danger' : 'warning') ?> bg-opacity-10 text-<?= $sub['status'] === 'approved' ? 'success' : ($sub['status'] === 'rejected' ? 'danger' : 'warning') ?> border border-<?= $sub['status'] === 'approved' ? 'success' : ($sub['status'] === 'rejected' ? 'danger' : 'warning') ?>">
                                                            <?= ucfirst($sub['status']) ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted small">Not submitted</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="small <?= $sub && $sub['feedback'] ? 'text-dark fw-medium' : 'text-muted italic' ?>">
                                                        <?= $sub && $sub['feedback'] ? htmlspecialchars($sub['feedback']) : 'Awaiting mentor review...' ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php elseif($active_tab === 'project'): ?>
                    <div class="text-center py-4">
                        <div class="mb-4">
                            <i class="bi bi-rocket-takeoff text-primary" style="font-size: 4rem;"></i>
                        </div>
                        <h3 class="fw-bold mb-3">Capstone Project</h3>
                        <?php if(!$course_project): ?>
                            <div class="alert alert-info border-0 rounded-4 p-4 mx-auto" style="max-width: 600px;">
                                <h5 class="fw-bold"><i class="bi bi-info-circle me-2"></i>Project Not Assigned</h5>
                                <p class="mb-0">There is no capstone project assigned to this internship track yet. You only need to complete the weekly tasks to qualify for certification.</p>
                            </div>
                        <?php else: ?>
                            <div class="card border-0 bg-light p-4 rounded-4 text-start mx-auto mb-4" style="max-width: 700px;">
                                <h5 class="fw-bold mb-3"><?= htmlspecialchars($course_project['title']) ?></h5>
                                <p class="text-secondary small mb-4"><?= nl2br(htmlspecialchars($course_project['description'])) ?></p>
                                
                                <div class="d-flex justify-content-between align-items-center p-3 bg-white rounded-3 border">
                                    <div>
                                        <div class="small fw-bold">Submission Status</div>
                                        <?php if($project_submission): ?>
                                            <span class="badge bg-<?= $project_submission['status'] === 'completed' ? 'success' : ($project_submission['status'] === 'rejected' ? 'danger' : 'warning') ?> rounded-pill">
                                                <?= ucfirst($project_submission['status']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary rounded-pill">Not Submitted</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if($project_submission): ?>
                                        <div class="text-end">
                                            <div class="small text-muted">Submitted on</div>
                                            <div class="small fw-bold"><?= date('d M, Y', strtotime($project_submission['submitted_at'])) ?></div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if(!$project_submission || $project_submission['status'] === 'rejected'): ?>
                                <div class="mx-auto" style="max-width: 500px;">
                                    <?php if($project_submission && $project_submission['status'] === 'rejected'): ?>
                                        <div class="alert alert-danger border-0 rounded-4 p-3 mb-4 small text-start">
                                            <strong>Mentor Feedback:</strong><br><?= nl2br(htmlspecialchars($project_submission['feedback'] ?? 'No specific feedback.')) ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <form method="POST" enctype="multipart/form-data" class="card border-0 shadow-sm p-4 rounded-4">
                                        <div class="mb-3 text-start">
                                            <label class="form-label fw-bold small">Upload Project (.ZIP only)</label>
                                            <input type="file" name="project_zip" class="form-control" accept=".zip" required>
                                            <div class="x-small text-muted mt-2">Maximum file size: 50MB. Please include all source code and documentation.</div>
                                        </div>
                                        <button type="submit" name="submit_project" class="btn btn-primary w-100 rounded-pill py-2">
                                            Submit Final Project <i class="bi bi-send ms-2"></i>
                                        </button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-success border-0 rounded-4 p-4 mx-auto" style="max-width: 600px;">
                                    <h5 class="fw-bold"><i class="bi bi-check-all me-2"></i>Project Submitted Successfully</h5>
                                    <p class="mb-0">Your final capstone project has been received. Our mentors will review it shortly. Once approved, your certificate will be unlocked.</p>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                <?php elseif($active_tab === 'certificate'): ?>
                    <div class="text-center max-w-2xl mx-auto py-5">
                        <?php 
                        $req_tasks = (int)($course['required_tasks'] ?? 3);
                        $all_tasks_done = ($total_tasks > 0 && $approved_tasks >= $req_tasks);
                        $has_proj = (bool)$course_project;
                        $proj_done = ($project_submission && $project_submission['status'] === 'completed');
                        
                        $is_fully_completed = ($all_tasks_done && (!$has_proj || $proj_done));
                        ?>
                        <?php if($is_fully_completed): ?>
                            <!-- Check for certificate in DB -->
                            <?php 
                            $c_stmt = $pdo->prepare("SELECT status FROM certificates WHERE user_id = ? AND course_id = ?");
                            $c_stmt->execute([$_SESSION['user_id'], $course_id]);
                            $db_cert = $c_stmt->fetch();
                            ?>
                            
                            <?php if ($db_cert && $db_cert['status'] === 'approved'): ?>
                                <div class="mb-4">
                                    <i class="bi bi-patch-check-fill text-success" style="font-size: 5rem;"></i>
                                </div>
                                <h2 class="fw-bold mb-3">Congratulations!</h2>
                                <p class="text-secondary mb-5">Your final certificate has been reviewed and approved by the administration. You can now view and download your creative certificate below.</p>
                                <a href="view_certificate.php?course_id=<?= $course_id ?>" class="btn btn-success btn-lg px-5 rounded-pill shadow-lg animate__animated animate__pulse animate__infinite">
                                    <i class="bi bi-award-fill me-2"></i>Access Certificate
                                </a>
                            <?php else: ?>
                                <div class="mb-4">
                                    <i class="bi bi-hourglass-split text-warning" style="font-size: 5rem;"></i>
                                </div>
                                <h2 class="fw-bold mb-3">Final Review Pending</h2>
                                <p class="text-secondary mb-4">You've successfully completed all requirements! Our administration is now performing a final security check and audit. Your certificate will be available here shortly.</p>
                                <div class="badge bg-warning bg-opacity-10 text-warning px-4 py-2 rounded-pill border border-warning border-opacity-25 fs-6">Status: Awaiting Admin Sign-off</div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="mb-4 opacity-25">
                                <i class="bi bi-lock-fill" style="font-size: 5rem;"></i>
                            </div>
                            <h3 class="fw-bold mb-3">Certificate Locked</h3>
                            <p class="text-secondary mb-5">Complete all internship requirements to unlock your official certification.</p>
                            
                            <div class="completion-checklist text-start bg-light p-4 rounded-4 mx-auto" style="max-width: 450px;">
                                <h6 class="fw-bold mb-3 text-uppercase x-small tracking-widest text-muted">Prerequisites</h6>
                                
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <i class="bi <?= $all_tasks_done ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' ?> fs-4"></i>
                                    <div>
                                        <div class="fw-bold small">1. Required Tasks Approved</div>
                                        <div class="x-small text-muted"><?= $approved_tasks ?> of <?= $req_tasks ?> tasks approved</div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-3">
                                    <i class="bi bi-shield-lock text-muted fs-4"></i>
                                    <div>
                                        <div class="fw-bold small">2. Administrative Sign-off</div>
                                        <div class="x-small text-muted">Final audit of your submitted work</div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div><!-- /main content -->
</div><!-- /row g-0 -->

<style>
.step-ui .step-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-decoration: none;
    color: #64748b;
    position: relative;
    padding: 10px;
    transition: all 0.3s ease;
}
.step-ui .step-item .step-icon {
    width: 40px;
    height: 40px;
    background: #f1f5f9;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-bottom: 10px;
    z-index: 2;
    border: 2px solid transparent;
}
.step-ui .step-item.active {
    color: var(--bs-primary);
}
.step-ui .step-item.active .step-icon {
    background: var(--bs-primary);
    color: white;
    box-shadow: 0 4px 10px rgba(79, 70, 229, 0.3);
}
.step-ui .step-item .step-label {
    font-size: 0.85rem;
    font-weight: 600;
}
.step-ui .col:not(:last-child) .step-item::after {
    content: '';
    position: absolute;
    top: 30px;
    right: -50%;
    width: 100%;
    height: 2px;
    background: #e2e8f0;
    z-index: 1;
}
@media print {
    .navbar, .btn, .step-ui, .d-print-none { display: none !important; }
    .offer-letter-preview { border: none !important; box-shadow: none !important; padding: 0 !important; }
    .container { width: 100% !important; max-width: none !important; }
}
</style>

<script>
function updateWordCount(textarea, targetId) {
    const text = textarea.value.trim();
    const words = text ? text.split(/\s+/).length : 0;
    const target = document.getElementById(targetId);
    if (!target) return;
    target.innerText = words + ' words';
    if (words < 200) {
        target.classList.add('text-danger');
        target.classList.remove('text-success');
    } else {
        target.classList.remove('text-danger');
        target.classList.add('text-success');
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
