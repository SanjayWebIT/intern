<?php
// api/fix_settings_table.php
require_once __DIR__ . '/../includes/config.php';
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS certificate_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        site_name VARCHAR(255) DEFAULT 'SkillGrow',
        certificate_text TEXT,
        ceo_name VARCHAR(255) DEFAULT 'Senior Admin',
        ceo_signature VARCHAR(255),
        director_name VARCHAR(255) DEFAULT 'Academic Director',
        director_signature VARCHAR(255),
        template_bg VARCHAR(255),
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $stmt = $pdo->query("SELECT COUNT(*) FROM certificate_settings");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO certificate_settings (certificate_text) VALUES ('This is to certify that they have successfully completed the professional internship program and demonstrated excellence in all assigned tasks and core competencies.')");
    }
    echo "Table 'certificate_settings' created and seeded successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
