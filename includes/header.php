<?php
// includes/header.php
require_once __DIR__ . '/config-improved.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= SITE_NAME ?> — Learn in-demand skills, complete internships, and earn verifiable certificates.">
    <title><?= SITE_NAME ?> | Learn Anything, Anytime</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<!-- Page Progress Bar -->
<div id="page-progress"></div>

<!-- Toast Container -->
<div id="toast-container"></div>

<!-- Mobile Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-glass sticky-top py-2">
    <div class="container-fluid px-4">
        <!-- Mobile sidebar toggle -->
        <button class="mobile-menu-btn me-3 d-lg-none border-0" id="mobileMenuBtn" onclick="toggleSidebar()" style="display:none!important;" aria-label="Open menu">
            <i class="bi bi-list fs-5"></i>
        </button>

        <a class="navbar-brand d-flex align-items-center" href="<?= SITE_URL ?>/index.php">
            <div class="rounded-3 d-flex align-items-center justify-content-center me-2 text-white shadow-sm"
                 style="width:34px;height:34px;background:linear-gradient(135deg,#6366f1,#4f46e5);">
                <i class="bi bi-graph-up-arrow" style="font-size:1rem;"></i>
            </div>
            <span class="fw-bold text-dark" style="font-size:1.35rem;letter-spacing:-0.03em;">Skill<span class="text-primary">Grow</span></span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center gap-1">
                <li class="nav-item">
                    <a class="nav-link fw-medium" href="<?= SITE_URL ?>/courses.php"><i class="bi bi-compass me-1 d-none d-lg-inline"></i>Explore</a>
                </li>
                <?php if (isLoggedIn()): ?>
                    <?php if (hasRole('admin')): ?>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold text-danger" href="<?= SITE_URL ?>/admin/index.php">
                                <i class="bi bi-shield-lock me-1"></i>Admin
                            </a>
                        </li>
                    <?php elseif (hasRole('instructor')): ?>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold text-primary" href="<?= SITE_URL ?>/instructor/index.php">
                                <i class="bi bi-person-workspace me-1"></i>Dashboard
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- Notification Bell -->
                    <?php
                    try {
                        $notif_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                        $notif_stmt->execute([$_SESSION['user_id']]);
                        $unread_notifs = (int)$notif_stmt->fetchColumn();
                    } catch (Exception $e) { $unread_notifs = 0; }
                    ?>
                    <li class="nav-item position-relative ms-1">
                        <a href="<?= SITE_URL ?>/student/notifications.php" class="nav-link position-relative p-2" aria-label="Notifications">
                            <i class="bi bi-bell fs-5"></i>
                            <?php if ($unread_notifs > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;"><?= $unread_notifs ?></span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <li class="nav-item dropdown ms-2">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 p-1" href="#" role="button" data-bs-toggle="dropdown">
                            <div class="rounded-circle text-white d-flex justify-content-center align-items-center shadow-sm fw-bold"
                                 style="width:34px;height:34px;font-size:0.9rem;background:linear-gradient(135deg,#6366f1,#4f46e5);">
                                <?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)) ?>
                            </div>
                            <span class="d-none d-lg-inline text-dark small fw-semibold"><?= explode(' ', $_SESSION['user_name'])[0] ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 py-2" style="min-width:210px;">
                            <li class="px-3 py-2 mb-1">
                                <div class="fw-bold small"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></div>
                            </li>
                            <li><hr class="dropdown-divider mx-3 my-1"></li>
                            <li><a class="dropdown-item py-2 rounded-3 mx-1" style="width:calc(100% - 8px);" href="<?= SITE_URL ?>/student/index.php"><i class="bi bi-grid-fill me-2 text-primary"></i>My Learning</a></li>
                            <li><a class="dropdown-item py-2 rounded-3 mx-1" style="width:calc(100% - 8px);" href="<?= SITE_URL ?>/profile.php"><i class="bi bi-person-fill me-2 text-secondary"></i>Profile</a></li>
                            <li><hr class="dropdown-divider mx-3 my-1"></li>
                            <li><a class="dropdown-item py-2 text-danger rounded-3 mx-1" style="width:calc(100% - 8px);" href="<?= SITE_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item ms-2">
                        <a class="nav-link fw-medium" href="<?= SITE_URL ?>/auth/login.php">Log in</a>
                    </li>
                    <li class="nav-item ms-1">
                        <a class="btn btn-primary-custom btn-sm px-4" href="<?= SITE_URL ?>/auth/register.php">Sign up free</a>
                    </li>
                <?php endif; ?>

                <li class="nav-item ms-2">
                    <button class="theme-toggle-btn" id="themeToggle" aria-label="Toggle Dark Mode">
                        <i class="bi bi-moon-fill" id="themeIcon"></i>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="min-vh-100">
