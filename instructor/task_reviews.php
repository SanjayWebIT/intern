<?php
// instructor/task_reviews.php — Centralized Review Hub
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

$instructor_id = $_SESSION['user_id'];
$success = '';
$error   = '';

// ── Bulk Approve ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $selected_ids = array_map('intval', $_POST['selected_ids'] ?? []);
    if (!empty($selected_ids)) {
        $ph   = implode(',', array_fill(0, count($selected_ids), '?'));
        $stmt = $pdo->prepare("UPDATE task_submissions SET status = 'approved', checked_at = NOW() WHERE id IN ($ph)");
        $stmt->execute($selected_ids);

        // Send notifications
        $nstmt = $pdo->prepare("
            SELECT ts.user_id, it.title as task_title, c.title as course_title
            FROM task_submissions ts
            JOIN internship_tasks it ON ts.task_id = it.id
            JOIN courses c ON it.course_id = c.id
            WHERE ts.id IN ($ph)
        ");
        $nstmt->execute($selected_ids);
        foreach ($nstmt->fetchAll() as $n) {
            addNotification($n['user_id'], "✅ Your task \"" . $n['task_title'] . "\" in " . $n['course_title'] . " was approved!", "success");
        }
        $success = count($selected_ids) . " task" . (count($selected_ids) > 1 ? "s" : "") . " approved successfully.";
    }
}

// ── Single Quick Action (approve/reject from row) ─────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_action_id'])) {
    $qid    = (int)$_POST['quick_action_id'];
    $qstatus = $_POST['quick_status'] === 'approved' ? 'approved' : 'rejected';
    $qfb    = trim($_POST['quick_feedback'] ?? '');

    $stmt = $pdo->prepare("
        UPDATE task_submissions SET status = ?, feedback = ?, checked_at = NOW() WHERE id = ?
    ");
    $stmt->execute([$qstatus, $qfb, $qid]);

    // Notify student
    $info = $pdo->prepare("
        SELECT ts.user_id, it.title as task_title, c.title as course_title
        FROM task_submissions ts
        JOIN internship_tasks it ON ts.task_id = it.id
        JOIN courses c ON it.course_id = c.id
        WHERE ts.id = ?
    ");
    $info->execute([$qid]);
    $inf = $info->fetch();
    if ($inf) {
        $icon = $qstatus === 'approved' ? '✅' : '❌';
        addNotification($inf['user_id'], "$icon Task \"{$inf['task_title']}\" in {$inf['course_title']} has been $qstatus.", $qstatus === 'approved' ? 'success' : 'warning');
        if ($qstatus === 'approved') {
            $cid_q = $pdo->prepare("SELECT it.course_id FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id WHERE ts.id = ?");
            $cid_q->execute([$qid]);
            $cid = $cid_q->fetchColumn();
            if ($cid) checkAndGenerateCertificate($inf['user_id'], $cid);
        }
    }
    $success = "Task marked as $qstatus.";
}

// ── Filters ───────────────────────────────────────────────────────────
$filter = $_GET['status'] ?? 'pending';
$search = trim($_GET['q'] ?? '');
$course_filter = (int)($_GET['course_id'] ?? 0);

$where  = "WHERE c.instructor_id = ?";
$params = [$instructor_id];

if ($filter !== 'all') {
    $where   .= " AND ts.status = ?";
    $params[] = $filter;
}
if ($search !== '') {
    $where   .= " AND (u.name LIKE ? OR it.title LIKE ? OR c.title LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($course_filter > 0) {
    $where   .= " AND c.id = ?";
    $params[] = $course_filter;
}

$stmt = $pdo->prepare("
    SELECT ts.*, u.name AS student_name, u.email AS student_email,
           it.title AS task_title, it.week_number,
           c.title AS course_title, c.id AS course_id
    FROM task_submissions ts
    JOIN users u       ON ts.user_id  = u.id
    JOIN internship_tasks it ON ts.task_id  = it.id
    JOIN courses c     ON it.course_id = c.id
    $where
    ORDER BY ts.submitted_at DESC
");
$stmt->execute($params);
$submissions = $stmt->fetchAll();

// Count by status (instructor-scoped)
$cstmt = $pdo->prepare("
    SELECT ts.status, COUNT(*) as cnt
    FROM task_submissions ts
    JOIN internship_tasks it ON ts.task_id = it.id
    JOIN courses c ON it.course_id = c.id
    WHERE c.instructor_id = ?
    GROUP BY ts.status
");
$cstmt->execute([$instructor_id]);
$statusCounts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'all' => 0];
foreach ($cstmt->fetchAll() as $r) {
    $statusCounts[$r['status']] = (int)$r['cnt'];
    $statusCounts['all'] += (int)$r['cnt'];
}

// My courses for filter dropdown
$mycourses = $pdo->prepare("SELECT id, title FROM courses WHERE instructor_id = ? ORDER BY title");
$mycourses->execute([$instructor_id]);
$mycourses = $mycourses->fetchAll();
?>

<div class="row g-0">
    <?php include 'sidebar.php'; ?>

    <div class="col-lg-10 p-4 min-vh-100">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h4 class="fw-bold mb-1"><i class="bi bi-list-check me-2 text-primary"></i>Task Review Hub</h4>
                <p class="text-muted small mb-0">Review, approve, or reject student task submissions</p>
            </div>
            <?php if ($statusCounts['pending'] > 0): ?>
            <span class="badge bg-warning text-dark rounded-pill px-3 py-2 fs-6">
                <i class="bi bi-hourglass-split me-1"></i><?= $statusCounts['pending'] ?> pending
            </span>
            <?php endif; ?>
        </div>

        <!-- Alerts -->
        <?php if ($success): ?>
        <div class="alert border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center gap-3 animate-fade-in"
             style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <span class="fw-medium"><?= htmlspecialchars($success) ?></span>
        </div>
        <?php endif; ?>

        <!-- Stat mini-cards -->
        <div class="row g-3 mb-4">
            <?php
            $cards = [
                ['label'=>'All',      'key'=>'all',      'color'=>'secondary', 'icon'=>'bi-collection'],
                ['label'=>'Pending',  'key'=>'pending',  'color'=>'warning',   'icon'=>'bi-hourglass-split'],
                ['label'=>'Approved', 'key'=>'approved', 'color'=>'success',   'icon'=>'bi-check-circle-fill'],
                ['label'=>'Rejected', 'key'=>'rejected', 'color'=>'danger',    'icon'=>'bi-x-circle-fill'],
            ];
            foreach ($cards as $c): ?>
            <div class="col-6 col-md-3">
                <a href="?status=<?= $c['key'] ?><?= $search ? '&q='.urlencode($search) : '' ?>"
                   class="text-decoration-none">
                    <div class="card border-0 shadow-sm rounded-4 p-3 text-center h-100 <?= $filter === $c['key'] ? 'border border-' . $c['color'] . ' border-2' : '' ?>">
                        <div class="rounded-3 mx-auto mb-2 d-flex align-items-center justify-content-center bg-<?= $c['color'] ?> bg-opacity-10 text-<?= $c['color'] ?>" style="width:38px;height:38px;">
                            <i class="bi <?= $c['icon'] ?>"></i>
                        </div>
                        <h5 class="fw-bold mb-0 text-<?= $c['color'] ?>"><?= $statusCounts[$c['key']] ?></h5>
                        <div class="x-small text-muted fw-semibold"><?= $c['label'] ?></div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Filter Bar -->
        <div class="card card-glass border-0 shadow-sm rounded-4 mb-3">
            <div class="p-3 d-flex flex-wrap gap-3 align-items-center">
                <!-- Status tabs -->
                <div class="d-flex gap-1 flex-wrap">
                    <?php $tabs = ['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected','all'=>'All'];
                    foreach ($tabs as $tv => $tl): ?>
                    <a href="?status=<?= $tv ?><?= $search ? '&q='.urlencode($search) : '' ?><?= $course_filter ? '&course_id='.$course_filter : '' ?>"
                       class="btn btn-sm <?= $filter === $tv ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3">
                        <?= $tl ?> <span class="opacity-75">(<?= $statusCounts[$tv] ?>)</span>
                    </a>
                    <?php endforeach; ?>
                </div>

                <!-- Course filter -->
                <?php if (!empty($mycourses)): ?>
                <select class="form-select form-select-sm w-auto rounded-pill"
                        onchange="window.location='?status=<?= $filter ?>&course_id='+this.value+'<?= $search ? '&q='.urlencode($search) : '' ?>'">
                    <option value="0">All Courses</option>
                    <?php foreach ($mycourses as $mc): ?>
                    <option value="<?= $mc['id'] ?>" <?= $course_filter === (int)$mc['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($mc['title']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>

                <!-- Search -->
                <form method="GET" class="ms-auto d-flex gap-2 align-items-center" style="min-width:220px;">
                    <input type="hidden" name="status" value="<?= htmlspecialchars($filter) ?>">
                    <?php if ($course_filter): ?><input type="hidden" name="course_id" value="<?= $course_filter ?>"><?php endif; ?>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text border-0 bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="q" class="form-control border-0 bg-light" placeholder="Search…" value="<?= htmlspecialchars($search) ?>">
                        <?php if ($search): ?>
                        <a href="?status=<?= $filter ?><?= $course_filter ? '&course_id='.$course_filter : '' ?>" class="btn btn-sm btn-light border-0"><i class="bi bi-x"></i></a>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">Go</button>
                </form>
            </div>
        </div>

        <!-- Table -->
        <div class="card card-glass border-0 shadow-sm rounded-4 overflow-hidden">
            <?php if (empty($submissions)): ?>
            <div class="text-center py-5 px-4">
                <div class="bg-primary bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:80px;height:80px;">
                    <i class="bi bi-inbox fs-1 text-primary opacity-50"></i>
                </div>
                <h5 class="fw-bold mb-2">No submissions found</h5>
                <p class="text-muted small">
                    <?= $filter !== 'all' ? "No <strong>$filter</strong> tasks at the moment." : "No task submissions yet." ?>
                    <?= $search ? " Try a different search." : "" ?>
                </p>
            </div>
            <?php else: ?>
            <form method="POST" id="bulkForm">
                <!-- Bulk toolbar -->
                <div class="p-3 border-bottom d-flex align-items-center gap-3 flex-wrap">
                    <div class="form-check mb-0">
                        <input type="checkbox" class="form-check-input" id="selectAll">
                        <label class="form-check-label small fw-semibold" for="selectAll">Select All</label>
                    </div>
                    <button type="submit" name="bulk_action" value="1"
                            class="btn btn-sm btn-success rounded-pill px-3"
                            onclick="return confirm('Approve all selected tasks?')">
                        <i class="bi bi-check-all me-1"></i>Bulk Approve
                    </button>
                    <span class="text-muted x-small ms-auto">
                        Showing <?= count($submissions) ?> result<?= count($submissions) !== 1 ? 's' : '' ?>
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4" style="width:44px;"></th>
                                <th>Student</th>
                                <th>Course / Task</th>
                                <th>Week</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissions as $s): ?>
                            <?php
                                $sc = match($s['status']) {
                                    'approved' => 'success', 'rejected' => 'danger', default => 'warning'
                                };
                            ?>
                            <tr id="row-<?= $s['id'] ?>">
                                <td class="ps-4">
                                    <input type="checkbox" name="selected_ids[]" value="<?= $s['id'] ?>" class="form-check-input task-check">
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                             style="width:34px;height:34px;font-size:0.82rem;background:linear-gradient(135deg,#6366f1,#4f46e5);">
                                            <?= strtoupper(substr($s['student_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="fw-semibold small"><?= htmlspecialchars($s['student_name']) ?></div>
                                            <div class="x-small text-muted"><?= htmlspecialchars($s['student_email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-truncate" style="max-width:160px;"><?= htmlspecialchars($s['task_title']) ?></div>
                                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill x-small border border-primary border-opacity-25">
                                        <?= htmlspecialchars($s['course_title']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border rounded-pill px-3 small fw-bold">
                                        W<?= $s['week_number'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="small"><?= date('d M Y', strtotime($s['submitted_at'])) ?></div>
                                    <div class="x-small text-muted"><?= date('h:i A', strtotime($s['submitted_at'])) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $sc ?> bg-opacity-10 text-<?= $sc ?> border border-<?= $sc ?> border-opacity-25 rounded-pill x-small fw-semibold">
                                        <?= ucfirst($s['status']) ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <?php if ($s['status'] === 'pending'): ?>
                                        <!-- Quick Approve -->
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="quick_action_id" value="<?= $s['id'] ?>">
                                            <input type="hidden" name="quick_status" value="approved">
                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3"
                                                    title="Approve" onclick="return confirm('Approve this task?')">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                        <!-- Quick Reject -->
                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                                title="Reject" data-bs-toggle="modal"
                                                data-bs-target="#rejectModal<?= $s['id'] ?>">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                        <?php endif; ?>
                                        <!-- Full Review -->
                                        <a href="evaluate_tasks.php?course_id=<?= $s['course_id'] ?>"
                                           class="btn btn-sm btn-outline-primary rounded-pill px-3" title="Full review">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>

                            <!-- Reject Modal with Feedback -->
                            <?php if ($s['status'] === 'pending'): ?>
                            <div class="modal fade" id="rejectModal<?= $s['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow-lg rounded-4">
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="modal-title fw-bold"><i class="bi bi-x-circle text-danger me-2"></i>Request Revision</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body p-4">
                                                <input type="hidden" name="quick_action_id" value="<?= $s['id'] ?>">
                                                <input type="hidden" name="quick_status" value="rejected">
                                                <p class="small text-muted mb-3">
                                                    Rejecting task <strong><?= htmlspecialchars($s['task_title']) ?></strong>
                                                    by <strong><?= htmlspecialchars($s['student_name']) ?></strong>.
                                                </p>
                                                <div>
                                                    <label class="form-label">Feedback for student <span class="text-danger">*</span></label>
                                                    <textarea name="quick_feedback" class="form-control" rows="4"
                                                              placeholder="Explain what needs to be revised or corrected…" required></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer border-0 pt-0">
                                                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger rounded-pill px-4">
                                                    <i class="bi bi-x-circle me-1"></i>Reject & Notify
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Select all checkbox
const selectAll = document.getElementById('selectAll');
if (selectAll) {
    selectAll.addEventListener('change', function () {
        document.querySelectorAll('.task-check').forEach(cb => cb.checked = this.checked);
    });
    document.querySelectorAll('.task-check').forEach(cb => {
        cb.addEventListener('change', () => {
            const all = document.querySelectorAll('.task-check');
            selectAll.checked = [...all].every(c => c.checked);
            selectAll.indeterminate = [...all].some(c => c.checked) && ![...all].every(c => c.checked);
        });
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
