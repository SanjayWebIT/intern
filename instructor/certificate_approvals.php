<?php
// instructor/certificate_approvals.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

$instructor_id = $_SESSION['user_id'];
$msg = ''; $msg_type = 'success';

// Handle Approval/Rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $cert_id = (int)$_POST['cert_id'];
    $status  = in_array($_POST['status'], ['approved','rejected','pending']) ? $_POST['status'] : 'pending';

    // Verify ownership: certificate → course → this instructor
    $check = $pdo->prepare("
        SELECT cert.id FROM certificates cert
        JOIN courses c ON cert.course_id = c.id
        WHERE cert.id = ? AND c.instructor_id = ?
    ");
    $check->execute([$cert_id, $instructor_id]);
    if ($check->fetch()) {
        $pdo->prepare("UPDATE certificates SET status = ? WHERE id = ?")->execute([$status, $cert_id]);
        $msg = "Certificate <strong>" . ucfirst($status) . "</strong> successfully!";
    } else {
        $msg = "Unauthorized action."; $msg_type = 'danger';
    }
}

// Fetch certificates for this instructor's courses
$stmt = $pdo->prepare("
    SELECT cert.*, u.name as student_name, u.email as student_email,
           c.title as course_title, c.teaching_mode, c.id as course_id
    FROM certificates cert
    JOIN users u ON cert.user_id = u.id
    JOIN courses c ON cert.course_id = c.id
    WHERE c.instructor_id = ?
    ORDER BY FIELD(cert.status,'pending','approved','rejected'), cert.issued_at DESC
");
$stmt->execute([$instructor_id]);
$certificates = $stmt->fetchAll();

$pending_count  = count(array_filter($certificates, fn($c) => $c['status'] === 'pending'));
$approved_count = count(array_filter($certificates, fn($c) => $c['status'] === 'approved'));
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="bi bi-patch-check-fill me-2 text-warning"></i>Student Certificates</h3>
                <p class="text-muted small mb-0">Certificates for your courses — pending & issued</p>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msg_type ?> border-0 shadow-sm rounded-3 mb-4">
                <i class="bi bi-info-circle-fill me-2"></i><?= $msg ?>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center bg-warning bg-opacity-10">
                    <div class="fw-bold fs-2 text-warning"><?= $pending_count ?></div>
                    <div class="small text-muted">Pending Admin Approval</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center bg-success bg-opacity-10">
                    <div class="fw-bold fs-2 text-success"><?= $approved_count ?></div>
                    <div class="small text-muted">Issued to Students</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center bg-primary bg-opacity-10">
                    <div class="fw-bold fs-2 text-primary"><?= count($certificates) ?></div>
                    <div class="small text-muted">Total Certificates</div>
                </div>
            </div>
        </div>

        <?php if (empty($certificates)): ?>
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                <i class="bi bi-award text-muted" style="font-size: 4rem; opacity: 0.2;"></i>
                <h5 class="fw-bold mt-3">No Certificates Yet</h5>
                <p class="text-muted">Certificates will appear here once students complete all their tasks.</p>
            </div>
        <?php else: ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="p-4 border-bottom">
                <h5 class="fw-bold mb-0">All Certificates <span class="badge bg-primary ms-2"><?= count($certificates) ?></span></h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Course</th>
                            <th>Mode</th>
                            <th>Progress</th>
                            <th>Project</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($certificates as $cert): ?>
                        <?php
                            $proj_status = '<span class="text-muted small">N/A</span>';
                            $p_stmt = $pdo->prepare("SELECT id FROM projects WHERE course_id = ?");
                            $p_stmt->execute([$cert['course_id']]);
                            $project = $p_stmt->fetch();
                            if ($project) {
                                $ps_stmt = $pdo->prepare("SELECT status FROM project_submissions WHERE project_id = ? AND user_id = ?");
                                $ps_stmt->execute([$project['id'], $cert['user_id']]);
                                $psub = $ps_stmt->fetch();
                                if ($psub && $psub['status'] === 'completed') {
                                    $proj_status = '<span class="text-success small">✅ Done</span>';
                                } else {
                                    $proj_status = '<span class="text-warning small">Pending</span>';
                                }
                            }

                            $prog_html = '';
                            if ($cert['teaching_mode'] === 'video') {
                                $stmt_e = $pdo->prepare("SELECT progress_percent FROM enrollments WHERE user_id = ? AND course_id = ?");
                                $stmt_e->execute([$cert['user_id'], $cert['course_id']]);
                                $progress = (int)$stmt_e->fetchColumn();
                                $prog_html = '<span class="small fw-bold">'.$progress.'%</span>';
                            } else {
                                $tp = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ?");
                                $tp->execute([$cert['course_id']]); $total_t = $tp->fetchColumn();
                                $ap = $pdo->prepare("SELECT COUNT(*) FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id WHERE it.course_id = ? AND ts.user_id = ? AND ts.status = 'approved'");
                                $ap->execute([$cert['course_id'], $cert['user_id']]); $done_t = $ap->fetchColumn();
                                $prog_html = '<span class="small fw-bold text-success">'.$done_t.'/'.$total_t.'</span>';
                            }
                        ?>
                        <tr class="<?= $cert['status'] === 'pending' ? 'table-warning bg-opacity-10' : '' ?>">
                            <td class="ps-4">
                                <div class="fw-bold"><?= htmlspecialchars($cert['student_name']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($cert['student_email']) ?></div>
                            </td>
                            <td><span class="small fw-medium"><?= htmlspecialchars($cert['course_title']) ?></span></td>
                            <td><span class="badge bg-light text-dark small border"><?= ucfirst($cert['teaching_mode']) ?></span></td>
                            <td><?= $prog_html ?></td>
                            <td><?= $proj_status ?></td>
                            <td>
                                <span class="badge rounded-pill
                                    <?= $cert['status'] === 'approved' ? 'bg-success' : ($cert['status'] === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                                    <?= ucfirst($cert['status']) ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex gap-1 justify-content-end">
                                    <a href="../student/view_certificate.php?course_id=<?= $cert['course_id'] ?>&student_id=<?= $cert['user_id'] ?>"
                                       target="_blank" class="btn btn-sm btn-outline-dark rounded-pill">
                                        <i class="bi bi-eye me-1"></i>Preview
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div class="alert alert-info border-0 bg-opacity-10 rounded-4 mt-4 d-flex gap-3 align-items-start">
            <i class="bi bi-info-circle-fill fs-4 text-primary mt-1"></i>
            <div>
                <strong>How it works:</strong> When a student completes all tasks (and they're approved), the system auto-generates a certificate with <em>pending</em> status.
                The Admin then reviews and approves it — once approved, the student can download their certificate.
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
