<?php
// admin/task_reviews.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

// Ensure approval_authority column exists
try {
    $pdo->exec("ALTER TABLE courses ADD COLUMN IF NOT EXISTS approval_authority ENUM('admin','instructor','both') DEFAULT 'admin'");
    $pdo->exec("ALTER TABLE task_submissions ADD COLUMN IF NOT EXISTS reviewed_by ENUM('admin','instructor') DEFAULT NULL");
    $pdo->exec("ALTER TABLE task_submissions ADD COLUMN IF NOT EXISTS checked_at TIMESTAMP NULL DEFAULT NULL");
} catch (Exception $e) {}

$success_msg = '';
$error_msg   = '';

// Handle Evaluation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['evaluate'])) {
    $submission_id = (int)$_POST['submission_id'];
    $status        = $_POST['status']; // approved, rejected
    $feedback      = trim($_POST['feedback'] ?? '');

    $stmt = $pdo->prepare("UPDATE task_submissions SET status = ?, feedback = ?, reviewed_by = 'admin', checked_at = NOW() WHERE id = ?");
    if ($stmt->execute([$status, $feedback, $submission_id])) {
        $success_msg = "Submission <strong>$status</strong> successfully!";

        // Auto-generate certificate if all PUBLISHED tasks approved
        if ($status === 'approved') {
            $stmt2 = $pdo->prepare("SELECT ts.user_id, it.course_id FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id WHERE ts.id = ?");
            $stmt2->execute([$submission_id]);
            $row = $stmt2->fetch();
            if ($row) {
                $uid = $row['user_id']; $cid = $row['course_id'];
                $total = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ? AND status = 'published'");
                $total->execute([$cid]);
                $total_tasks = $total->fetchColumn();

                $done = $pdo->prepare("SELECT COUNT(*) FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id WHERE it.course_id = ? AND ts.user_id = ? AND ts.status = 'approved' AND it.status = 'published'");
                $done->execute([$cid, $uid]);
                $done_tasks = $done->fetchColumn();

                if ($total_tasks > 0 && $done_tasks >= $total_tasks) {
                    if (checkAndGenerateCertificate($uid, $cid)) {
                        $success_msg .= " 🎓 Certificate auto-generated for student (pending admin approval).";
                    }
                }
            }
        }
    }
}

// Handle Approval Authority Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_authority'])) {
    $course_id = (int)$_POST['course_id'];
    $authority = $_POST['approval_authority'];
    if (in_array($authority, ['admin', 'instructor', 'both'])) {
        $pdo->prepare("UPDATE courses SET approval_authority = ? WHERE id = ?")->execute([$authority, $course_id]);
        $success_msg = "Approval authority updated successfully!";
    }
}

// Filter
$filter_status = $_GET['status'] ?? 'all';
$filter_course = $_GET['course_id'] ?? 'all';

// Fetch all task-based courses for filter dropdown & authority control
$courses_stmt = $pdo->query("SELECT id, title, approval_authority FROM courses WHERE teaching_mode = 'task' ORDER BY title ASC");
$all_courses  = $courses_stmt->fetchAll();

// Build submission query
$sql = "
    SELECT ts.*, it.week_number, it.title as task_title, u.name as student_name, u.email as student_email,
           c.title as course_title, c.approval_authority, c.id as course_id,
           inst.name as instructor_name
    FROM task_submissions ts
    JOIN internship_tasks it ON ts.task_id = it.id
    JOIN users u ON ts.user_id = u.id
    JOIN courses c ON it.course_id = c.id
    JOIN users inst ON c.instructor_id = inst.id
    WHERE 1=1
";
$params = [];
if ($filter_status !== 'all') { $sql .= " AND ts.status = ?"; $params[] = $filter_status; }
if ($filter_course !== 'all') { $sql .= " AND c.id = ?"; $params[] = $filter_course; }
$sql .= " ORDER BY ts.submitted_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$submissions = $stmt->fetchAll();

// Stats
$stats = $pdo->query("SELECT status, COUNT(*) as cnt FROM task_submissions GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="bi bi-list-check me-2 text-primary"></i>Task Reviews</h3>
                <p class="text-muted small mb-0">Review student task submissions and manage approval routing</p>
            </div>
        </div>

        <?php if ($success_msg): ?>
            <div class="alert alert-success shadow-sm border-0 rounded-3"><i class="bi bi-check-circle-fill me-2"></i><?= $success_msg ?></div>
        <?php endif; ?>

        <!-- Stats Row -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center bg-warning bg-opacity-10">
                    <div class="fw-bold fs-2 text-warning"><?= $stats['pending'] ?? 0 ?></div>
                    <div class="small text-muted">Pending Review</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center bg-success bg-opacity-10">
                    <div class="fw-bold fs-2 text-success"><?= $stats['approved'] ?? 0 ?></div>
                    <div class="small text-muted">Approved</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center bg-danger bg-opacity-10">
                    <div class="fw-bold fs-2 text-danger"><?= $stats['rejected'] ?? 0 ?></div>
                    <div class="small text-muted">Rejected</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center bg-primary bg-opacity-10">
                    <div class="fw-bold fs-2 text-primary"><?= array_sum($stats) ?></div>
                    <div class="small text-muted">Total Submissions</div>
                </div>
            </div>
        </div>

        <!-- Approval Authority Manager -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-diagram-3 me-2 text-primary"></i>Approval Authority per Course</h5>
            <p class="text-muted small mb-3">Choose who reviews and approves student task submissions for each task-based course.</p>
            <?php if (empty($all_courses)): ?>
                <div class="alert alert-info border-0 mb-0">No task-based courses found. Create a course with "Task-Based" mode first.</div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-3">Course Name</th>
                            <th>Current Authority</th>
                            <th>Change Routing</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_courses as $course): ?>
                        <tr>
                            <td class="ps-3 fw-medium"><?= htmlspecialchars($course['title']) ?></td>
                            <td>
                                <?php
                                $auth = $course['approval_authority'] ?? 'admin';
                                $badge = match($auth) { 'admin' => 'bg-danger', 'instructor' => 'bg-warning text-dark', 'both' => 'bg-primary', default => 'bg-secondary' };
                                ?>
                                <span class="badge <?= $badge ?> px-3 py-2 rounded-pill"><?= ucfirst($auth) ?></span>
                            </td>
                            <td>
                                <form method="POST" class="d-flex gap-2 align-items-center">
                                    <input type="hidden" name="update_authority" value="1">
                                    <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                    <select name="approval_authority" class="form-select form-select-sm" style="width: auto;">
                                        <option value="admin"      <?= ($auth==='admin')      ? 'selected' : '' ?>>Admin Only</option>
                                        <option value="instructor" <?= ($auth==='instructor') ? 'selected' : '' ?>>Instructor Only</option>
                                        <option value="both"       <?= ($auth==='both')       ? 'selected' : '' ?>>Both (Admin + Instructor)</option>
                                    </select>
                                    <button type="submit" class="btn btn-dark btn-sm rounded-pill px-3">Save</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Filters -->
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-bold mb-1">Filter by Course</label>
                    <select name="course_id" class="form-select form-select-sm">
                        <option value="all">All Courses</option>
                        <?php foreach ($all_courses as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $filter_course == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Filter by Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="all" <?= $filter_status==='all' ? 'selected' : '' ?>>All Statuses</option>
                        <option value="pending"  <?= $filter_status==='pending'  ? 'selected' : '' ?>>Pending</option>
                        <option value="approved" <?= $filter_status==='approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="rejected" <?= $filter_status==='rejected' ? 'selected' : '' ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-dark btn-sm w-100 rounded-pill">Apply</button>
                </div>
                <div class="col-md-2">
                    <a href="task_reviews.php" class="btn btn-outline-secondary btn-sm w-100 rounded-pill">Reset</a>
                </div>
            </form>
        </div>

        <!-- Submissions Table -->
        <div class="card card-glass border-0 shadow-sm overflow-hidden rounded-4">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Submissions <span class="badge bg-primary ms-2"><?= count($submissions) ?></span></h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Course / Task</th>
                            <th>Instructor</th>
                            <th>Authority</th>
                            <th>Submission</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($submissions)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>
                                    No submissions match your filters.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($submissions as $sub): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold"><?= htmlspecialchars($sub['student_name']) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($sub['student_email']) ?></div>
                                    </td>
                                    <td>
                                        <div class="small fw-bold text-primary"><?= htmlspecialchars($sub['course_title']) ?></div>
                                        <span class="badge bg-warning text-dark me-1">Task <?= $sub['week_number'] ?></span>
                                        <div class="small mt-1"><?= htmlspecialchars($sub['task_title']) ?></div>
                                    </td>
                                    <td><small class="text-muted"><?= htmlspecialchars($sub['instructor_name']) ?></small></td>
                                    <td>
                                        <?php
                                        $auth = $sub['approval_authority'] ?? 'admin';
                                        $badge = match($auth) { 'admin' => 'bg-danger', 'instructor' => 'bg-warning text-dark', 'both' => 'bg-primary', default => 'bg-secondary' };
                                        ?>
                                        <span class="badge <?= $badge ?> rounded-pill"><?= ucfirst($auth) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($sub['file_path']): ?>
                                            <a href="../<?= htmlspecialchars($sub['file_path']) ?>" class="btn btn-sm btn-outline-primary rounded-pill" download>
                                                <i class="bi bi-download me-1"></i>File
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted small">No file</span>
                                        <?php endif; ?>
                                        <div class="small text-muted mt-1"><?= date('d M Y, H:i', strtotime($sub['submitted_at'])) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill
                                            <?= $sub['status'] === 'approved' ? 'bg-success' : ($sub['status'] === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                                            <?= ucfirst($sub['status']) ?>
                                        </span>
                                        <?php if ($sub['reviewed_by']): ?>
                                            <div class="small text-muted mt-1">by <?= ucfirst($sub['reviewed_by']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <button class="btn btn-dark btn-sm rounded-pill px-3"
                                                data-bs-toggle="modal" data-bs-target="#evalModal<?= $sub['id'] ?>">
                                            <i class="bi bi-pencil-square me-1"></i>Review
                                        </button>

                                        <!-- Evaluation Modal -->
                                        <div class="modal fade" id="evalModal<?= $sub['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered text-start">
                                                <div class="modal-content border-0 shadow-lg rounded-4">
                                                    <div class="modal-header border-0 pb-0 px-4 pt-4">
                                                        <div>
                                                            <h5 class="modal-title fw-bold">Review Submission</h5>
                                                            <p class="text-muted small mb-0">
                                                                <strong><?= htmlspecialchars($sub['student_name']) ?></strong> — 
                                                                Task <?= $sub['week_number'] ?>: <?= htmlspecialchars($sub['task_title']) ?>
                                                            </p>
                                                        </div>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body p-4">
                                                            <input type="hidden" name="evaluate" value="1">
                                                            <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">

                                                            <?php if ($sub['file_path']): ?>
                                                            <div class="bg-light rounded-3 p-3 mb-4 d-flex align-items-center gap-3">
                                                                <i class="bi bi-file-earmark-arrow-down text-primary fs-4"></i>
                                                                <div>
                                                                    <div class="small fw-bold">Student Submission</div>
                                                                    <a href="../<?= htmlspecialchars($sub['file_path']) ?>" target="_blank" class="small text-primary">View / Download File</a>
                                                                </div>
                                                            </div>
                                                            <?php endif; ?>

                                                            <div class="mb-4">
                                                                <label class="form-label fw-bold small">Decision</label>
                                                                <div class="d-flex gap-4">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="radio" name="status" value="approved"
                                                                               id="app<?= $sub['id'] ?>" <?= $sub['status'] === 'approved' ? 'checked' : '' ?> required>
                                                                        <label class="form-check-label fw-bold text-success" for="app<?= $sub['id'] ?>">
                                                                            <i class="bi bi-check-circle-fill me-1"></i>Approve
                                                                        </label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="radio" name="status" value="rejected"
                                                                               id="rej<?= $sub['id'] ?>" <?= $sub['status'] === 'rejected' ? 'checked' : '' ?>>
                                                                        <label class="form-check-label fw-bold text-danger" for="rej<?= $sub['id'] ?>">
                                                                            <i class="bi bi-x-circle-fill me-1"></i>Reject
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <div class="mb-0">
                                                                <label class="form-label fw-bold small">Feedback to Student</label>
                                                                <textarea name="feedback" class="form-control" rows="4"
                                                                          placeholder="Write feedback, suggestions, or reason for rejection..."><?= htmlspecialchars($sub['feedback'] ?? '') ?></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-0 px-4 pb-4 pt-0">
                                                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                                                                <i class="bi bi-save me-1"></i>Save Decision
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
