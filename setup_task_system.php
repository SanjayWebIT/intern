<?php
// setup_task_system.php — One-click database migration runner
// DELETE THIS FILE after running it!
require_once __DIR__ . '/includes/config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    die('<p style="font-family:sans-serif;color:red;padding:20px;">⛔ Admin access required. <a href="auth/login.php">Login</a></p>');
}

$log = [];
$errors = [];

function run_sql($pdo, string $sql, string $label): array {
    try {
        $pdo->exec($sql);
        return ['ok' => true, 'label' => $label];
    } catch (PDOException $e) {
        return ['ok' => false, 'label' => $label, 'err' => $e->getMessage()];
    }
}

$migrations = [
    ['label' => 'Create internship_tasks table', 'sql' => "
        CREATE TABLE IF NOT EXISTS `internship_tasks` (
            `id`             INT AUTO_INCREMENT PRIMARY KEY,
            `course_id`      INT NOT NULL,
            `week_number`    INT NOT NULL DEFAULT 1,
            `title`          VARCHAR(255) NOT NULL,
            `description`    TEXT,
            `deadline`       DATETIME DEFAULT NULL,
            `reference_file` VARCHAR(500) DEFAULT NULL,
            `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_course` (`course_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "],
    ['label' => 'Create task_submissions table', 'sql' => "
        CREATE TABLE IF NOT EXISTS `task_submissions` (
            `id`           INT AUTO_INCREMENT PRIMARY KEY,
            `task_id`      INT NOT NULL,
            `user_id`      INT NOT NULL,
            `file_path`    VARCHAR(500) DEFAULT NULL,
            `notes`        TEXT DEFAULT NULL,
            `status`       ENUM('pending','approved','rejected') DEFAULT 'pending',
            `feedback`     TEXT DEFAULT NULL,
            `reviewed_by`  ENUM('admin','instructor') DEFAULT NULL,
            `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_task_user` (`task_id`, `user_id`),
            KEY `idx_user` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "],
    ['label' => 'Create certificates table', 'sql' => "
        CREATE TABLE IF NOT EXISTS `certificates` (
            `id`          INT AUTO_INCREMENT PRIMARY KEY,
            `user_id`     INT NOT NULL,
            `course_id`   INT NOT NULL,
            `unique_code` VARCHAR(255) NOT NULL UNIQUE,
            `status`      ENUM('pending','approved','rejected') DEFAULT 'pending',
            `issued_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_user_course` (`user_id`, `course_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "],
    ['label' => 'Add status column to certificates', 'sql' => "
        ALTER TABLE `certificates`
        ADD COLUMN IF NOT EXISTS `status` ENUM('pending','approved','rejected') DEFAULT 'pending'
    "],
    ['label' => 'Add approval_authority to courses', 'sql' => "
        ALTER TABLE `courses`
        ADD COLUMN IF NOT EXISTS `approval_authority` ENUM('admin','instructor','both') DEFAULT 'admin'
    "],
    ['label' => 'Add teaching_mode to courses', 'sql' => "
        ALTER TABLE `courses`
        ADD COLUMN IF NOT EXISTS `teaching_mode` ENUM('video','task') DEFAULT 'video'
    "],
    ['label' => 'Add show_offer_letter to courses', 'sql' => "
        ALTER TABLE `courses`
        ADD COLUMN IF NOT EXISTS `show_offer_letter` TINYINT(1) DEFAULT 1
    "],
    ['label' => 'Add show_tasks to courses', 'sql' => "
        ALTER TABLE `courses`
        ADD COLUMN IF NOT EXISTS `show_tasks` TINYINT(1) DEFAULT 1
    "],
    ['label' => 'Add show_evaluation to courses', 'sql' => "
        ALTER TABLE `courses`
        ADD COLUMN IF NOT EXISTS `show_evaluation` TINYINT(1) DEFAULT 1
    "],
    ['label' => 'Add show_certificate to courses', 'sql' => "
        ALTER TABLE `courses`
        ADD COLUMN IF NOT EXISTS `show_certificate` TINYINT(1) DEFAULT 1
    "],
    ['label' => 'Add show_lessons to courses', 'sql' => "
        ALTER TABLE `courses`
        ADD COLUMN IF NOT EXISTS `show_lessons` TINYINT(1) DEFAULT 1
    "],
    ['label' => 'Create certificate_settings table', 'sql' => "
        CREATE TABLE IF NOT EXISTS `certificate_settings` (
            `id`               INT PRIMARY KEY DEFAULT 1,
            `site_name`        VARCHAR(255) DEFAULT 'SkillGrow',
            `ceo_name`         VARCHAR(255) DEFAULT 'Nitin Sir',
            `ceo_signature`    VARCHAR(255) DEFAULT NULL,
            `director_name`    VARCHAR(255) DEFAULT 'Sanjay Choudhary',
            `director_signature` VARCHAR(255) DEFAULT NULL,
            `template_bg`      VARCHAR(255) DEFAULT NULL,
            `certificate_text` TEXT DEFAULT 'Has successfully fulfilled all requirements and demonstrated exceptional mastery during the',
            `updated_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "],
    ['label' => 'Insert default certificate_settings row', 'sql' => "
        INSERT IGNORE INTO `certificate_settings` (`id`) VALUES (1)
    "],
    ['label' => 'Create projects table', 'sql' => "
        CREATE TABLE IF NOT EXISTS `projects` (
            `id`          INT AUTO_INCREMENT PRIMARY KEY,
            `course_id`   INT NOT NULL,
            `title`       VARCHAR(255) NOT NULL,
            `description` TEXT,
            `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_course` (`course_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "],
    ['label' => 'Create project_submissions table', 'sql' => "
        CREATE TABLE IF NOT EXISTS `project_submissions` (
            `id`           INT AUTO_INCREMENT PRIMARY KEY,
            `project_id`   INT NOT NULL,
            `user_id`      INT NOT NULL,
            `zip_file`     VARCHAR(500),
            `status`       ENUM('submitted','reviewed','completed') DEFAULT 'submitted',
            `feedback`     TEXT,
            `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_proj_user` (`project_id`, `user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "],
    ['label' => 'Create uploads/submissions directory', 'sql' => null, 'php' => function() {
        $dir = __DIR__ . '/uploads/submissions/';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        return is_dir($dir);
    }],
    ['label' => 'Create uploads/tasks directory', 'sql' => null, 'php' => function() {
        $dir = __DIR__ . '/uploads/tasks/';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        return is_dir($dir);
    }],
    ['label' => 'Create uploads/signatures directory', 'sql' => null, 'php' => function() {
        $dir = __DIR__ . '/uploads/signatures/';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        return is_dir($dir);
    }],
];

$results = [];
foreach ($migrations as $m) {
    if (isset($m['php'])) {
        $ok = ($m['php'])();
        $results[] = ['ok' => $ok, 'label' => $m['label'], 'err' => $ok ? null : 'Directory creation failed'];
    } else {
        $results[] = run_sql($pdo, $m['sql'], $m['label']);
    }
}

$all_ok = !in_array(false, array_column($results, 'ok'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>System Setup — SkillGrow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #f8fafc; font-family: 'Inter', sans-serif; }
        .setup-card { max-width: 800px; margin: 40px auto; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="setup-card">
        <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="p-5 text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <h2 class="fw-bold mb-1">
                    <i class="bi bi-gear-fill me-2"></i>Task Certificate System Setup
                </h2>
                <p class="mb-0 opacity-75">Running database migrations for SkillGrow LMS</p>
            </div>
            <div class="p-4">
                <?php if ($all_ok): ?>
                    <div class="alert alert-success border-0 rounded-3 mb-4">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <strong>All migrations completed successfully!</strong>
                        Your task-based certificate system is ready.
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning border-0 rounded-3 mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Some migrations had issues. Review below — most "already exists" errors are safe to ignore.
                    </div>
                <?php endif; ?>

                <div class="list-group list-group-flush rounded-3 border overflow-hidden">
                    <?php foreach ($results as $r): ?>
                    <div class="list-group-item d-flex align-items-center gap-3 px-4 py-3">
                        <?php if ($r['ok']): ?>
                            <i class="bi bi-check-circle-fill text-success fs-5"></i>
                        <?php else: ?>
                            <i class="bi bi-exclamation-circle-fill text-warning fs-5"></i>
                        <?php endif; ?>
                        <div class="flex-grow-1">
                            <div class="fw-medium small"><?= htmlspecialchars($r['label']) ?></div>
                            <?php if (!$r['ok'] && !empty($r['err'])): ?>
                                <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($r['err']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="badge <?= $r['ok'] ? 'bg-success' : 'bg-warning text-dark' ?> rounded-pill">
                            <?= $r['ok'] ? 'OK' : 'Warn' ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4 d-flex gap-3 flex-wrap">
                    <a href="admin/index.php" class="btn btn-primary rounded-pill px-4">
                        <i class="bi bi-speedometer2 me-2"></i>Go to Admin Dashboard
                    </a>
                    <a href="admin/task_reviews.php" class="btn btn-outline-primary rounded-pill px-4">
                        <i class="bi bi-list-check me-2"></i>Task Reviews
                    </a>
                    <a href="admin/certificate_approvals.php" class="btn btn-outline-success rounded-pill px-4">
                        <i class="bi bi-patch-check me-2"></i>Certificate Approvals
                    </a>
                </div>

                <div class="alert alert-danger border-0 rounded-3 mt-4 small">
                    <i class="bi bi-trash-fill me-2"></i>
                    <strong>Security:</strong> Please delete <code>setup_task_system.php</code> after running this setup.
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
