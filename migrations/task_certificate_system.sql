-- ============================================================
-- Task-Based Certificate System Migration
-- Run this in phpMyAdmin or via MySQL CLI
-- ============================================================

-- 1. internship_tasks table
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. task_submissions table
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Add approval_authority column to courses
ALTER TABLE `courses`
    ADD COLUMN IF NOT EXISTS `approval_authority` ENUM('admin','instructor','both') DEFAULT 'admin' AFTER `show_certificate`;

-- 4. Add teaching_mode & display toggles if missing (safe to run twice)
ALTER TABLE `courses`
    ADD COLUMN IF NOT EXISTS `teaching_mode`    ENUM('video','task') DEFAULT 'video' AFTER `price`,
    ADD COLUMN IF NOT EXISTS `show_offer_letter` TINYINT(1) DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `show_tasks`        TINYINT(1) DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `show_evaluation`   TINYINT(1) DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `show_certificate`  TINYINT(1) DEFAULT 1,
    ADD COLUMN IF NOT EXISTS `show_lessons`      TINYINT(1) DEFAULT 1;

-- 5. certificates table (add status column if missing)
CREATE TABLE IF NOT EXISTS `certificates` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`     INT NOT NULL,
    `course_id`   INT NOT NULL,
    `unique_code` VARCHAR(255) NOT NULL UNIQUE,
    `status`      ENUM('pending','approved','rejected') DEFAULT 'pending',
    `issued_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_user_course` (`user_id`, `course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- If certificates table already exists, add status column safely:
ALTER TABLE `certificates`
    ADD COLUMN IF NOT EXISTS `status` ENUM('pending','approved','rejected') DEFAULT 'pending';

-- 6. certificate_settings table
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default row
INSERT IGNORE INTO `certificate_settings` (`id`) VALUES (1);

-- 7. projects table (capstone)
CREATE TABLE IF NOT EXISTS `projects` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `course_id`   INT NOT NULL,
    `title`       VARCHAR(255) NOT NULL,
    `description` TEXT,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_course` (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. project_submissions table
CREATE TABLE IF NOT EXISTS `project_submissions` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `project_id`   INT NOT NULL,
    `user_id`      INT NOT NULL,
    `zip_file`     VARCHAR(500),
    `status`       ENUM('submitted','reviewed','completed') DEFAULT 'submitted',
    `feedback`     TEXT,
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_proj_user` (`project_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
