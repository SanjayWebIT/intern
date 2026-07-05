<?php
// instructor/project_submissions.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

$instructor_id = $_SESSION['user_id'];
$success = '';
$error   = '';

// ── Handle Evaluation POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submission_id'])) {
    $sub_id  = (int)$_POST['submission_id'];
    $status  = $_POST['status'];

    $stmt = $pdo->prepare("
        SELECT ps.id, p.course_id, ps.user_id
        FROM project_submissions ps
        JOIN projects p ON ps.project_id = p.id
        JOIN courses c ON p.course_id = c.id
        WHERE ps.id = ? AND c.instructor_id = ?
    ");
    $stmt->execute([$sub_id, $instructor_id]);
    $sub_data = $stmt->fetch();

    if ($sub_data) {
        $feedback     = trim($_POST['feedback'] ?? '');
        $rating_tech  = min(100, max(0, (int)($_POST['rating_tech'] ?? 0)));
        $rating_comm  = min(100, max(0, (int)($_POST['rating_comm'] ?? 0)));

        $stmt = $pdo->prepare("UPDATE project_submissions SET status = ?, feedback = ? WHERE id = ?");
        if ($stmt->execute([$status, $feedback, $sub_id])) {

            $up_enr = $pdo->prepare("
                UPDATE enrollments
                SET mentor_evaluation = ?, mentor_rating_tech = ?, mentor_rating_comm = ?
                WHERE user_id = ? AND course_id = ?
            ");
            $up_enr->execute([$feedback, $rating_tech, $rating_comm, $sub_data['user_id'], $sub_data['course_id']]);

            $row = $pdo->prepare("
                SELECT u.name, u.email, p.title AS proj_title, c.title AS course_title
                FROM project_submissions ps
                JOIN projects p ON ps.project_id = p.id
                JOIN courses c ON p.course_id = c.id
                JOIN users u ON ps.user_id = u.id
                WHERE ps.id = ?
            ");
            $row->execute([$sub_id]);
            $info = $row->fetch();

            if ($info) {
                $msg = "Hello " . $info['name'] . ",\n\nYour final project for '" . $info['course_title'] . "' has been marked as $status.\n\nFeedback: " . ($feedback ?: 'No specific feedback.') . "\n\nRegards,\n" . SITE_NAME;
                sendEmail($info['email'], "Project Update: " . $info['proj_title'], $msg);
                addNotification($sub_data['user_id'], "Your project for '" . $info['course_title'] . "' has been " . ($status === 'completed' ? 'approved ✅' : $status) . ".", $status === 'completed' ? 'success' : 'info');
            }

            if ($status === 'completed') {
                checkAndGenerateCertificate($sub_data['user_id'], $sub_data['course_id']);
                if ($info) {
                    addNotification($sub_data['user_id'], "🎉 Congratulations! You've earned a certificate for " . $info['course_title'], "success");
                }
            }
            $success = "Evaluation saved and student notified.";
        }
    } else {
        $error = "Unauthorized action.";
    }
}

// ── Filter ────────────────────────────────────────────────────────────
$filter = $_GET['status'] ?? 'all';
$search = trim($_GET['q'] ?? '');

$where = "WHERE c.instructor_id = ?";
$params = [$instructor_id];

if ($filter !== 'all') {
    $where .= " AND ps.status = ?";
    $params[] = $filter;
}
if ($search !== '') {
    $where .= " AND (u.name LIKE ? OR p.title LIKE ? OR c.title LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare("
    SELECT ps.*, u.name AS student_name, u.email AS student_email,
           p.title AS project_title, c.title AS course_title, c.id AS course_id,
           e.mentor_rating_tech, e.mentor_rating_comm
    FROM project_submissions ps
    JOIN projects p ON ps.project_id = p.id
    JOIN courses c ON p.course_id = c.id
    JOIN users u ON ps.user_id = u.id
    LEFT JOIN enrollments e ON ps.user_id = e.user_id AND c.id = e.course_id
    $where
    ORDER BY ps.submitted_at DESC
");
$stmt->execute($params);
$submissions = $stmt->fetchAll();

// All submissions for counts
$all_stmt = $pdo->prepare("
    SELECT ps.status FROM project_submissions ps
    JOIN projects p ON ps.project_id = p.id
    JOIN courses c ON p.course_id = c.id
    WHERE c.instructor_id = ?
");
$all_stmt->execute([$instructor_id]);
$all_subs = $all_stmt->fetchAll();

$counts = ['all' => count($all_subs), 'submitted' => 0, 'reviewed' => 0, 'completed' => 0];
foreach ($all_subs as $s) {
    if (isset($counts[$s['status']])) $counts[$s['status']]++;
}
?>

<div class="row g-0">
    <?php include 'sidebar.php'; ?>

    <div class="col-lg-10 p-4 min-vh-100">

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1"><i class="bi bi-briefcase-fill me-2 text-primary"></i>Capstone Projects</h4>
                <p class="text-muted small mb-0">Review and evaluate final project submissions from your students</p>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <?php if ($counts['submitted'] > 0): ?>
                    <span class="badge bg-primary rounded-pill px-3 py-2">
                        <i class="bi bi-hourglass-split me-1"></i><?= $counts['submitted'] ?> awaiting review
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($success): ?>
            <div class="alert border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center gap-3" style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);" data-toast="success">
                <i class="bi bi-check-circle-fill text-success fs-5"></i>
                <span class="fw-medium"><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center gap-3" style="background:linear-gradient(135deg,#fff5f5,#fee2e2);" data-toast="error">
                <i class="bi bi-exclamation-circle-fill text-danger fs-5"></i>
                <span class="fw-medium"><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Stat mini-cards -->
        <div class="row g-3 mb-4">
            <?php
            $statCards = [
                ['label' => 'Total', 'count' => $counts['all'],      'color' => 'secondary', 'icon' => 'bi-collection'],
                ['label' => 'Pending',   'count' => $counts['submitted'], 'color' => 'primary',   'icon' => 'bi-hourglass-split'],
                ['label' => 'In Review', 'count' => $counts['reviewed'],  'color' => 'info',      'icon' => 'bi-eye-fill'],
                ['label' => 'Approved',  'count' => $counts['completed'], 'color' => 'success',   'icon' => 'bi-patch-check-fill'],
            ];
            foreach ($statCards as $sc):
            ?>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center h-100">
                    <div class="rounded-3 mx-auto mb-2 d-flex align-items-center justify-content-center bg-<?= $sc['color'] ?> bg-opacity-10 text-<?= $sc['color'] ?>" style="width:40px;height:40px;">
                        <i class="bi <?= $sc['icon'] ?>"></i>
                    </div>
                    <h4 class="fw-bold mb-0 text-<?= $sc['color'] ?>"><?= $sc['count'] ?></h4>
                    <div class="x-small text-muted fw-semibold"><?= $sc['label'] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Filters + Search -->
        <div class="card card-glass border-0 shadow-sm rounded-4 mb-3">
            <div class="p-3 d-flex flex-wrap gap-3 align-items-center">
                <!-- Status filter tabs -->
                <div class="d-flex gap-1 flex-wrap">
                    <?php
                    $tabs = ['all' => 'All', 'submitted' => 'Pending', 'reviewed' => 'In Review', 'completed' => 'Approved'];
                    foreach ($tabs as $tab_val => $tab_label):
                        $active = $filter === $tab_val ? 'btn-primary' : 'btn-outline-secondary';
                    ?>
                        <a href="?status=<?= $tab_val ?><?= $search ? '&q=' . urlencode($search) : '' ?>"
                           class="btn btn-sm <?= $active ?> rounded-pill px-3">
                            <?= $tab_label ?>
                            <span class="ms-1 opacity-75">(<?= $counts[$tab_val] ?? 0 ?>)</span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <!-- Search -->
                <form method="GET" class="ms-auto d-flex gap-2 align-items-center" style="min-width:240px;">
                    <input type="hidden" name="status" value="<?= htmlspecialchars($filter) ?>">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text border-0 bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="q" class="form-control border-0 bg-light" placeholder="Search student or course…" value="<?= htmlspecialchars($search) ?>">
                        <?php if ($search): ?>
                            <a href="?status=<?= $filter ?>" class="btn btn-sm btn-light border-0"><i class="bi bi-x"></i></a>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">Search</button>
                </form>
            </div>
        </div>

        <!-- Submissions Table -->
        <div class="card card-glass border-0 shadow-sm rounded-4 overflow-hidden">
            <?php if (empty($submissions)): ?>
                <div class="text-center py-5 px-4">
                    <div class="bg-primary bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:80px;height:80px;">
                        <i class="bi bi-folder2-open fs-1 text-primary opacity-50"></i>
                    </div>
                    <h5 class="fw-bold mb-2">No submissions found</h5>
                    <p class="text-muted small">
                        <?= $search ? "No results match \"$search\". " : "" ?>
                        <?= $filter !== 'all' ? "Try switching the filter above." : "Students haven't submitted any capstone projects yet." ?>
                    </p>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Course / Project</th>
                            <th>Submitted</th>
                            <th>Scores</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($submissions as $s): ?>
                        <?php
                            $badgeStyle = match($s['status']) {
                                'completed' => 'bg-success bg-opacity-10 text-success border-success',
                                'reviewed'  => 'bg-info bg-opacity-10 text-info border-info',
                                'submitted' => 'bg-primary bg-opacity-10 text-primary border-primary',
                                default     => 'bg-secondary bg-opacity-10 text-secondary border-secondary',
                            };
                            $badgeLabel = match($s['status']) {
                                'completed' => '✓ Approved',
                                'reviewed'  => '⟳ Revision',
                                'submitted' => '⏳ Pending',
                                default     => ucfirst($s['status']),
                            };
                            // Check if cert issued
                            $c_stmt = $pdo->prepare("SELECT id FROM certificates WHERE user_id = ? AND course_id = ?");
                            $c_stmt->execute([$s['user_id'], $s['course_id']]);
                            $has_cert = (bool)$c_stmt->fetch();
                        ?>
                        <tr class="<?= $s['status'] === 'submitted' ? 'table-primary bg-opacity-5' : '' ?>">
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                         style="width:36px;height:36px;font-size:0.85rem;background:linear-gradient(135deg,#6366f1,#4f46e5);">
                                        <?= strtoupper(substr($s['student_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold small"><?= htmlspecialchars($s['student_name']) ?></div>
                                        <div class="x-small text-muted"><?= htmlspecialchars($s['student_email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small fw-semibold text-primary"><?= htmlspecialchars($s['course_title']) ?></div>
                                <div class="x-small text-muted"><i class="bi bi-file-earmark-code me-1"></i><?= htmlspecialchars($s['project_title']) ?></div>
                            </td>
                            <td>
                                <div class="small"><?= date('d M Y', strtotime($s['submitted_at'])) ?></div>
                                <div class="x-small text-muted"><?= date('h:i A', strtotime($s['submitted_at'])) ?></div>
                            </td>
                            <td>
                                <?php if ($s['mentor_rating_tech'] || $s['mentor_rating_comm']): ?>
                                    <div class="x-small">
                                        <div class="d-flex align-items-center gap-1 mb-1">
                                            <span class="text-primary fw-bold" style="width:20px;"><?= $s['mentor_rating_tech'] ?? 0 ?></span>
                                            <div class="progress flex-grow-1" style="height:5px;width:60px;">
                                                <div class="progress-bar bg-primary" style="width:<?= $s['mentor_rating_tech'] ?? 0 ?>%"></div>
                                            </div>
                                            <span class="text-muted" style="font-size:0.65rem;">Tech</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <span class="text-info fw-bold" style="width:20px;"><?= $s['mentor_rating_comm'] ?? 0 ?></span>
                                            <div class="progress flex-grow-1" style="height:5px;width:60px;">
                                                <div class="progress-bar bg-info" style="width:<?= $s['mentor_rating_comm'] ?? 0 ?>%"></div>
                                            </div>
                                            <span class="text-muted" style="font-size:0.65rem;">Comm</span>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="x-small text-muted">Not rated</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge border rounded-pill px-3 <?= $badgeStyle ?>" style="font-size:0.72rem;"><?= $badgeLabel ?></span>
                                <?php if ($has_cert): ?>
                                    <div class="x-small text-success mt-1"><i class="bi bi-patch-check-fill me-1"></i>Cert issued</div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="../<?= htmlspecialchars($s['zip_file']) ?>"
                                       class="btn btn-sm btn-outline-warning rounded-pill px-3" download title="Download ZIP">
                                        <i class="bi bi-file-earmark-zip-fill me-1"></i>ZIP
                                    </a>
                                    <button class="btn btn-sm btn-dark rounded-pill px-3"
                                            data-bs-toggle="modal" data-bs-target="#evalModal<?= $s['id'] ?>">
                                        <i class="bi bi-pencil-square me-1"></i>Evaluate
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Evaluation Modal -->
                        <div class="modal fade" id="evalModal<?= $s['id'] ?>" tabindex="-1" aria-labelledby="evalLabel<?= $s['id'] ?>">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content border-0 shadow-2xl rounded-4 overflow-hidden">
                                    <!-- Modal Header -->
                                    <div class="modal-header border-0 p-4 pb-0">
                                        <div>
                                            <h5 class="modal-title fw-bold mb-1" id="evalLabel<?= $s['id'] ?>">
                                                <i class="bi bi-clipboard2-check text-primary me-2"></i>Evaluate Project
                                            </h5>
                                            <p class="text-muted small mb-0"><?= htmlspecialchars($s['student_name']) ?> — <?= htmlspecialchars($s['project_title']) ?></p>
                                        </div>
                                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body p-4">
                                            <input type="hidden" name="submission_id" value="<?= $s['id'] ?>">

                                            <!-- Decision -->
                                            <div class="mb-4">
                                                <label class="form-label">Decision</label>
                                                <div class="d-flex gap-2 flex-wrap">
                                                    <?php
                                                    $decisions = [
                                                        'submitted' => ['Pending Review', 'secondary', 'bi-hourglass-split'],
                                                        'reviewed'  => ['Needs Revision', 'warning',   'bi-arrow-counterclockwise'],
                                                        'completed' => ['Approve ✓',     'success',   'bi-check-circle-fill'],
                                                    ];
                                                    foreach ($decisions as $dval => [$dlabel, $dcolor, $dicon]):
                                                    ?>
                                                    <label class="flex-fill" style="cursor:pointer;">
                                                        <input type="radio" name="status" value="<?= $dval ?>" class="d-none decision-radio"
                                                               <?= $s['status'] === $dval ? 'checked' : '' ?>>
                                                        <div class="border rounded-3 p-3 text-center decision-btn border-<?= $dcolor ?> <?= $s['status'] === $dval ? "bg-$dcolor bg-opacity-10 fw-bold" : '' ?>" style="transition:all 0.2s;">
                                                            <i class="bi <?= $dicon ?> text-<?= $dcolor ?> d-block fs-5 mb-1"></i>
                                                            <span class="small text-<?= $dcolor ?>"><?= $dlabel ?></span>
                                                        </div>
                                                    </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- Scores -->
                                            <div class="row g-3 mb-4">
                                                <div class="col-6">
                                                    <label class="form-label text-primary">Technical Score (%)</label>
                                                    <div class="input-group">
                                                        <input type="number" name="rating_tech" class="form-control" min="0" max="100"
                                                               value="<?= $s['mentor_rating_tech'] ?? 0 ?>"
                                                               oninput="updateScoreBar(this, 'techBar<?= $s['id'] ?>')">
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                    <div class="progress mt-2" style="height:6px;">
                                                        <div class="progress-bar bg-primary" id="techBar<?= $s['id'] ?>" style="width:<?= $s['mentor_rating_tech'] ?? 0 ?>%"></div>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label text-info">Communication (%)</label>
                                                    <div class="input-group">
                                                        <input type="number" name="rating_comm" class="form-control" min="0" max="100"
                                                               value="<?= $s['mentor_rating_comm'] ?? 0 ?>"
                                                               oninput="updateScoreBar(this, 'commBar<?= $s['id'] ?>')">
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                    <div class="progress mt-2" style="height:6px;">
                                                        <div class="progress-bar bg-info" id="commBar<?= $s['id'] ?>" style="width:<?= $s['mentor_rating_comm'] ?? 0 ?>%"></div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Feedback -->
                                            <div>
                                                <label class="form-label">Mentor Feedback & Summary</label>
                                                <textarea name="feedback" class="form-control" rows="4"
                                                          placeholder="Write a constructive summary of the student's performance, strengths, and areas to improve..."><?= htmlspecialchars($s['feedback'] ?? '') ?></textarea>
                                                <div class="x-small text-muted mt-1">This feedback will be emailed to the student.</div>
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
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Results count -->
        <?php if (!empty($submissions)): ?>
        <p class="text-muted small mt-3 text-end">
            Showing <?= count($submissions) ?> submission<?= count($submissions) !== 1 ? 's' : '' ?>
            <?= $filter !== 'all' ? "with status \"<strong>$filter</strong>\"" : '' ?>
            <?= $search ? "matching \"<strong>" . htmlspecialchars($search) . "</strong>\"" : '' ?>
        </p>
        <?php endif; ?>

    </div>
</div>

<script>
// ── Live score bar preview ───────────────────────────────────────────────
function updateScoreBar(input, barId) {
    const bar = document.getElementById(barId);
    if (bar) bar.style.width = Math.min(100, Math.max(0, input.value)) + '%';
}

// ── Radio-style decision cards ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.decision-radio').forEach(radio => {
        radio.addEventListener('change', function () {
            const container = this.closest('.d-flex');
            container.querySelectorAll('.decision-btn').forEach(btn => {
                btn.classList.remove('fw-bold');
                ['bg-secondary','bg-warning','bg-success','bg-opacity-10'].forEach(c => btn.classList.remove(c));
            });
            const activeBtn = this.nextElementSibling;
            activeBtn.classList.add('fw-bold', 'bg-opacity-10');
            const color = [...activeBtn.classList].find(c => c.startsWith('border-') && c !== 'border-0' && c !== 'border-opacity-25');
            if (color) activeBtn.classList.add(color.replace('border-', 'bg-'));
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
