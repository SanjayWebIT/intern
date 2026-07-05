DELETE FROM users WHERE email = 'demo_student@example.com';
INSERT INTO users (name, email, password, role, is_active) 
VALUES ('Rahul Sharma (Demo)', 'demo_student@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1);
