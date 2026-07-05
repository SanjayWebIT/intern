<?php
require_once __DIR__ . '/../includes/config.php';

if (!hasRole('admin')) {
    die("Admin only");
}

$sql = "CREATE TABLE IF NOT EXISTS `coupons` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `type` ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
    `discount_value` DECIMAL(10,2) NOT NULL,
    `max_uses` INT DEFAULT NULL,
    `used_count` INT DEFAULT 0,
    `valid_until` DATE DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

try {
    $pdo->exec($sql);
    echo "Coupons table created successfully!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
