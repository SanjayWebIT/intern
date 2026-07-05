<?php
/**
 * IMPROVED DB.PHP - Database connection with security & error handling
 */

// Load environment variables if not already loaded
if (!getenv('DB_HOST')) {
    $env_file = __DIR__ . '/../.env';
    if (file_exists($env_file)) {
        $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '#') === 0) continue;
            if (!strpos($line, '=')) continue;
            list($key, $value) = explode('=', $line, 2);
            putenv(trim($key) . '=' . trim($value));
        }
    }
}

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: 'root';
$db_name = getenv('DB_NAME') ?: 'lms_saas';

if (!extension_loaded('pdo_mysql')) {
    die('Database connection failed: pdo_mysql extension is not loaded. Enable the PDO MySQL driver in your PHP configuration.');
}

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );

    // ── Database Schema Validation & Auto-Migration ──────────────────

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    // Ensure critical tables exist with proper structure
    if (!in_array('courses', $tables)) {
        $pdo->exec("CREATE TABLE `courses` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `instructor_id` INT NOT NULL,
            `category_id` INT,
            `title` VARCHAR(255) NOT NULL,
            `description` LONGTEXT,
            `price` DECIMAL(10,2) DEFAULT 0.00,
            `thumbnail` VARCHAR(255),
            `status` ENUM('draft','published','archived') DEFAULT 'draft',
            `is_featured` TINYINT(1) DEFAULT 0,
            `teaching_mode` VARCHAR(50),
            `course_type` VARCHAR(50),
            `duration_weeks` INT,
            `difficulty` VARCHAR(50),
            `skills` TEXT,
            `show_offer_letter` TINYINT(1) DEFAULT 0,
            `show_tasks` TINYINT(1) DEFAULT 0,
            `show_evaluation` TINYINT(1) DEFAULT 0,
            `show_certificate` TINYINT(1) DEFAULT 0,
            `show_lessons` TINYINT(1) DEFAULT 0,
            `required_tasks` INT DEFAULT 0,
            `max_students` INT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (`instructor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            INDEX `idx_status` (`status`),
            INDEX `idx_featured` (`is_featured`),
            INDEX `idx_price` (`price`)
        )");
    }

    if (!in_array('payments', $tables)) {
        $pdo->exec("CREATE TABLE `payments` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `course_id` INT NOT NULL,
            `payment_id` VARCHAR(100) UNIQUE,
            `amount` DECIMAL(10,2),
            `original_amount` DECIMAL(10,2),
            `discount_amount` DECIMAL(10,2) DEFAULT 0,
            `coupon_id` INT,
            `status` ENUM('pending','successful','failed') DEFAULT 'pending',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
            INDEX `idx_status` (`status`),
            INDEX `idx_user` (`user_id`),
            INDEX `idx_payment_id` (`payment_id`)
        )");
    }

    if (!in_array('enrollments', $tables)) {
        $pdo->exec("CREATE TABLE `enrollments` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `course_id` INT NOT NULL,
            `progress_percent` INT DEFAULT 0,
            `completed_at` DATETIME,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `unique_enrollment` (`user_id`, `course_id`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
            INDEX `idx_user` (`user_id`),
            INDEX `idx_course` (`course_id`)
        )");
    }

    if (!in_array('coupons', $tables)) {
        $pdo->exec("CREATE TABLE `coupons` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `code` VARCHAR(50) UNIQUE NOT NULL,
            `type` ENUM('percentage','fixed') DEFAULT 'percentage',
            `discount_value` DECIMAL(10,2) NOT NULL,
            `max_discount` DECIMAL(10,2),
            `max_uses` INT,
            `used_count` INT DEFAULT 0,
            `is_active` TINYINT(1) DEFAULT 1,
            `valid_from` DATETIME,
            `valid_to` DATETIME,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_code` (`code`),
            INDEX `idx_active` (`is_active`)
        )");
    }

    // Add missing columns to existing tables
    if (in_array('courses', $tables)) {
        $cols = $pdo->query("SHOW COLUMNS FROM `courses`")->fetchAll(PDO::FETCH_COLUMN);
        
        $missing_cols = [
            'max_students' => "ALTER TABLE `courses` ADD COLUMN `max_students` INT DEFAULT NULL",
            'updated_at' => "ALTER TABLE `courses` ADD COLUMN `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        ];
        
        foreach ($missing_cols as $col => $sql) {
            if (!in_array($col, $cols)) {
                try { $pdo->exec($sql); } catch (Exception $e) {}
            }
        }
    }

    if (in_array('task_submissions', $tables)) {
        $cols = $pdo->query("SHOW COLUMNS FROM `task_submissions`")->fetchAll(PDO::FETCH_COLUMN);
        $to_add = [
            'checked_at' => "ALTER TABLE `task_submissions` ADD COLUMN `checked_at` TIMESTAMP NULL",
            'file_path' => "ALTER TABLE `task_submissions` ADD COLUMN `file_path` VARCHAR(255)",
            'student_comments' => "ALTER TABLE `task_submissions` ADD COLUMN `student_comments` TEXT NULL"
        ];
        
        foreach ($to_add as $col => $sql) {
            if (!in_array($col, $cols)) {
                try { $pdo->exec($sql); } catch (Exception $e) {}
            }
        }
    }

} catch (PDOException $e) {
    $error_msg = "Database connection failed";
    if (getenv('APP_DEBUG')) {
        $error_msg .= ": " . $e->getMessage();
    }
    die($error_msg);
}
?>
