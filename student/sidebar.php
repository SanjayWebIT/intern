<?php
// student/sidebar.php
$student_id   = $_SESSION['user_id'];
$current_page = basename($_SERVER['PHP_SELF']);

// Approved certificates
$stmt = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE user_id = ? AND status = 'approved'");
$stmt->execute([$student_id]);
$cert_count = (int)$stmt->fetchColumn();

// Unread notifications
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$student_id]);
$notif_count = (int)$stmt->fetchColumn();

// Active internship count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ?");
$stmt->execute([$student_id]);
$active_tracks = (int)$stmt->fetchColumn();
?>
<div class="col-lg-2 d-none d-lg-block sidebar" id="mainSidebar">
    <!-- Profile Card -->
    <div class="text-center mb-4 pb-3 border-bottom">
        <div class="sidebar-avatar text-white mb-2 mx-auto" style="background:linear-gradient(135deg,#6366f1,#4f46e5);">
            <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
        </div>
        <h6 class="fw-bold mb-0 small"><?= htmlspecialchars($_SESSION['user_name']) ?></h6>
        <span class="badge mt-1" style="background:var(--primary-light);color:var(--primary-color);font-size:0.7rem;">Student</span>
        <div class="mt-2 d-flex justify-content-center gap-2">
            <div class="text-center">
                <div class="fw-bold small"><?= $active_tracks ?></div>
                <div style="font-size:0.65rem;" class="text-muted">Tracks</div>
            </div>
            <div class="vr opacity-25 mx-1"></div>
            <div class="text-center">
                <div class="fw-bold small text-success"><?= $cert_count ?></div>
                <div style="font-size:0.65rem;" class="text-muted">Certs</div>
            </div>
        </div>
    </div>

    <nav class="nav flex-column">
        <div class="nav-section-label">Workspace</div>
        <a class="nav-link-custom <?= ($current_page == 'index.php') ? 'active' : '' ?>" href="index.php">
            <i class="bi bi-grid-fill me-2"></i>Dashboard
        </a>
        <a class="nav-link-custom d-flex justify-content-between align-items-center <?= in_array($current_page, ['internship.php', 'tasks.php']) ? 'active' : '' ?>" href="tasks.php">
            <span><i class="bi bi-list-task me-2"></i>My Tasks</span>
        </a>
        <a class="nav-link-custom" href="../courses.php">
            <i class="bi bi-search me-2"></i>Browse Courses
        </a>

        <div class="nav-section-label mt-1">Credentials</div>
        <a class="nav-link-custom d-flex justify-content-between align-items-center <?= in_array($current_page, ['certificates.php','view_certificate.php']) ? 'active' : '' ?>" href="certificates.php">
            <span><i class="bi bi-patch-check-fill me-2"></i>Certificates</span>
            <?php if ($cert_count > 0): ?>
                <span class="badge rounded-pill bg-success"><?= $cert_count ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link-custom <?= ($current_page == 'offer_letter.php') ? 'active' : '' ?>" href="offer_letter.php">
            <i class="bi bi-file-earmark-text me-2"></i>Offer Letter
        </a>

        <div class="nav-section-label mt-1">Account</div>
        <a class="nav-link-custom d-flex justify-content-between align-items-center <?= ($current_page == 'notifications.php') ? 'active' : '' ?>" href="notifications.php">
            <span><i class="bi bi-bell-fill me-2"></i>Notifications</span>
            <?php if ($notif_count > 0): ?>
                <span class="badge rounded-pill bg-danger"><?= $notif_count ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link-custom <?= (strpos($_SERVER['REQUEST_URI'], 'profile.php') !== false) ? 'active' : '' ?>" href="../profile.php">
            <i class="bi bi-person-fill me-2"></i>Profile
        </a>
        <a class="nav-link-custom text-danger" href="../auth/logout.php">
            <i class="bi bi-box-arrow-right me-2"></i>Logout
        </a>
    </nav>
</div>
