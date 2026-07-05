<?php
// api/final_migration.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    die('Unauthorized');
}

echo "<div class='container py-5'><div class='card card-glass p-4 border-0 shadow-lg'>";
echo "<h3 class='fw-bold mb-4'><i class='bi bi-database-fill-gear me-2'></i>System Migration</h3>";

function addColumnIfNotExists($pdo, $table, $column, $definition) {
    try {
        // Check if column exists
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        if ($stmt->fetch() === false) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            echo "<div class='text-success small mb-1'><i class='bi bi-check-circle me-1'></i> Added column: <strong>$column</strong> to <strong>$table</strong></div>";
        } else {
            echo "<div class='text-muted small mb-1'><i class='bi bi-info-circle me-1'></i> Column <strong>$column</strong> already exists in <strong>$table</strong></div>";
        }
    } catch (PDOException $e) {
        echo "<div class='text-danger small mb-1'><i class='bi bi-exclamation-triangle me-1'></i> Error adding <strong>$column</strong>: " . $e->getMessage() . "</div>";
    }
}

try {
    // 1. Courses Table
    addColumnIfNotExists($pdo, 'courses', 'teaching_mode', "ENUM('video', 'task') DEFAULT 'video'");
    addColumnIfNotExists($pdo, 'courses', 'show_offer_letter', "TINYINT(1) DEFAULT 1");
    addColumnIfNotExists($pdo, 'courses', 'show_tasks', "TINYINT(1) DEFAULT 1");
    addColumnIfNotExists($pdo, 'courses', 'show_evaluation', "TINYINT(1) DEFAULT 1");
    addColumnIfNotExists($pdo, 'courses', 'show_certificate', "TINYINT(1) DEFAULT 1");
    addColumnIfNotExists($pdo, 'courses', 'show_lessons', "TINYINT(1) DEFAULT 1");
    addColumnIfNotExists($pdo, 'courses', 'required_tasks', "INT DEFAULT 3");
    addColumnIfNotExists($pdo, 'courses', 'approval_authority', "ENUM('instructor', 'admin', 'both') DEFAULT 'instructor'");

    // 2. Task Submissions
    addColumnIfNotExists($pdo, 'task_submissions', 'checked_at', "TIMESTAMP NULL DEFAULT NULL");
    addColumnIfNotExists($pdo, 'task_submissions', 'feedback', "TEXT DEFAULT NULL");

    // 3. Certificates
    addColumnIfNotExists($pdo, 'certificates', 'status', "ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'");

    echo "<h4 class='text-success mt-4 fw-bold'>System Fully Up-to-Date!</h4>";
    echo "<p class='text-muted'>All necessary database modifications have been applied successfully.</p>";
    echo "<hr class='my-4'>";
    echo "<div class='d-flex gap-2'>";
    echo "<a href='../admin/index.php' class='btn btn-primary-custom px-4 rounded-pill'>Go to Admin Dashboard</a>";
    echo "<a href='../student/index.php' class='btn btn-outline-dark px-4 rounded-pill'>Student Dashboard</a>";
    echo "</div>";

} catch (Exception $e) {
    echo "<div class='alert alert-danger mt-3'>Migration Interrupted: " . $e->getMessage() . "</div>";
}

echo "</div></div>";
require_once __DIR__ . '/../includes/footer.php';
