-- Resetting Categories with clean Data and fixing schema issues
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE categories;
SET FOREIGN_KEY_CHECKS = 1;

-- Alter table to make slug optional if it exists, or just provide it
-- Providing slug to be safe
INSERT INTO categories (name, slug, icon) VALUES
('Web Development', 'web-development', '&#127760;'),
('Graphic Design', 'graphic-design', '&#127912;'),
('Digital Marketing', 'digital-marketing', '&#128200;'),
('Data Science', 'data-science', '&#128202;'),
('Mobile Apps', 'mobile-apps', '&#128241;'),
('Business Management', 'business-management', '&#128188;'),
('Soft Skills', 'soft-skills', '&#129309;');
