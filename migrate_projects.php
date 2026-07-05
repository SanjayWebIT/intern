<?php
require_once __DIR__ . '/includes/config.php';

$sql = "
CREATE TABLE IF NOT EXISTS projects (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    course_id   INT NOT NULL,
    title       VARCHAR(255) NOT NULL,
    description TEXT         NOT NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS project_submissions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    project_id      INT NOT NULL,
    user_id         INT NOT NULL,
    zip_file        VARCHAR(255) NOT NULL,
    status          ENUM('submitted', 'reviewed', 'completed') DEFAULT 'submitted',
    submitted_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    UNIQUE KEY unique_submission (project_id, user_id)
);
";

try {
    $pdo->exec($sql);
    echo "Tables created successfully";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
// Keep it so I can run via URL
?>
