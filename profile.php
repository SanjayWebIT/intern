<?php
// profile.php — Unified profile for Student, Instructor, Admin
require_once __DIR__ . '/includes/header.php';

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error   = '';

// ── Fetch full user record ────────────────────────────────────────────
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    redirect('auth/logout.php');
}

// ── Active tab ────────────────────────────────────────────────────────
$tab = $_GET['tab'] ?? 'profile';

// ── POST handlers ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Update Profile ────────────────────────────────────────────────
    if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $bio   = trim($_POST['bio']   ?? '');

        if (empty($name) || empty($email)) {
            $error = 'Name and Email are required.';
            $tab   = 'profile';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
            $tab   = 'profile';
        } else {
            // Check if email taken by another user
            $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $chk->execute([$email, $user_id]);
            if ($chk->fetch()) {
                $error = 'This email is already used by another account.';
                $tab   = 'profile';
            } else {
                $upd = $pdo->prepare("UPDATE users SET name = ?, email = ?, bio = ? WHERE id = ?");
                if ($upd->execute([$name, $email, $bio, $user_id])) {
                    // Refresh session name
                    $_SESSION['user_name']  = $name;
                    $_SESSION['user_email'] = $email;
                    $success = 'Profile updated successfully!';
                    $tab     = 'profile';
                    // Re-fetch user
                    $stmt->execute([$user_id]);
                    $user = $stmt->fetch();
                } else {
                    $error = 'Failed to update profile. Please try again.';
                    $tab   = 'profile';
                }
            }
        }
    }

    // ── Change Password ───────────────────────────────────────────────
    if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
        $current  = $_POST['current_password']  ?? '';
        $new_pass = $_POST['new_password']       ?? '';
        $confirm  = $_POST['confirm_password']   ?? '';
        $tab      = 'security';

        if (empty($current) || empty($new_pass) || empty($confirm)) {
            $error = 'All password fields are required.';
        } elseif (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new_pass) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new_pass !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $upd    = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($upd->execute([$hashed, $user_id])) {
                $success = 'Password changed successfully!';
            } else {
                $error = 'Failed to update password. Please try again.';
            }
        }
    }
}

// ── Stats depending on role ───────────────────────────────────────────
$stats = [];

if ($user['role'] === 'student') {
    $s = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ?");
    $s->execute([$user_id]); $stats['enrolled'] = $s->fetchColumn();

    $s = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND progress_percent = 100");
    $s->execute([$user_id]); $stats['completed'] = $s->fetchColumn();

    $s = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE user_id = ?");
    $s->execute([$user_id]); $stats['certificates'] = $s->fetchColumn();

    // Recent enrollments
    $s = $pdo->prepare("
        SELECT c.id, c.title, c.thumbnail, cat.icon AS cat_icon,
               e.progress_percent, e.enrolled_at
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        LEFT JOIN categories cat ON c.category_id = cat.id
        WHERE e.user_id = ?
        ORDER BY e.enrolled_at DESC
        LIMIT 6
    ");
    $s->execute([$user_id]);
    $recent_courses = $s->fetchAll();

} elseif ($user['role'] === 'instructor') {
    $s = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE instructor_id = ?");
    $s->execute([$user_id]); $stats['courses'] = $s->fetchColumn();

    $s = $pdo->prepare("SELECT COUNT(DISTINCT e.user_id) FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.instructor_id = ?");
    $s->execute([$user_id]); $stats['students'] = $s->fetchColumn();

    $s = $pdo->prepare("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN courses c ON p.course_id=c.id WHERE c.instructor_id=? AND p.status='successful'");
    $s->execute([$user_id]); $stats['revenue'] = $s->fetchColumn();

} elseif ($user['role'] === 'admin') {
    $stats['users']   = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['courses'] = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    $stats['revenue'] = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='successful'")->fetchColumn();
}

// ── Role badge config ─────────────────────────────────────────────────
$role_cfg = [
    'student'    => ['color' => 'primary',  'icon' => 'bi-mortarboard-fill', 'label' => 'Student'],
    'instructor' => ['color' => 'warning',  'icon' => 'bi-camera-video-fill','label' => 'Instructor'],
    'admin'      => ['color' => 'danger',   'icon' => 'bi-shield-fill',      'label' => 'Admin'],
];
$rc = $role_cfg[$user['role']] ?? $role_cfg['student'];

// Avatar initials (2 chars)
$name_parts = explode(' ', trim($user['name']));
$initials   = strtoupper(substr($name_parts[0], 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));

$member_since = date('F Y', strtotime($user['created_at']));
?>

<!-- ══════ PROFILE HERO ══════ -->
<div class="profile-hero position-relative overflow-hidden">
    <div class="profile-hero-bg"></div>
    <div class="container position-relative z-1 py-5">
        <div class="row align-items-center g-4">

            <!-- Avatar + Identity -->
            <div class="col-lg-7 d-flex align-items-center gap-4 flex-wrap">
                <div class="profile-avatar-wrap position-relative">
                    <div class="profile-avatar" id="profileAvatar">
                        <?= $initials ?>
                    </div>
                    <span class="profile-avatar-badge bg-<?= $rc['color'] ?>">
                        <i class="bi <?= $rc['icon'] ?>"></i>
                    </span>
                </div>
                <div class="text-white">
                    <h1 class="fw-bold mb-1 h2"><?= htmlspecialchars($user['name']) ?></h1>
                    <p class="mb-2 opacity-75"><?= htmlspecialchars($user['email']) ?></p>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <span class="badge bg-white bg-opacity-20 text-white px-3 py-2 rounded-pill fw-semibold">
                            <i class="bi <?= $rc['icon'] ?> me-1"></i><?= $rc['label'] ?>
                        </span>
                        <span class="badge bg-white bg-opacity-10 text-white px-3 py-2 rounded-pill">
                            <i class="bi bi-calendar3 me-1"></i>Joined <?= $member_since ?>
                        </span>
                    </div>
                    <?php if (!empty($user['bio'])): ?>
                    <p class="mt-2 mb-0 opacity-80 fs-sm"><?= htmlspecialchars($user['bio']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="col-lg-5">
                <div class="row g-3">
                    <?php if ($user['role'] === 'student'): ?>
                        <div class="col-4">
                            <div class="stat-glass text-center">
                                <div class="stat-num"><?= $stats['enrolled'] ?></div>
                                <div class="stat-lbl">Enrolled</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-glass text-center">
                                <div class="stat-num"><?= $stats['completed'] ?></div>
                                <div class="stat-lbl">Completed</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-glass text-center">
                                <div class="stat-num"><?= $stats['certificates'] ?></div>
                                <div class="stat-lbl">Certificates</div>
                            </div>
                        </div>
                    <?php elseif ($user['role'] === 'instructor'): ?>
                        <div class="col-4">
                            <div class="stat-glass text-center">
                                <div class="stat-num"><?= $stats['courses'] ?></div>
                                <div class="stat-lbl">Courses</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-glass text-center">
                                <div class="stat-num"><?= $stats['students'] ?></div>
                                <div class="stat-lbl">Students</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-glass text-center">
                                <div class="stat-num">&#8377;<?= number_format($stats['revenue'], 0) ?></div>
                                <div class="stat-lbl">Revenue</div>
                            </div>
                        </div>
                    <?php elseif ($user['role'] === 'admin'): ?>
                        <div class="col-4">
                            <div class="stat-glass text-center">
                                <div class="stat-num"><?= $stats['users'] ?></div>
                                <div class="stat-lbl">Users</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-glass text-center">
                                <div class="stat-num"><?= $stats['courses'] ?></div>
                                <div class="stat-lbl">Courses</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-glass text-center">
                                <div class="stat-num">&#8377;<?= number_format($stats['revenue'], 0) ?></div>
                                <div class="stat-lbl">Revenue</div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ══════ TABS NAV ══════ -->
<div class="profile-tab-bar border-bottom bg-body sticky-top" style="top:56px;z-index:90;">
    <div class="container">
        <ul class="nav profile-tabs" id="profileTabs">
            <li class="nav-item">
                <a class="profile-tab-link <?= $tab === 'profile'  ? 'active' : '' ?>"
                   href="profile.php?tab=profile">
                    <i class="bi bi-person-fill me-2"></i>Edit Profile
                </a>
            </li>
            <li class="nav-item">
                <a class="profile-tab-link <?= $tab === 'security' ? 'active' : '' ?>"
                   href="profile.php?tab=security">
                    <i class="bi bi-shield-lock-fill me-2"></i>Security
                </a>
            </li>
            <?php if ($user['role'] === 'student'): ?>
            <li class="nav-item">
                <a class="profile-tab-link <?= $tab === 'courses'  ? 'active' : '' ?>"
                   href="profile.php?tab=courses">
                    <i class="bi bi-journal-bookmark-fill me-2"></i>My Courses
                </a>
            </li>
            <li class="nav-item">
                <a class="profile-tab-link <?= $tab === 'certs'    ? 'active' : '' ?>"
                   href="profile.php?tab=certs">
                    <i class="bi bi-patch-check-fill me-2"></i>Certificates
                </a>
            </li>
            <?php elseif ($user['role'] === 'instructor'): ?>
            <li class="nav-item">
                <a class="profile-tab-link" href="instructor/index.php">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
            </li>
            <?php elseif ($user['role'] === 'admin'): ?>
            <li class="nav-item">
                <a class="profile-tab-link" href="admin/index.php">
                    <i class="bi bi-gear-fill me-2"></i>Admin Panel
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>
</div>

<!-- ══════ MAIN CONTENT ══════ -->
<div class="container py-5">

    <!-- Flash Messages -->
    <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <div><?= htmlspecialchars($success) ?></div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div><?= htmlspecialchars($error) ?></div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-5">

        <!-- ── LEFT SIDEBAR ───────────────────────────────────────────── -->
        <div class="col-lg-4 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="p-4 text-center" style="background: linear-gradient(135deg,#4f46e510,#7c3aed15);">
                    <div class="profile-avatar-lg mx-auto mb-3" id="profileAvatarLg"><?= $initials ?></div>
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($user['name']) ?></h5>
                    <span class="badge bg-<?= $rc['color'] ?> px-3 py-2 rounded-pill">
                        <i class="bi <?= $rc['icon'] ?> me-1"></i><?= $rc['label'] ?>
                    </span>
                    <?php if (!empty($user['bio'])): ?>
                    <p class="text-muted small mt-3 mb-0"><?= htmlspecialchars($user['bio']) ?></p>
                    <?php endif; ?>
                </div>
                <div class="list-group list-group-flush border-top">
                    <div class="list-group-item px-4 py-3 d-flex align-items-center gap-3">
                        <i class="bi bi-envelope-fill text-primary"></i>
                        <div class="overflow-hidden">
                            <div class="text-muted small">Email</div>
                            <div class="fw-medium text-truncate"><?= htmlspecialchars($user['email']) ?></div>
                        </div>
                    </div>
                    <div class="list-group-item px-4 py-3 d-flex align-items-center gap-3">
                        <i class="bi bi-calendar3 text-primary"></i>
                        <div>
                            <div class="text-muted small">Member Since</div>
                            <div class="fw-medium"><?= $member_since ?></div>
                        </div>
                    </div>
                    <div class="list-group-item px-4 py-3 d-flex align-items-center gap-3">
                        <i class="bi bi-person-badge-fill text-primary"></i>
                        <div>
                            <div class="text-muted small">Account Role</div>
                            <div class="fw-medium text-capitalize"><?= $user['role'] ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick links -->
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <h6 class="fw-bold px-2 mb-3 text-muted text-uppercase" style="font-size:.72rem;letter-spacing:.06em;">Quick Links</h6>
                <nav class="nav flex-column gap-1">
                    <a href="courses.php" class="nav-link-ql"><i class="bi bi-search me-2"></i>Browse Courses</a>
                    <?php if ($user['role'] === 'student'): ?>
                    <a href="student/index.php" class="nav-link-ql"><i class="bi bi-grid-fill me-2"></i>My Dashboard</a>
                    <a href="student/certificates.php" class="nav-link-ql"><i class="bi bi-patch-check-fill me-2"></i>My Certificates</a>
                    <?php elseif ($user['role'] === 'instructor'): ?>
                    <a href="instructor/index.php" class="nav-link-ql"><i class="bi bi-speedometer2 me-2"></i>Instructor Dashboard</a>
                    <a href="instructor/add_course.php" class="nav-link-ql"><i class="bi bi-plus-circle me-2"></i>Create Course</a>
                    <?php elseif ($user['role'] === 'admin'): ?>
                    <a href="admin/index.php" class="nav-link-ql"><i class="bi bi-gear-fill me-2"></i>Admin Panel</a>
                    <?php endif; ?>
                    <a href="auth/logout.php" class="nav-link-ql text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
                </nav>
            </div>
        </div>

        <!-- ── RIGHT CONTENT ─────────────────────────────────────────── -->
        <div class="col-lg-8 col-xl-9">

            <!-- ── TAB: EDIT PROFILE ────────────────────────────────── -->
            <?php if ($tab === 'profile'): ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h4 class="fw-bold mb-1"><i class="bi bi-person-fill text-primary me-2"></i>Edit Profile</h4>
                <p class="text-muted mb-4">Update your public information visible to other users.</p>

                <form method="POST" action="profile.php?tab=profile" id="profileForm">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="inp_name">Full Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="inp_name" name="name"
                                       value="<?= htmlspecialchars($user['name']) ?>"
                                       required placeholder="Your full name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="inp_email">Email Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="inp_email" name="email"
                                       value="<?= htmlspecialchars($user['email']) ?>"
                                       required placeholder="you@example.com">
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="inp_bio">Bio / About Me</label>
                            <textarea class="form-control" id="inp_bio" name="bio" rows="4"
                                      maxlength="500"
                                      placeholder="Tell us a bit about yourself…"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                            <div class="form-text">Max 500 characters. Visible on your public profile.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Account Role</label>
                            <div class="form-control bg-body-tertiary text-muted d-flex align-items-center gap-2" style="cursor:not-allowed;">
                                <i class="bi <?= $rc['icon'] ?>"></i>
                                <?= $rc['label'] ?> <small class="ms-auto">(cannot be changed here)</small>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-3 mt-4 pt-2 border-top">
                        <button type="submit" class="btn btn-primary-custom px-4">
                            <i class="bi bi-check-circle me-2"></i>Save Changes
                        </button>
                        <a href="profile.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    </div>
                </form>
            </div>

            <!-- ── TAB: SECURITY ─────────────────────────────────────── -->
            <?php elseif ($tab === 'security'): ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h4 class="fw-bold mb-1"><i class="bi bi-shield-lock-fill text-primary me-2"></i>Security Settings</h4>
                <p class="text-muted mb-4">Change your password to keep your account safe.</p>

                <form method="POST" action="profile.php?tab=security" id="securityForm">
                    <input type="hidden" name="action" value="change_password">

                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="cur_pass">Current Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="cur_pass"
                                       name="current_password" required placeholder="Enter current password">
                                <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="cur_pass">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="new_pass">New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key"></i></span>
                                <input type="password" class="form-control" id="new_pass"
                                       name="new_password" required placeholder="Min 8 characters"
                                       oninput="checkStrength(this.value)">
                                <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="new_pass">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <!-- Strength bar -->
                            <div class="mt-2">
                                <div class="progress" style="height:5px;">
                                    <div class="progress-bar" id="strengthBar" style="width:0%;transition:all .3s;"></div>
                                </div>
                                <small id="strengthLabel" class="text-muted"></small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="conf_pass">Confirm New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                                <input type="password" class="form-control" id="conf_pass"
                                       name="confirm_password" required placeholder="Repeat new password">
                                <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="conf_pass">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Password tips -->
                    <div class="alert alert-light border mt-4 mb-0 d-flex gap-3 align-items-start">
                        <i class="bi bi-info-circle-fill text-primary mt-1"></i>
                        <div class="small text-muted">
                            Use at least <strong>8 characters</strong>.
                            Mix uppercase, lowercase, numbers and symbols for a stronger password.
                        </div>
                    </div>

                    <div class="d-flex gap-3 mt-4 pt-2 border-top">
                        <button type="submit" class="btn btn-primary-custom px-4">
                            <i class="bi bi-shield-check me-2"></i>Update Password
                        </button>
                        <a href="profile.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    </div>
                </form>
            </div>

            <!-- ── TAB: MY COURSES (student) ─────────────────────────── -->
            <?php elseif ($tab === 'courses' && $user['role'] === 'student'): ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h4 class="fw-bold mb-1"><i class="bi bi-journal-bookmark-fill text-primary me-2"></i>My Enrolled Courses</h4>
                <p class="text-muted mb-4">Track your learning progress across all enrolled courses.</p>

                <?php if (empty($recent_courses)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-journal-x text-muted" style="font-size:4rem;opacity:.3;"></i>
                        <h5 class="text-muted mt-3">No courses enrolled yet</h5>
                        <a href="courses.php" class="btn btn-primary-custom mt-3">Browse Courses</a>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($recent_courses as $c): ?>
                        <div class="col-md-6">
                            <a href="student/player.php?course_id=<?= $c['id'] ?>" class="text-decoration-none">
                            <div class="card border rounded-3 p-3 h-100 course-prog-card">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="course-prog-icon"><?= $c['cat_icon'] ?? '📚' ?></div>
                                    <div class="overflow-hidden">
                                        <h6 class="fw-bold mb-0 text-truncate"><?= htmlspecialchars($c['title']) ?></h6>
                                        <small class="text-muted">Enrolled <?= date('M j, Y', strtotime($c['enrolled_at'])) ?></small>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between text-muted small mb-1">
                                    <span>Progress</span>
                                    <span class="fw-bold <?= $c['progress_percent'] == 100 ? 'text-success' : 'text-primary' ?>">
                                        <?= $c['progress_percent'] ?>%
                                    </span>
                                </div>
                                <div class="progress mb-2" style="height:7px;">
                                    <div class="progress-bar <?= $c['progress_percent'] == 100 ? 'bg-success' : 'bg-primary' ?> rounded-pill"
                                         style="width:<?= $c['progress_percent'] ?>%;"></div>
                                </div>
                                <?php if ($c['progress_percent'] == 100): ?>
                                <span class="badge bg-success-subtle text-success-emphasis"><i class="bi bi-trophy-fill me-1"></i>Completed</span>
                                <?php else: ?>
                                <span class="badge bg-primary-subtle text-primary-emphasis"><i class="bi bi-play-circle me-1"></i>In Progress</span>
                                <?php endif; ?>
                            </div>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-4">
                        <a href="student/index.php" class="btn btn-outline-primary rounded-pill px-4">
                            View Full Dashboard <i class="bi bi-arrow-right ms-2"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ── TAB: CERTIFICATES (student) ───────────────────────── -->
            <?php elseif ($tab === 'certs' && $user['role'] === 'student'): ?>
            <?php
                $cert_stmt = $pdo->prepare("
                    SELECT cert.*, c.title AS course_title, cat.icon AS cat_icon
                    FROM certificates cert
                    JOIN courses c ON cert.course_id = c.id
                    LEFT JOIN categories cat ON c.category_id = cat.id
                    WHERE cert.user_id = ?
                    ORDER BY cert.issued_at DESC
                ");
                $cert_stmt->execute([$user_id]);
                $certs = $cert_stmt->fetchAll();
            ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h4 class="fw-bold mb-1"><i class="bi bi-patch-check-fill text-primary me-2"></i>My Certificates</h4>
                <p class="text-muted mb-4">Certificates you've earned by completing courses.</p>

                <?php if (empty($certs)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-award text-muted" style="font-size:4rem;opacity:.3;"></i>
                        <h5 class="text-muted mt-3">No certificates yet</h5>
                        <p class="text-muted small">Complete a course to earn your first certificate.</p>
                        <a href="courses.php" class="btn btn-primary-custom mt-2">Start Learning</a>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($certs as $cert): ?>
                        <div class="col-md-6">
                            <div class="cert-card p-4 rounded-3 border position-relative overflow-hidden">
                                <div class="cert-shimmer"></div>
                                <div class="d-flex gap-3 align-items-start">
                                    <div class="cert-icon"><?= $cert['cat_icon'] ?? '🎓' ?></div>
                                    <div class="flex-grow-1">
                                        <h6 class="fw-bold mb-1"><?= htmlspecialchars($cert['course_title']) ?></h6>
                                        <small class="text-muted d-block mb-2">
                                            <i class="bi bi-calendar2-check me-1"></i>
                                            Issued <?= date('M j, Y', strtotime($cert['issued_at'])) ?>
                                        </small>
                                        <code class="text-primary small"><?= htmlspecialchars($cert['unique_code']) ?></code>
                                    </div>
                                </div>
                                <div class="mt-3 d-flex gap-2">
                                    <a href="student/view_certificate.php?course_id=<?= $cert['course_id'] ?>"
                                       class="btn btn-sm btn-primary-custom rounded-pill px-3">
                                        <i class="bi bi-eye me-1"></i>View
                                    </a>
                                    <a href="verify.php?code=<?= urlencode($cert['unique_code']) ?>"
                                       class="btn btn-sm btn-outline-secondary rounded-pill px-3" target="_blank">
                                        <i class="bi bi-patch-check me-1"></i>Verify
                                    </a>
                                </div>
                                <div class="position-absolute top-0 end-0 p-3 text-warning opacity-25">
                                    <i class="bi bi-award-fill" style="font-size:4rem;"></i>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div><!-- /col right -->
    </div><!-- /row -->
</div><!-- /container -->

<!-- ══════ STYLES ══════ -->
<style>
/* ── Hero ── */
.profile-hero {
    background: linear-gradient(135deg, #1e1b4b 0%, #4f46e5 50%, #7c3aed 100%);
    padding: 3rem 0 2.5rem;
}
.profile-hero-bg {
    position: absolute; inset: 0;
    background: radial-gradient(ellipse 80% 60% at 20% 50%, rgba(255,255,255,.07), transparent);
    pointer-events: none;
}

/* ── Avatar hero ── */
.profile-avatar-wrap { flex-shrink: 0; }
.profile-avatar {
    width: 100px; height: 100px; border-radius: 50%;
    background: linear-gradient(135deg, #a78bfa, #6366f1);
    color: #fff; font-size: 2.2rem; font-weight: 800;
    display: flex; align-items: center; justify-content: center;
    border: 4px solid rgba(255,255,255,.35);
    box-shadow: 0 8px 32px rgba(99,102,241,.5);
    letter-spacing: .05em;
}
.profile-avatar-badge {
    position: absolute; bottom: 4px; right: 4px;
    width: 28px; height: 28px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: .8rem;
    border: 2px solid #fff;
}

/* ── Avatar sidebar (lg) ── */
.profile-avatar-lg {
    width: 90px; height: 90px; border-radius: 50%;
    background: linear-gradient(135deg, #a78bfa, #6366f1);
    color: #fff; font-size: 2rem; font-weight: 800;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 4px 20px rgba(99,102,241,.35);
}

/* ── Stat glass ── */
.stat-glass {
    background: rgba(255,255,255,.12);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,.18);
    border-radius: 16px; padding: 1rem .5rem;
}
.stat-num { font-size: 1.4rem; font-weight: 800; color: #fff; line-height: 1.2; }
.stat-lbl { font-size: .72rem; color: rgba(255,255,255,.7); font-weight: 500; margin-top: .25rem; }

/* ── Tab bar ── */
.profile-tabs { gap: 0; flex-wrap: wrap; }
.profile-tab-link {
    display: flex; align-items: center;
    padding: 1rem 1.25rem; font-size: .875rem; font-weight: 600;
    color: var(--bs-secondary-color); text-decoration: none;
    border-bottom: 3px solid transparent;
    white-space: nowrap;
    transition: all .2s;
}
.profile-tab-link:hover { color: #4f46e5; }
.profile-tab-link.active {
    color: #4f46e5;
    border-bottom-color: #4f46e5;
}

/* ── Quick links sidebar ── */
.nav-link-ql {
    display: flex; align-items: center;
    padding: .6rem .75rem; border-radius: 10px;
    font-size: .875rem; font-weight: 500;
    color: var(--bs-body-color); text-decoration: none;
    transition: all .2s;
}
.nav-link-ql:hover { background: rgba(79,70,229,.08); color: #4f46e5; }
.nav-link-ql.text-danger:hover { background: rgba(220,38,38,.08); color: #dc2626; }

/* ── Course progress card ── */
.course-prog-card {
    transition: transform .2s, box-shadow .2s;
}
.course-prog-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(79,70,229,.12);
    border-color: #6366f1 !important;
}
.course-prog-icon {
    width: 44px; height: 44px; border-radius: 12px; flex-shrink: 0;
    background: linear-gradient(135deg,#4f46e510,#7c3aed18);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem;
}

/* ── Certificate card ── */
.cert-card {
    background: linear-gradient(135deg,#fefce8,#fef9c3 40%,#fff);
    transition: transform .2s, box-shadow .2s;
}
.cert-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(234,179,8,.2); }
.cert-shimmer {
    position: absolute; top: 0; left: -60%;
    width: 40%; height: 100%;
    background: linear-gradient(105deg, transparent 40%, rgba(255,255,255,.5) 50%, transparent 60%);
    animation: shimmer 3s infinite;
}
@keyframes shimmer { 0%{left:-60%} 100%{left:120%} }
.cert-icon {
    width: 48px; height: 48px; border-radius: 14px; flex-shrink: 0;
    background: rgba(234,179,8,.15);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.6rem;
}
</style>

<!-- ══════ SCRIPTS ══════ -->
<script>
// Password visibility toggle
document.querySelectorAll('.toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        const icon  = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'bi bi-eye';
        }
    });
});

// Password strength meter
function checkStrength(val) {
    const bar   = document.getElementById('strengthBar');
    const label = document.getElementById('strengthLabel');
    if (!bar) return;
    let score = 0;
    if (val.length >= 8)           score++;
    if (/[A-Z]/.test(val))         score++;
    if (/[0-9]/.test(val))         score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        { pct: 0,   cls: '',          text: '' },
        { pct: 25,  cls: 'bg-danger', text: 'Weak' },
        { pct: 50,  cls: 'bg-warning',text: 'Fair' },
        { pct: 75,  cls: 'bg-info',   text: 'Good' },
        { pct: 100, cls: 'bg-success',text: 'Strong' },
    ];
    const l = levels[score];
    bar.style.width    = l.pct + '%';
    bar.className      = 'progress-bar ' + l.cls;
    label.textContent  = l.text;
    label.className    = 'text-muted small ' + (score >= 3 ? 'text-success' : '');
}

// Bio char counter
const bioEl = document.getElementById('inp_bio');
if (bioEl) {
    const counter = document.createElement('div');
    counter.className = 'form-text text-end';
    counter.textContent = bioEl.value.length + ' / 500';
    bioEl.parentNode.appendChild(counter);
    bioEl.addEventListener('input', () => {
        counter.textContent = bioEl.value.length + ' / 500';
        counter.style.color = bioEl.value.length > 480 ? '#ef4444' : '';
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
