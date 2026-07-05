<?php
// instructor/index.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

$instructor_id = $_SESSION['user_id'];

// ── Scoped Stats (instructor's own courses) ────────────────────────────
$my_courses     = (int)$pdo->prepare("SELECT COUNT(*) FROM courses WHERE instructor_id = ?")->execute([$instructor_id]) ? (int)$pdo->prepare("SELECT COUNT(*) FROM courses WHERE instructor_id = ?")->execute([$instructor_id]) : 0;
$stmt = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE instructor_id = ?");
$stmt->execute([$instructor_id]);
$my_courses = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT e.user_id) FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.instructor_id = ?");
$stmt->execute([$instructor_id]);
$my_students = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id JOIN courses c ON it.course_id = c.id WHERE c.instructor_id = ? AND ts.status = 'pending'");
$stmt->execute([$instructor_id]);
$pending_task_reviews = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM project_submissions ps JOIN projects p ON ps.project_id = p.id JOIN courses c ON p.course_id = c.id WHERE c.instructor_id = ? AND ps.status = 'submitted'");
$stmt->execute([$instructor_id]);
$pending_projects = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(pay.amount),0) FROM payments pay JOIN courses c ON pay.course_id = c.id WHERE c.instructor_id = ? AND pay.status = 'successful'");
$stmt->execute([$instructor_id]);
$my_revenue = (float)$stmt->fetchColumn();

// ── My Courses ─────────────────────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT c.*, cat.name AS category_name, cat.icon AS category_icon,
           (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) AS enrolled_count
    FROM courses c
    LEFT JOIN categories cat ON c.category_id = cat.id
    WHERE c.instructor_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$instructor_id]);
$courses = $stmt->fetchAll();

// ── Recent Submissions (instructor scoped) ─────────────────────────────
$stmt = $pdo->prepare("
    SELECT ts.*, it.title as task_title, u.name as student_name, c.title as course_title
    FROM task_submissions ts
    JOIN internship_tasks it ON ts.task_id = it.id
    JOIN courses c ON it.course_id = c.id
    JOIN users u ON ts.user_id = u.id
    WHERE c.instructor_id = ?
    ORDER BY ts.submitted_at DESC
    LIMIT 6
");
$stmt->execute([$instructor_id]);
$recent_subs = $stmt->fetchAll();
?>

<div class="row g-0">
    <?php include 'sidebar.php'; ?>

    <div class="col-lg-10 p-4 min-vh-100">

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Welcome back, <?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?>! 👋</h4>
                <p class="text-muted small mb-0">Here's what's happening with your courses today.</p>
            </div>
            <a href="add_course.php" class="btn btn-primary-custom rounded-pill px-4">
                <i class="bi bi-plus-circle me-2"></i>New Course
            </a>
        </div>

        <!-- Stat Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3 animate-fade-in-1">
                <div class="stat-card border-start border-4 border-primary">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-secondary fw-bold small text-uppercase ls-1 mb-2">My Courses</p>
                            <h2 class="fw-bold mb-0 text-primary"><?= $my_courses ?></h2>
                            <p class="text-muted smaller mb-0 mt-1">Active content tracks</p>
                        </div>
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-journal-album"></i>
                        </div>
                    </div>
                    <div class="stat-badge text-primary"><i class="bi bi-journal-album"></i></div>
                </div>
            </div>
            <div class="col-md-3 animate-fade-in-2">
                <div class="stat-card border-start border-4 border-success">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-secondary fw-bold small text-uppercase ls-1 mb-2">My Students</p>
                            <h2 class="fw-bold mb-0 text-success"><?= $my_students ?></h2>
                            <p class="text-muted smaller mb-0 mt-1">Enrolled learners</p>
                        </div>
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="bi bi-people"></i>
                        </div>
                    </div>
                    <div class="stat-badge text-success"><i class="bi bi-people"></i></div>
                </div>
            </div>
            <div class="col-md-3 animate-fade-in-3">
                <div class="stat-card border-start border-4 border-warning">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-secondary fw-bold small text-uppercase ls-1 mb-2">Pending Reviews</p>
                            <h2 class="fw-bold mb-0 text-warning"><?= $pending_task_reviews + $pending_projects ?></h2>
                            <p class="text-muted smaller mb-0 mt-1"><?= $pending_task_reviews ?> tasks, <?= $pending_projects ?> projects</p>
                        </div>
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>
                    <div class="stat-badge text-warning"><i class="bi bi-hourglass-split"></i></div>
                </div>
            </div>
            <div class="col-md-3 animate-fade-in-3">
                <div class="stat-card border-start border-4 border-info">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-secondary fw-bold small text-uppercase ls-1 mb-2">Revenue</p>
                            <h2 class="fw-bold mb-0 text-info">&#8377;<?= number_format($my_revenue, 0) ?></h2>
                            <p class="text-muted smaller mb-0 mt-1">From your courses</p>
                        </div>
                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                            <i class="bi bi-currency-rupee"></i>
                        </div>
                    </div>
                    <div class="stat-badge text-info"><i class="bi bi-currency-rupee"></i></div>
                </div>
            </div>
        </div>

        <!-- Pending Reviews Alert -->
        <?php if ($pending_task_reviews > 0 || $pending_projects > 0): ?>
        <div class="action-banner mb-4" style="background:linear-gradient(135deg,#fff7ed,#fef3c7);border:1px solid rgba(245,158,11,0.2);">
            <div class="bg-warning text-dark rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                <i class="bi bi-hourglass-split fw-bold"></i>
            </div>
            <div class="flex-grow-1">
                <div class="fw-bold">
                    <?php if ($pending_task_reviews > 0): ?>
                        <?= $pending_task_reviews ?> task submission<?= $pending_task_reviews > 1 ? 's' : '' ?> awaiting review
                    <?php endif; ?>
                    <?php if ($pending_projects > 0): ?>
                        <?= $pending_task_reviews > 0 ? ' &amp; ' : '' ?><?= $pending_projects ?> project<?= $pending_projects > 1 ? 's' : '' ?> pending approval
                    <?php endif; ?>
                </div>
                <div class="small text-muted">Students are waiting for your feedback.</div>
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                <?php if ($pending_task_reviews > 0): ?>
                    <a href="task_reviews.php" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold">
                        <i class="bi bi-list-check me-1"></i>Tasks
                    </a>
                <?php endif; ?>
                <?php if ($pending_projects > 0): ?>
                    <a href="project_submissions.php" class="btn btn-outline-dark btn-sm rounded-pill px-3 fw-bold">
                        <i class="bi bi-briefcase me-1"></i>Projects
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Recent Submissions -->
            <div class="col-lg-7">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Recent Submissions</h5>
                    <a href="task_reviews.php" class="small text-primary text-decoration-none">View All <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="card card-glass border-0 shadow-sm overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Student</th>
                                    <th>Task</th>
                                    <th>Submitted</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_subs)): ?>
                                    <tr><td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-2 d-block mb-2 opacity-25"></i>No submissions yet.
                                    </td></tr>
                                <?php else: ?>
                                    <?php foreach ($recent_subs as $rs): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                                     style="width:32px;height:32px;font-size:0.8rem;background:linear-gradient(135deg,#6366f1,#4f46e5);">
                                                    <?= strtoupper(substr($rs['student_name'], 0, 1)) ?>
                                                </div>
                                                <span class="small fw-semibold"><?= htmlspecialchars($rs['student_name']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold text-truncate" style="max-width:140px;"><?= htmlspecialchars($rs['task_title']) ?></div>
                                            <div class="x-small text-muted"><?= htmlspecialchars($rs['course_title']) ?></div>
                                        </td>
                                        <td><span class="x-small text-muted"><?= date('M j, g:i a', strtotime($rs['submitted_at'])) ?></span></td>
                                        <td>
                                            <?php
                                            $sc = match($rs['status']) { 'approved' => 'success', 'rejected' => 'danger', default => 'warning' };
                                            ?>
                                            <span class="badge rounded-pill bg-<?= $sc ?> bg-opacity-15 text-<?= $sc ?> border border-<?= $sc ?> border-opacity-25 x-small">
                                                <?= ucfirst($rs['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="task_reviews.php?id=<?= $rs['id'] ?>" class="btn btn-sm btn-dark rounded-pill px-3">Review</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Quick Actions + My Courses -->
            <div class="col-lg-5">
                <h5 class="fw-bold mb-3">My Courses</h5>
                <?php if (empty($courses)): ?>
                    <div class="card card-glass p-5 text-center border-0">
                        <i class="bi bi-journal-plus fs-1 text-primary opacity-50 mb-3"></i>
                        <p class="text-secondary mb-3">No courses yet. Create your first one!</p>
                        <a href="add_course.php" class="btn btn-primary-custom rounded-pill px-4">Create Course</a>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach (array_slice($courses, 0, 5) as $c): ?>
                        <div class="card card-glass border-0 shadow-sm p-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-3 bg-primary bg-opacity-10 d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;font-size:1.3rem;">
                                    <?= $c['category_icon'] ?? '📚' ?>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold small text-truncate"><?= htmlspecialchars($c['title']) ?></div>
                                    <div class="x-small text-muted">
                                        <i class="bi bi-people me-1"></i><?= $c['enrolled_count'] ?> students
                                        <span class="badge ms-2 rounded-pill bg-<?= $c['status'] === 'published' ? 'success' : 'warning' ?> bg-opacity-15 text-<?= $c['status'] === 'published' ? 'success' : 'warning' ?>" style="font-size:0.62rem;"><?= ucfirst($c['status'] ?? 'draft') ?></span>
                                    </div>
                                </div>
                                <div class="d-flex gap-1 flex-shrink-0">
                                    <a href="manage_course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary rounded-3 px-2"><i class="bi bi-pencil"></i></a>
                                    <a href="../course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-3 px-2" target="_blank"><i class="bi bi-eye"></i></a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (count($courses) > 5): ?>
                        <a href="courses.php" class="btn btn-outline-primary rounded-pill w-100">View All <?= count($courses) ?> Courses <i class="bi bi-arrow-right ms-1"></i></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
