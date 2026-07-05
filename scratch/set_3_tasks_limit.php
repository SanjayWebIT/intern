<?php
require_once __DIR__ . '/../includes/config.php';
// Set default required_tasks to 3 for all courses
$pdo->exec("ALTER TABLE courses MODIFY COLUMN required_tasks INT DEFAULT 3");
$pdo->exec("UPDATE courses SET required_tasks = 3 WHERE teaching_mode = 'task'");
echo "Database updated: Default required tasks set to 3.";
unlink(__FILE__);
