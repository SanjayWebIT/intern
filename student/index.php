<?php
// student/index.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('auth/login.php');
}

// Auto-migration for student dashboard columns (Run FIRST to avoid query errors)
try {
    $cols = $pdo->query("SHOW COLUMNS FROM `task_submissions`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('checked_at', $cols)) {
        $pdo->exec("ALTER TABLE task_submissions ADD COLUMN checked_at TIMESTAMP NULL DEFAULT NULL");
    }
    if (!in_array('file_path', $cols)) {
        $pdo->exec("ALTER TABLE task_submissions ADD COLUMN file_path VARCHAR(255)");
    }
    
    // Check Courses table
    $c_cols = $pdo->query("SHOW COLUMNS FROM `courses`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('required_tasks', $c_cols)) {
        $pdo->exec("ALTER TABLE courses ADD COLUMN required_tasks INT DEFAULT 0");
    }
} catch (Exception $e) { }

// Fetch enrolled courses for the student
$enrollments = [];
try {
    $stmt = $pdo->prepare("
        SELECT c.id, c.title, c.thumbnail, c.teaching_mode, c.required_tasks, e.progress_percent
        FROM enrollments e 
        JOIN courses c ON e.course_id = c.id 
        WHERE e.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $enrollments = $stmt->fetchAll();

    // Map project status separately to avoid complex join failures
    foreach ($enrollments as &$course) {
        $course['has_project'] = 0;
        $course['project_status'] = null;
        
        try {
            $p_stmt = $pdo->prepare("SELECT id FROM projects WHERE course_id = ? LIMIT 1");
            $p_stmt->execute([$course['id']]);
            if ($p_stmt->fetch()) {
                $course['has_project'] = 1;
                $ps_stmt = $pdo->prepare("SELECT status FROM project_submissions WHERE user_id = ? AND project_id IN (SELECT id FROM projects WHERE course_id = ?) LIMIT 1");
                $ps_stmt->execute([$_SESSION['user_id'], $course['id']]);
                $ps = $ps_stmt->fetch();
                $course['project_status'] = $ps ? $ps['status'] : null;
            }
        } catch (Exception $e) {}
    }
} catch (Exception $e) { }

// Count actual certificates earned
$certs_earned = 0;
foreach($enrollments as $e) {
    if ($e['teaching_mode'] === 'task') {
        // For task-based, check if all PUBLISHED tasks are approved
        $stmt_tasks = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ? AND status = 'published'");
        $stmt_tasks->execute([$e['id']]);
        $total_tasks = $stmt_tasks->fetchColumn();

        $stmt_subs = $pdo->prepare("SELECT COUNT(*) FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id WHERE it.course_id = ? AND ts.user_id = ? AND ts.status = 'approved' AND it.status = 'published'");
        $stmt_subs->execute([$e['id'], $_SESSION['user_id']]);
        $approved_tasks = $stmt_subs->fetchColumn();

        if ($total_tasks > 0 && (int)$approved_tasks >= (int)$total_tasks) {
            $certs_earned++;
        }
    } else {
        if ($e['progress_percent'] >= 100 && (!$e['has_project'] || $e['project_status'] === 'completed')) {
            $certs_earned++;
        }
    }
}

// Fetch active public coupons
try {
    $stmt_cp = $pdo->query("SELECT * FROM coupons WHERE is_active = 1 AND (valid_until >= CURDATE() OR valid_until IS NULL) AND (max_uses IS NULL OR used_count < max_uses) LIMIT 2");
    $active_coupons = $stmt_cp->fetchAll();
} catch (PDOException $e) {
    $active_coupons = [];
}

// Fetch available internships the student is NOT enrolled in
$available_internships = [];
try {
    $stmt_avail = $pdo->prepare("
        SELECT id, title, thumbnail, teaching_mode, duration_weeks, price, discount_price 
        FROM courses 
        WHERE id NOT IN (SELECT course_id FROM enrollments WHERE user_id = ?) 
        AND status = 'published'
        LIMIT 3
    ");
    $stmt_avail->execute([$_SESSION['user_id']]);
    $available_internships = $stmt_avail->fetchAll();
} catch (Exception $e) { }
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-0 min-vh-100 bg-light bg-opacity-50">
        <!-- Creative Header Banner -->
        <div class="p-5 text-white mb-4 position-relative overflow-hidden shadow-sm" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); border-radius: 0 0 2.5rem 2.5rem;">
            <div class="position-relative z-1">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="fw-bold mb-1">Hello, <?= explode(' ', $_SESSION['user_name'])[0] ?>! 👋</h2>
                        <p class="opacity-75 mb-0">Welcome back to your internship workspace. Ready to master new skills?</p>
                    </div>
                    <div class="d-none d-md-block text-end">
                        <div class="badge bg-primary bg-opacity-20 text-primary border border-primary border-opacity-25 px-3 py-2 rounded-pill">
                            <i class="bi bi-calendar3 me-2"></i><?= date('F d, Y') ?>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Decorative circle -->
            <div class="position-absolute top-0 end-0 translate-middle bg-primary opacity-10 rounded-circle" style="width: 300px; height: 300px; margin-top: -50px; margin-right: -50px;"></div>
        </div>

        <div class="px-4 pb-5">
            <!-- Stats Grid -->
            <div class="row g-4 mb-5 mt-n5 position-relative z-2">
                <div class="col-md-4">
                    <div class="card border-0 shadow-lg rounded-4 p-4 text-center h-100 animate-fade-in" style="animation-delay: 0.1s;">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-briefcase fs-4"></i>
                        </div>
                        <h6 class="text-secondary small fw-bold text-uppercase ls-1">Active Tracks</h6>
                        <h2 class="fw-bold mb-0"><?= count($enrollments) ?></h2>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-lg rounded-4 p-4 text-center h-100 animate-fade-in" style="animation-delay: 0.2s;">
                        <div class="bg-success bg-opacity-10 text-success rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-check2-circle fs-4"></i>
                        </div>
                        <h6 class="text-secondary small fw-bold text-uppercase ls-1">Completed</h6>
                        <h2 class="fw-bold mb-0">
                            <?php
                            $completed_count = 0;
                            foreach($enrollments as $e) {
                                if ($e['teaching_mode'] === 'task') {
                                    $stmt_tasks = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ? AND status = 'published'");
                                    $stmt_tasks->execute([$e['id']]);
                                    $t = $stmt_tasks->fetchColumn();
                                    $stmt_subs = $pdo->prepare("SELECT COUNT(*) FROM task_submissions ts JOIN internship_tasks it ON ts.task_id = it.id WHERE it.course_id = ? AND ts.user_id = ? AND ts.status = 'approved'");
                                    $stmt_subs->execute([$e['id'], $_SESSION['user_id']]);
                                    $a = $stmt_subs->fetchColumn();
                                    if ($t > 0 && (int)$a >= (int)$t) $completed_count++;
                                } else {
                                    if ($e['progress_percent'] == 100) $completed_count++;
                                }
                            }
                            echo $completed_count;
                            ?>
                        </h2>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-lg rounded-4 p-4 text-center h-100 animate-fade-in" style="animation-delay: 0.3s;">
                        <div class="bg-warning bg-opacity-10 text-warning rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-award fs-4"></i>
                        </div>
                        <h6 class="text-secondary small fw-bold text-uppercase ls-1">Certificates</h6>
                        <h2 class="fw-bold mb-0"><?= $certs_earned ?></h2>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold mb-0">My Internships</h4>
                <a href="../courses.php" class="btn btn-sm btn-outline-dark rounded-pill px-3">Explore More</a>
            </div>
            <?php if (empty($enrollments)): ?>
                <div class="card border-0 shadow-sm p-5 text-center rounded-4 mb-5 bg-white">
                    <div class="mb-3">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle mx-auto d-flex align-items-center justify-content-center mb-4" style="width: 100px; height: 100px;">
                            <i class="bi bi-rocket-takeoff fs-1"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold">Your Professional Journey Starts Here</h3>
                    <p class="text-secondary lead mx-auto mb-4" style="max-width: 600px;">Explore high-impact internship tracks designed to build industry-ready skills. Enroll in your first program to unlock your dashboard tasks.</p>
                    <div class="row g-4 justify-content-center">
                        <?php foreach($available_internships as $ai): ?>
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 text-start card-internship-creative">
                                <div class="position-relative">
                                    <img src="../<?= $ai['thumbnail'] ?: 'assets/img/default-course.jpg' ?>" class="card-img-top rounded-top-4" style="height: 160px; object-fit: cover;">
                                    <span class="position-absolute top-0 end-0 m-3 badge bg-dark rounded-pill px-3"><?= ucfirst($ai['teaching_mode']) ?></span>
                                </div>
                                <div class="card-body p-4">
                                    <h6 class="fw-bold mb-2 text-truncate-2"><?= htmlspecialchars($ai['title']) ?></h6>
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="smaller text-muted"><i class="bi bi-calendar-event me-1"></i><?= $ai['duration_weeks'] ?> Weeks</span>
                                        <span class="smaller text-success fw-bold ms-auto">Free Access</span>
                                    </div>
                                    <a href="../course.php?id=<?= $ai['id'] ?>" class="btn btn-primary w-100 rounded-pill shadow-sm">Join Track</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if(empty($available_internships)): ?>
                             <div class="col-12 text-center text-muted">Check back soon for new openings!</div>
                        <?php endif; ?>
                    </div>
                    <a href="../courses.php" class="btn btn-outline-primary d-inline-block mt-5 rounded-pill px-5 fw-bold">View All Internships</a>
                </div>
            <?php else: ?>
                <div class="row g-4 mb-5">
                    <?php foreach ($enrollments as $course): ?>
                    <div class="col-12">
                        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-2 card-internship-creative">
                            <div class="card-body p-4">
                                <div class="row align-items-center g-4">
                                    <div class="col-md-1">
                                        <div class="bg-primary bg-gradient rounded-4 d-flex align-items-center justify-content-center text-white shadow-sm mx-auto" style="width: 60px; height: 60px;">
                                            <i class="bi bi-laptop fs-3"></i>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <h5 class="fw-bold mb-1 text-truncate"><?= htmlspecialchars($course['title']) ?></h5>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-light text-dark border smaller px-2">Track: <?= ucfirst($course['teaching_mode']) ?></span>
                                            <span class="text-muted smaller"><i class="bi bi-clock me-1"></i>Joined on <?= date('M d') ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="small fw-bold">Overall Progress</span>
                                            <span class="small fw-bold text-primary"><?= (int)$course['progress_percent'] ?>%</span>
                                        </div>
                                        <div class="progress" style="height: 10px; border-radius: 20px;">
                                            <div class="progress-bar bg-primary bg-gradient" style="width: <?= (int)$course['progress_percent'] ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 text-md-end">
                                        <a href="internship.php?course_id=<?= $course['id'] ?>" class="btn btn-dark rounded-pill px-4 shadow-sm">
                                            Continue <i class="bi bi-arrow-right ms-2"></i>
                                        </a>
                                    </div>
                                </div>

                                <!-- Mini Task Tracker -->
                                <div class="mt-4 pt-4 border-top">
                                    <div class="row g-2">
                                        <?php
                                        $t_stmt = $pdo->prepare("
                                            SELECT t.id, t.week_number, s.status
                                            FROM internship_tasks t
                                            LEFT JOIN task_submissions s ON t.id = s.task_id AND s.user_id = ?
                                            WHERE t.course_id = ? AND t.status = 'published'
                                            ORDER BY t.week_number ASC
                                        ");
                                        $t_stmt->execute([$_SESSION['user_id'], $course['id']]);
                                        $mini_tasks = $t_stmt->fetchAll();
                                        foreach($mini_tasks as $mt):
                                            $icon = 'bi-circle';
                                            $color = 'text-muted';
                                            if($mt['status'] === 'approved') { $icon = 'bi-check-circle-fill'; $color = 'text-success'; }
                                            elseif($mt['status'] === 'pending') { $icon = 'bi-clock-history'; $color = 'text-warning'; }
                                            elseif($mt['status'] === 'rejected') { $icon = 'bi-x-circle-fill'; $color = 'text-danger'; }
                                        ?>
                                            <div class="col-auto">
                                                <div class="d-flex align-items-center gap-2 px-3 py-2 bg-light rounded-pill border border-white">
                                                    <i class="bi <?= $icon ?> <?= $color ?> smaller"></i>
                                                    <span class="smaller fw-bold">Week <?= $mt['week_number'] ?></span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        <?php if(empty($mini_tasks)): ?>
                                            <div class="col-12"><span class="smaller text-muted italic">Tasks are being curated by your mentor...</span></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Recommended Actions -->
            <div class="mt-5 pt-4">
                <h5 class="fw-bold mb-4">Recommended For You</h5>
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white d-flex flex-row align-items-center gap-4">
                            <div class="bg-info bg-opacity-10 text-info rounded-4 p-3 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                                <i class="bi bi-patch-check fs-2"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Verify Your Profile</h6>
                                <p class="smaller text-secondary mb-2">Complete your profile to unlock premium certificates.</p>
                                <a href="profile.php" class="text-info smaller fw-bold text-decoration-none">Complete Now <i class="bi bi-chevron-right"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white d-flex flex-row align-items-center gap-4">
                            <div class="bg-purple bg-opacity-10 text-purple rounded-4 p-3 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px; background-color: rgba(168, 85, 247, 0.1); color: #a855f7;">
                                <i class="bi bi-lightning fs-2"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Career Fast-Track</h6>
                                <p class="smaller text-secondary mb-2">Check out our 1-on-1 mentorship programs.</p>
                                <a href="#" class="text-purple smaller fw-bold text-decoration-none" style="color: #a855f7;">Learn More <i class="bi bi-chevron-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card-internship-creative {
    transition: var(--transition);
}
.card-internship-creative:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
}
.mt-n5 { margin-top: -3rem !important; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
