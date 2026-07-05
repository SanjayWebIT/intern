<?php
// admin/sidebar.php
try {
    $pending_tasks    = (int)$pdo->query("SELECT COUNT(*) FROM task_submissions WHERE status = 'pending'")->fetchColumn();
    $pending_projects = (int)$pdo->query("SELECT COUNT(*) FROM project_submissions WHERE status = 'submitted'")->fetchColumn();
    $pending_certs    = (int)$pdo->query("SELECT COUNT(*) FROM certificates WHERE status = 'pending'")->fetchColumn();
} catch (Exception $e) {
    $pending_tasks = $pending_projects = $pending_certs = 0;
}
$current_page = basename($_SERVER['PHP_SELF']);
$total_pending = $pending_tasks + $pending_projects + $pending_certs;
?>
<div class="col-lg-2 d-none d-lg-block sidebar" id="mainSidebar">
    <!-- Admin Profile Card -->
    <div class="text-center mb-4 pb-3 border-bottom">
        <div class="sidebar-avatar text-white mb-2 mx-auto" style="background:linear-gradient(135deg,#ef4444,#dc2626);">
            <i class="bi bi-shield-lock" style="font-size:1.4rem;"></i>
        </div>
        <h6 class="fw-bold mb-0 small"><?= htmlspecialchars($_SESSION['user_name']) ?></h6>
        <span class="badge mt-1" style="background:rgba(239,68,68,0.12);color:#dc2626;font-size:0.7rem;">Administrator</span>
        <?php if ($total_pending > 0): ?>
        <div class="mt-2">
            <span class="badge bg-danger rounded-pill" style="font-size:0.72rem;">
                <i class="bi bi-exclamation-circle me-1"></i><?= $total_pending ?> need action
            </span>
        </div>
        <?php endif; ?>
    </div>

    <nav class="nav flex-column">
        <div class="nav-section-label">Overview</div>
        <a class="nav-link-custom <?= ($current_page == 'index.php') ? 'active' : '' ?>" href="index.php">
            <i class="bi bi-pie-chart-fill me-2"></i>Dashboard
        </a>
        <a class="nav-link-custom <?= ($current_page == 'users.php') ? 'active' : '' ?>" href="users.php">
            <i class="bi bi-people-fill me-2"></i>Users
        </a>
        <a class="nav-link-custom <?= ($current_page == 'courses.php') ? 'active' : '' ?>" href="courses.php">
            <i class="bi bi-collection-play-fill me-2"></i>All Courses
        </a>
        <a class="nav-link-custom <?= ($current_page == 'categories.php') ? 'active' : '' ?>" href="categories.php">
            <i class="bi bi-tags-fill me-2"></i>Categories
        </a>
        <a class="nav-link-custom <?= ($current_page == 'coupons.php') ? 'active' : '' ?>" href="coupons.php">
            <i class="bi bi-ticket-perforated-fill me-2"></i>Coupons
        </a>

        <div class="nav-section-label mt-1">Reviews</div>
        <a class="nav-link-custom d-flex justify-content-between align-items-center <?= ($current_page == 'task_reviews.php') ? 'active' : '' ?>" href="task_reviews.php">
            <span><i class="bi bi-list-check me-2"></i>Task Reviews</span>
            <?php if ($pending_tasks > 0): ?>
                <span class="badge rounded-pill bg-warning text-dark"><?= $pending_tasks ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link-custom d-flex justify-content-between align-items-center <?= ($current_page == 'project_reviews.php') ? 'active' : '' ?>" href="project_reviews.php">
            <span><i class="bi bi-file-earmark-zip-fill me-2"></i>Projects</span>
            <?php if ($pending_projects > 0): ?>
                <span class="badge rounded-pill bg-danger"><?= $pending_projects ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link-custom d-flex justify-content-between align-items-center <?= ($current_page == 'certificate_approvals.php') ? 'active' : '' ?>" href="certificate_approvals.php">
            <span><i class="bi bi-patch-check-fill me-2"></i>Cert Approvals</span>
            <?php if ($pending_certs > 0): ?>
                <span class="badge rounded-pill bg-success"><?= $pending_certs ?></span>
            <?php endif; ?>
        </a>

        <div class="nav-section-label mt-1">Tools</div>
        <a class="nav-link-custom <?= ($current_page == 'bulk_tasks.php') ? 'active' : '' ?>" href="bulk_tasks.php">
            <i class="bi bi-magic me-2 text-primary"></i>Bulk Task Gen
        </a>
        <a class="nav-link-custom <?= ($current_page == 'certificate_settings.php') ? 'active' : '' ?>" href="certificate_settings.php">
            <i class="bi bi-palette-fill me-2"></i>Cert Designer
        </a>
        <a class="nav-link-custom <?= ($current_page == 'settings.php') ? 'active' : '' ?>" href="settings.php">
            <i class="bi bi-gear-wide-connected me-2"></i>Settings
        </a>
        <button class="nav-link-custom w-100 text-start bg-transparent border-0" onclick="clearSystemCache(this)">
            <i class="bi bi-eraser-fill me-2"></i>Clear Cache
        </button>
        <a class="nav-link-custom text-danger" href="../auth/logout.php">
            <i class="bi bi-box-arrow-right me-2"></i>Logout
        </a>
    </nav>
</div>
