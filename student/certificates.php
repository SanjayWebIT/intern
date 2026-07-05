<?php
// student/certificates.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('auth/login.php');
}

// Fetch certificates derived from 100% progress AND project completion (if exists)
// Fetch ALL enrolled courses to show progress
$stmt = $pdo->prepare("
    SELECT c.id as course_id, c.title, c.teaching_mode, e.progress_percent, e.enrolled_at,
    (SELECT status FROM project_submissions ps JOIN projects p ON ps.project_id = p.id WHERE p.course_id = c.id AND ps.user_id = e.user_id LIMIT 1) as project_status,
    (SELECT COUNT(*) FROM projects WHERE course_id = c.id) as has_project
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.id 
    WHERE e.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$enrolled_courses = $stmt->fetchAll();

foreach ($enrolled_courses as $course) {
    if ($course['teaching_mode'] === 'task') {
        // Task mode: All tasks must be approved
        $stmt_tasks = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ?");
        $stmt_tasks->execute([$course['course_id']]);
        $total_t = $stmt_tasks->fetchColumn();
        
        $stmt_subs = $pdo->prepare("SELECT COUNT(*) FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id WHERE it.course_id = ? AND ts.user_id = ? AND ts.status = 'approved'");
        $stmt_subs->execute([$course['course_id'], $_SESSION['user_id']]);
        $app_t = $stmt_subs->fetchColumn();
        
        $met_requirements = ($total_t > 0 && $app_t === $total_t);
    } else {
        // Video mode (including NULL): 100% progress + Project (if required)
        $met_requirements = ($course['progress_percent'] >= 100 && (!$course['has_project'] || $course['project_status'] === 'completed'));
    }

    if ($met_requirements) {
        $course_id = $course['course_id'];
        $stmt_check = $pdo->prepare("SELECT unique_code FROM certificates WHERE user_id = ? AND course_id = ?");
        $stmt_check->execute([$_SESSION['user_id'], $course_id]);
        if (!$stmt_check->fetch()) {
            $unique_code = strtoupper(uniqid('CERT-'));
            try {
                $pdo->prepare("INSERT INTO certificates (user_id, course_id, unique_code, status) VALUES (?, ?, ?, 'pending')")
                    ->execute([$_SESSION['user_id'], $course_id, $unique_code]);
            } catch (PDOException $e) {
                // Ignore if already exists via race condition
            }
        }
    }
}

// Now fetch the actual certificate records for display
$stmt = $pdo->prepare("
    SELECT cert.*, c.title as course_title 
    FROM certificates cert 
    JOIN courses c ON cert.course_id = c.id 
    WHERE cert.user_id = ? 
    ORDER BY cert.status ASC, cert.issued_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$certificates = $stmt->fetchAll();

?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <h3 class="fw-bold mb-4">My Certificates</h3>

        <!-- Filter / Tabs -->
        <div class="card card-glass border-0 p-2 mb-4 d-inline-flex flex-row gap-2 rounded-pill shadow-sm">
            <button class="btn btn-primary rounded-pill px-4" id="btnEarned">Earned Credentials</button>
            <button class="btn btn-outline-secondary border-0 rounded-pill px-4" id="btnProgress">In Progress</button>
        </div>

        <!-- Earned Certificates -->
        <div id="earnedSection">
            <?php if (empty($certificates)): ?>
                <div class="card card-glass p-5 text-center rounded-4 shadow-sm">
                    <div class="text-secondary mb-3"><i class="bi bi-award" style="font-size: 5rem; opacity: 0.3;"></i></div>
                    <h4 class="fw-bold">No High-End Credentials Yet</h4>
                    <p class="text-secondary max-w-500 mx-auto">Finish your internship modules and project tasks to receive your verified certification.</p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($certificates as $cert): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card card-glass border-0 shadow-sm rounded-4 overflow-hidden h-100">
                            <div class="p-3 text-center" style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-bottom: 2px solid #e2e8f0;">
                                <div class="bg-white rounded-circle shadow-sm mx-auto mb-2 d-flex align-items-center justify-content-center border" style="width: 70px; height: 70px; margin-top: -35px; border-width: 4px !important; border-color: #fff !important;">
                                    <i class="bi bi-award-fill text-<?= $cert['status'] === 'approved' ? 'warning' : 'secondary' ?> fs-1"></i>
                                </div>
                                <h6 class="fw-bold mb-1 mt-2"><?= htmlspecialchars($cert['course_title']) ?></h6>
                                <div class="mb-2">
                                    <?php if ($cert['status'] === 'approved'): ?>
                                        <span class="badge bg-success-subtle text-success-emphasis rounded-pill px-3">Approved & Verified</span>
                                    <?php elseif ($cert['status'] === 'rejected'): ?>
                                        <span class="badge bg-danger-subtle text-danger-emphasis rounded-pill px-3">Rejected / Action Needed</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3">Pending Verification</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-body p-4 text-center">
                                <div class="text-muted small mb-2">Issued on <?= date('M d, Y', strtotime($cert['issued_at'])) ?></div>
                                <div class="bg-light px-3 py-2 rounded text-dark small font-monospace mb-4 border border-dashed text-uppercase ls-1">
                                    ID: <?= htmlspecialchars($cert['unique_code']) ?>
                                </div>
                                <div class="d-grid gap-2">
                                    <a href="view_certificate.php?course_id=<?= $cert['course_id'] ?>" class="btn btn-<?= $cert['status'] === 'approved' ? 'primary' : 'warning text-dark' ?>-custom rounded-pill">
                                        <i class="bi <?= $cert['status'] === 'approved' ? 'bi-eye-fill' : 'bi-hourglass-split' ?> me-2"></i>
                                        <?= $cert['status'] === 'approved' ? 'View Certificate' : 'Check Status' ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- In Progress Courses (Hidden by default) -->
        <div id="progressSection" class="d-none">
            <div class="row g-4">
                <?php foreach ($enrolled_courses as $c): 
                    // Skip if already earned cert
                    $already_earned = false;
                    foreach($certificates as $cert) if($cert['course_id'] == $c['course_id']) $already_earned = true;
                    if($already_earned) continue;
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card card-glass border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-3"><?= htmlspecialchars($c['title']) ?></h6>
                            <div class="progress mb-3" style="height: 8px; border-radius: 10px;">
                                <div class="progress-bar bg-primary" style="width: <?= $c['progress_percent'] ?>%"></div>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mb-4">
                                <span>
                                    <?php if($c['teaching_mode'] === 'task'): ?>
                                        <i class="bi bi-list-task"></i> Internship Tasks
                                    <?php else: ?>
                                        Progress: <?= $c['progress_percent'] ?>%
                                    <?php endif; ?>
                                </span>
                                <span>
                                    <?php if($c['teaching_mode'] === 'task'): ?>
                                        <?php
                                        $stmt_tasks = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ?");
                                        $stmt_tasks->execute([$c['course_id']]);
                                        $t = $stmt_tasks->fetchColumn();
                                        $stmt_subs = $pdo->prepare("SELECT COUNT(*) FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id WHERE it.course_id = ? AND ts.user_id = ? AND ts.status = 'approved'");
                                        $stmt_subs->execute([$c['course_id'], $_SESSION['user_id']]);
                                        $a = $stmt_subs->fetchColumn();
                                        echo "$a / $t Appr.";
                                        ?>
                                    <?php elseif($c['has_project']): ?>
                                        <i class="bi bi-journal-code"></i> Project: 
                                        <span class="<?= $c['project_status'] === 'completed' ? 'text-success' : 'text-warning' ?>">
                                            <?= $c['project_status'] ? ucfirst($c['project_status']) : 'Required' ?>
                                        </span>
                                    <?php else: ?>
                                        No Project Task
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php $cont_url = ($c['teaching_mode'] === 'task') ? 'internship.php' : 'player.php'; ?>
                            <a href="<?= $cont_url ?>?course_id=<?= $c['course_id'] ?>" class="btn btn-sm btn-outline-primary w-100 rounded-pill">Continue Training</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('btnEarned').addEventListener('click', function() {
    this.classList.remove('btn-outline-secondary', 'border-0');
    this.classList.add('btn-primary');
    document.getElementById('btnProgress').classList.remove('btn-primary');
    document.getElementById('btnProgress').classList.add('btn-outline-secondary', 'border-0');
    document.getElementById('earnedSection').classList.remove('d-none');
    document.getElementById('progressSection').classList.add('d-none');
});

document.getElementById('btnProgress').addEventListener('click', function() {
    this.classList.remove('btn-outline-secondary', 'border-0');
    this.classList.add('btn-primary');
    document.getElementById('btnEarned').classList.remove('btn-primary');
    document.getElementById('btnEarned').classList.add('btn-outline-secondary', 'border-0');
    document.getElementById('progressSection').classList.remove('d-none');
    document.getElementById('earnedSection').classList.add('d-none');
});

function copyShareLink(code) {
    const link = '<?= SITE_URL ?>/verify.php?code=' + code;
    navigator.clipboard.writeText(link).then(() => alert('Link copied to clipboard!'));
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
