<?php
// admin/certificate_approvals.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

// Handle Approval/Rejection
$msg = ''; $msg_type = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'bulk_approve') {
        // Fetch all pending certs to notify them
        $pending = $pdo->query("
            SELECT cert.id, u.name, u.email, c.title as course_title 
            FROM certificates cert
            JOIN courses c ON cert.course_id = c.id
            JOIN users u ON cert.user_id = u.id
            WHERE cert.status = 'pending'
        ")->fetchAll();

        $stmt = $pdo->prepare("UPDATE certificates SET status = 'approved' WHERE status = 'pending'");
        if ($stmt->execute()) {
            $count = $stmt->rowCount();
            foreach ($pending as $info) {
                $sub = "Certificate Issued: " . $info['course_title'];
                $msg_body = "Congratulations " . $info['name'] . "!\n\nYour certificate for '" . $info['course_title'] . "' has been approved and is now available for download.\n\nYou can view and download it from your student dashboard.\n\nRegards,\n" . SITE_NAME;
                sendEmail($info['email'], $sub, $msg_body);
                
                // Fetch student ID for notification
                $u_stmt = $pdo->prepare("SELECT user_id FROM certificates WHERE id = ?");
                $u_stmt->execute([$info['id']]);
                $uid = $u_stmt->fetchColumn();
                addNotification($uid, "Your certificate for '" . $info['course_title'] . "' has been approved!", "success");
            }
            $msg = "Successfully approved <strong>$count</strong> certificates and sent notifications.";
        }
    } else {
        $cert_id = (int)$_POST['cert_id'];
        $status  = in_array($_POST['status'], ['approved','rejected','pending']) ? $_POST['status'] : 'pending';
        $stmt = $pdo->prepare("UPDATE certificates SET status = ? WHERE id = ?");
        if ($stmt->execute([$status, $cert_id])) {
            $msg = "Certificate <strong>" . ucfirst($status) . "</strong> successfully!";

            // Notify Student
            $row = $pdo->prepare("
                SELECT u.name, u.email, c.title as course_title 
                FROM certificates cert
                JOIN courses c ON cert.course_id = c.id
                JOIN users u ON cert.user_id = u.id
                WHERE cert.id = ?
            ");
            $row->execute([$cert_id]);
            $info = $row->fetch();
            if ($info) {
                if ($status === 'approved') {
                    $sub = "Certificate Issued: " . $info['course_title'];
                    $msg_body = "Congratulations " . $info['name'] . "!\n\nYour certificate for '" . $info['course_title'] . "' has been approved and is now available for download.\n\nYou can view and download it from your student dashboard.\n\nRegards,\n" . SITE_NAME;
                } else {
                    $sub = "Certificate Update: " . $info['course_title'];
                    $msg_body = "Hello " . $info['name'] . ",\n\nYour certificate for '" . $info['course_title'] . "' is currently " . $status . ".\n\nRegards,\n" . SITE_NAME;
                }
                sendEmail($info['email'], $sub, $msg_body);
                
                // In-app notification
                $notif_msg = $status === 'approved' 
                    ? "Congratulations! Your certificate for '" . $info['course_title'] . "' is now available."
                    : "Update: Your certificate for '" . $info['course_title'] . "' status is now " . $status . ".";
                
                $u_stmt = $pdo->prepare("SELECT user_id FROM certificates WHERE id = ?");
                $u_stmt->execute([$cert_id]);
                $uid = $u_stmt->fetchColumn();
                addNotification($uid, $notif_msg, $status === 'approved' ? 'success' : 'info');
            }
        } else {
            $msg = "Failed to update certificate status."; $msg_type = 'danger';
        }
    }
}

// Fetch all certificates with task progress info
$stmt = $pdo->query("
    SELECT cert.*, u.name as student_name, u.email as student_email,
           c.title as course_title, c.teaching_mode, c.id as course_id, c.required_tasks,
           inst.name as instructor_name
    FROM certificates cert
    JOIN users u ON cert.user_id = u.id
    JOIN courses c ON cert.course_id = c.id
    JOIN users inst ON c.instructor_id = inst.id
    ORDER BY FIELD(cert.status,'pending','approved','rejected'), cert.issued_at DESC
");
$certificates = $stmt->fetchAll();

// Count stats
$pending_count  = count(array_filter($certificates, fn($c) => $c['status'] === 'pending'));
$approved_count = count(array_filter($certificates, fn($c) => $c['status'] === 'approved'));
$rejected_count = count(array_filter($certificates, fn($c) => $c['status'] === 'rejected'));
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1"><i class="bi bi-patch-check-fill me-2 text-danger"></i>Certificate Approvals</h3>
                <p class="text-muted small mb-0">Review and issue certificates after all tasks are approved</p>
            </div>
            <div class="d-flex gap-2">
                <?php if ($pending_count > 0): ?>
                <form method="POST" onsubmit="return confirm('Are you sure you want to approve ALL pending certificates? This will notify all students.');">
                    <input type="hidden" name="action" value="bulk_approve">
                    <button type="submit" class="btn btn-success rounded-pill px-4">
                        <i class="bi bi-check-all me-2"></i>Approve All Pending
                    </button>
                </form>
                <?php endif; ?>
                <a href="settings.php?tab=certs" class="btn btn-outline-primary rounded-pill px-4">
                    <i class="bi bi-gear me-2"></i>Cert Settings
                </a>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= $msg_type ?> border-0 shadow-sm rounded-3 mb-4">
                <i class="bi bi-check-circle-fill me-2"></i><?= $msg ?>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center bg-warning bg-opacity-10">
                    <div class="fw-bold fs-2 text-warning"><?= $pending_count ?></div>
                    <div class="small text-muted fw-medium">Pending Approval</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center bg-success bg-opacity-10">
                    <div class="fw-bold fs-2 text-success"><?= $approved_count ?></div>
                    <div class="small text-muted fw-medium">Approved & Issued</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 text-center bg-danger bg-opacity-10">
                    <div class="fw-bold fs-2 text-danger"><?= $rejected_count ?></div>
                    <div class="small text-muted fw-medium">Rejected</div>
                </div>
            </div>
        </div>

        <?php if (empty($certificates)): ?>
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                <i class="bi bi-patch-check text-muted" style="font-size: 4rem; opacity: 0.2;"></i>
                <h5 class="fw-bold mt-3">No Certificates Yet</h5>
                <p class="text-muted">Certificates are auto-generated when students complete all their tasks.</p>
            </div>
        <?php else: ?>

        <!-- Pending First -->
        <?php
        $pending_certs  = array_filter($certificates, fn($c) => $c['status'] === 'pending');
        $other_certs    = array_filter($certificates, fn($c) => $c['status'] !== 'pending');
        ?>

        <?php if (!empty($pending_certs)): ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="p-4 border-bottom d-flex align-items-center gap-3"
                 style="background: linear-gradient(135deg, #fff7ed, #fef3c7);">
                <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                    <i class="bi bi-hourglass-split fw-bold"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-0">Pending Approval</h5>
                    <p class="text-muted small mb-0">These students have completed all tasks and are awaiting your certificate approval</p>
                </div>
                <span class="badge bg-warning text-dark ms-auto px-3 py-2 rounded-pill fs-6"><?= count($pending_certs) ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Course / Instructor</th>
                            <th>Mode</th>
                            <th>Progress</th>
                            <th>Project</th>
                            <th>Issued</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_certs as $cert): ?>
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
                                    $proj_status = '<span class="badge bg-success-subtle text-success border border-success border-opacity-10 rounded-pill px-2">✅ Done</span>';
                                } else {
                                    $proj_status = '<span class="badge bg-warning-subtle text-warning border border-warning border-opacity-10 rounded-pill px-2">Pending</span>';
                                }
                            }

                            $prog_html = '';
                            $req_t = (int)($cert['required_tasks'] ?? 3);
                            if ($cert['teaching_mode'] === 'video') {
                                $stmt_e = $pdo->prepare("SELECT progress_percent FROM enrollments WHERE user_id = ? AND course_id = ?");
                                $stmt_e->execute([$cert['user_id'], $cert['course_id']]);
                                $progress = (int)$stmt_e->fetchColumn();
                                $prog_html = '
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 6px; width: 60px;">
                                        <div class="progress-bar bg-primary" style="width: '.$progress.'%;"></div>
                                    </div>
                                    <span class="small fw-bold">'.$progress.'%</span>
                                </div>';
                            } else {
                                $ap = $pdo->prepare("SELECT COUNT(*) FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id WHERE it.course_id = ? AND ts.user_id = ? AND ts.status = 'approved'");
                                $ap->execute([$cert['course_id'], $cert['user_id']]); $done_t = $ap->fetchColumn();
                                $prog_perc = ($req_t > 0) ? round(($done_t/$req_t)*100) : 0;
                                $prog_html = '
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 6px; width: 60px;">
                                        <div class="progress-bar bg-success" style="width: '.$prog_perc.'%;"></div>
                                    </div>
                                    <span class="small fw-bold text-success">'.$done_t.'/'.$req_t.'</span>
                                </div>';
                            }
                        ?>
                        <tr class="table-warning bg-opacity-10">
                            <td class="ps-4">
                                <div class="fw-bold"><?= htmlspecialchars($cert['student_name']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($cert['student_email']) ?></div>
                            </td>
                            <td>
                                <div class="fw-medium small"><?= htmlspecialchars($cert['course_title']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($cert['instructor_name']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-<?= $cert['teaching_mode'] === 'video' ? 'primary' : 'success' ?> bg-opacity-10 text-<?= $cert['teaching_mode'] === 'video' ? 'primary' : 'success' ?> small">
                                    <?= ucfirst($cert['teaching_mode']) ?>
                                </span>
                            </td>
                            <td><?= $prog_html ?></td>
                            <td><?= $proj_status ?></td>
                            <td><small class="text-muted"><?= date('d M Y', strtotime($cert['issued_at'])) ?></small></td>
                            <td class="text-end pe-4">
                                <div class="d-flex gap-2 justify-content-end">
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="cert_id" value="<?= $cert['id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="status" value="approved">
                                        <button class="btn btn-sm btn-success rounded-pill px-3 fw-bold">
                                            <i class="bi bi-check-lg me-1"></i>Approve
                                        </button>
                                    </form>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="cert_id" value="<?= $cert['id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="status" value="rejected">
                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                            <i class="bi bi-x-lg me-1"></i>Reject
                                        </button>
                                    </form>
                                    <a href="../student/view_certificate.php?course_id=<?= $cert['course_id'] ?>&student_id=<?= $cert['user_id'] ?>"
                                       target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill">
                                        <i class="bi bi-eye"></i>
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

        <!-- Approved / Rejected -->
        <?php if (!empty($other_certs)): ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="p-4 border-bottom">
                <h5 class="fw-bold mb-0">All Processed Certificates</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Course / Instructor</th>
                            <th>Mode</th>
                            <th>Progress</th>
                            <th>Project</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($other_certs as $cert): ?>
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
                                $ap = $pdo->prepare("SELECT COUNT(*) FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id WHERE it.course_id = ? AND ts.user_id = ? AND ts.status = 'approved'");
                                $ap->execute([$cert['course_id'], $cert['user_id']]); $done_t = $ap->fetchColumn();
                                $req_t = (int)($cert['required_tasks'] ?? 3);
                                $prog_html = '<span class="small fw-bold text-success">'.$done_t.'/'.$req_t.'</span>';
                            }
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold"><?= htmlspecialchars($cert['student_name']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($cert['student_email']) ?></div>
                            </td>
                            <td>
                                <div class="fw-medium small"><?= htmlspecialchars($cert['course_title']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($cert['instructor_name']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark small border"><?= ucfirst($cert['teaching_mode']) ?></span>
                            </td>
                            <td><?= $prog_html ?></td>
                            <td><?= $proj_status ?></td>
                            <td>
                                <span class="badge rounded-pill
                                    <?= $cert['status'] === 'approved' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= ucfirst($cert['status']) ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex gap-2 justify-content-end">
                                    <?php if ($cert['status'] !== 'approved'): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="cert_id" value="<?= $cert['id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="status" value="approved">
                                        <button class="btn btn-sm btn-outline-success rounded-pill px-2">Re-Approve</button>
                                    </form>
                                    <?php endif; ?>
                                    <a href="../student/view_certificate.php?course_id=<?= $cert['course_id'] ?>&student_id=<?= $cert['user_id'] ?>"
                                       target="_blank" class="btn btn-sm btn-outline-dark rounded-pill">
                                        <i class="bi bi-eye"></i>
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

        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
