-- Resetting Categories with clean Data
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE categories;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO categories (name, icon) VALUES
('Web Development', '&#127760;'),
('Graphic Design', '&#127912;'),
('Digital Marketing', '&#128200;'),
('Data Science', '&#128202;'),
('Mobile Apps', '&#128241;'),
('Business Management', '&#128188;'),
('Soft Skills', '&#129309;');
