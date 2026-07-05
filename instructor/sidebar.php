<?php
// instructor/sidebar.php
$instructor_id = $_SESSION['user_id'];
$current_page  = basename($_SERVER['PHP_SELF']);

// Pending task reviews for THIS instructor's courses
$pt = $pdo->prepare("
    SELECT COUNT(*) FROM task_submissions ts
    JOIN internship_tasks it ON ts.task_id = it.id
    JOIN courses c ON it.course_id = c.id
    WHERE c.instructor_id = ? AND ts.status = 'pending'
");
$pt->execute([$instructor_id]);
$pending_tasks = (int)$pt->fetchColumn();

// Pending capstone projects for THIS instructor's courses
$pp = $pdo->prepare("
    SELECT COUNT(*) FROM project_submissions ps
    JOIN projects p ON ps.project_id = p.id
    JOIN courses c ON p.course_id = c.id
    WHERE c.instructor_id = ? AND ps.status = 'submitted'
");
$pp->execute([$instructor_id]);
$pending_projects = (int)$pp->fetchColumn();

// My total active courses
$mc = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE instructor_id = ?");
$mc->execute([$instructor_id]);
$my_courses = (int)$mc->fetchColumn();
?>
<div class="col-lg-2 d-none d-lg-block sidebar" id="mainSidebar">
    <!-- Profile Card -->
    <div class="text-center mb-4 pb-3 border-bottom">
        <div class="sidebar-avatar bg-warning text-dark mb-2 mx-auto">
            <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
        </div>
        <h6 class="fw-bold mb-0 small"><?= htmlspecialchars($_SESSION['user_name']) ?></h6>
        <span class="badge mt-1" style="background:rgba(245,158,11,0.15);color:#d97706;font-size:0.7rem;">Instructor</span>
        <div class="mt-2 d-flex justify-content-center gap-2">
            <div class="text-center">
                <div class="fw-bold small"><?= $my_courses ?></div>
                <div style="font-size:0.65rem;" class="text-muted">Courses</div>
            </div>
            <div class="vr opacity-25 mx-1"></div>
            <div class="text-center">
                <div class="fw-bold small text-danger"><?= $pending_tasks + $pending_projects ?></div>
                <div style="font-size:0.65rem;" class="text-muted">Pending</div>
            </div>
        </div>
    </div>

    <nav class="nav flex-column">
        <div class="nav-section-label">Main</div>
        <a class="nav-link-custom <?= ($current_page == 'index.php') ? 'active' : '' ?>" href="index.php">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>
        <a class="nav-link-custom <?= ($current_page == 'courses.php') ? 'active' : '' ?>" href="courses.php">
            <i class="bi bi-journal-album me-2"></i> My Courses
        </a>
        <a class="nav-link-custom <?= ($current_page == 'add_course.php') ? 'active' : '' ?>" href="add_course.php">
            <i class="bi bi-plus-circle me-2"></i> Create Course
        </a>
        <a class="nav-link-custom <?= ($current_page == 'tasks.php') ? 'active' : '' ?>" href="tasks.php">
            <i class="bi bi-list-task me-2"></i> Manage Tasks
        </a>
        <a class="nav-link-custom <?= ($current_page == 'browse.php') ? 'active' : '' ?>" href="browse.php">
            <i class="bi bi-globe me-2"></i> Browse Platform
        </a>

        <div class="nav-section-label mt-1">Reviews</div>
        <a class="nav-link-custom d-flex justify-content-between align-items-center <?= ($current_page == 'task_reviews.php') ? 'active' : '' ?>" href="task_reviews.php">
            <span><i class="bi bi-list-check me-2"></i>Task Reviews</span>
            <?php if ($pending_tasks > 0): ?>
                <span class="badge rounded-pill" style="background:rgba(245,158,11,0.15);color:#d97706;"><?= $pending_tasks ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link-custom d-flex justify-content-between align-items-center <?= ($current_page == 'project_submissions.php') ? 'active' : '' ?>" href="project_submissions.php">
            <span><i class="bi bi-briefcase me-2"></i>Capstone Projects</span>
            <?php if ($pending_projects > 0): ?>
                <span class="badge rounded-pill bg-primary"><?= $pending_projects ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link-custom <?= ($current_page == 'certificate_approvals.php') ? 'active' : '' ?>" href="certificate_approvals.php">
            <i class="bi bi-patch-check me-2"></i>Certificates
        </a>

        <div class="nav-section-label mt-1">Account</div>
        <a class="nav-link-custom <?= (strpos($_SERVER['REQUEST_URI'], 'profile.php') !== false) ? 'active' : '' ?>" href="../profile.php">
            <i class="bi bi-person me-2"></i>Profile
        </a>
        <button class="nav-link-custom w-100 text-start bg-transparent border-0" onclick="clearSystemCache(this)">
            <i class="bi bi-eraser-fill me-2"></i>Clear Cache
        </button>
        <a class="nav-link-custom text-danger" href="../auth/logout.php">
            <i class="bi bi-box-arrow-right me-2"></i>Logout
        </a>
    </nav>
</div>
