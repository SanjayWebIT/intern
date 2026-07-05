<?php
// scratch/db_fix.php
// Since I can't run it via CLI easily, I'll just keep it here as a reference or try to run it via a tool if I can.
// Actually, I'll try to run it using a command that might work if I use the full path to MAMP's PHP.

/*
ALTER TABLE courses ADD COLUMN approval_authority ENUM('instructor', 'admin', 'both') DEFAULT 'instructor';
ALTER TABLE courses ADD COLUMN teaching_mode ENUM('video', 'task') DEFAULT 'video';
ALTER TABLE courses ADD COLUMN show_offer_letter TINYINT(1) DEFAULT 1;
ALTER TABLE courses ADD COLUMN show_tasks TINYINT(1) DEFAULT 1;
ALTER TABLE courses ADD COLUMN show_evaluation TINYINT(1) DEFAULT 1;
ALTER TABLE courses ADD COLUMN show_certificate TINYINT(1) DEFAULT 1;
ALTER TABLE courses ADD COLUMN show_lessons TINYINT(1) DEFAULT 1;
*/
