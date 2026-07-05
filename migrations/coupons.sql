-- =====================================================================
--  COUPON SYSTEM — SQL MIGRATION (Compatible Version)
-- =====================================================================

USE lms_saas;

-- ─────────────────────────────────────────────
--  COUPONS TABLE
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS coupons (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(50)       NOT NULL UNIQUE,
    description     VARCHAR(255)      DEFAULT NULL,
    type            ENUM('percentage','flat') NOT NULL DEFAULT 'percentage',
    discount_value  DECIMAL(10,2)     NOT NULL,
    min_order_amount DECIMAL(10,2)    DEFAULT 0.00,
    max_discount    DECIMAL(10,2)     DEFAULT NULL,
    max_uses        INT               DEFAULT NULL,
    used_count      INT               DEFAULT 0,
    course_id       INT               DEFAULT NULL,
    valid_from      DATE              DEFAULT NULL,
    valid_until     DATE              DEFAULT NULL,
    is_active       TINYINT(1)        DEFAULT 1,
    created_by      INT               DEFAULT NULL,
    created_at      TIMESTAMP         DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id)   REFERENCES courses(id)  ON DELETE SET NULL,
    FOREIGN KEY (created_by)  REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
--  COUPON USES TABLE
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS coupon_uses (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id   INT           NOT NULL,
    user_id     INT           NOT NULL,
    course_id   INT           NOT NULL,
    discount_amount DECIMAL(10,2) NOT NULL,
    used_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (coupon_id)  REFERENCES coupons(id)  ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (course_id)  REFERENCES courses(id)  ON DELETE CASCADE,
    UNIQUE KEY unique_coupon_use (coupon_id, user_id, course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
--  ALTER PAYMENTS: compatible syntax
-- ─────────────────────────────────────────────
-- We'll try to add columns one by one. If they exist, MySQL will error, which is okay for this manual one-time script execution.
-- But for a clean script, we use a slightly different approach or just the raw ADD.

ALTER TABLE payments ADD COLUMN coupon_id INT DEFAULT NULL AFTER status;
ALTER TABLE payments ADD COLUMN original_amount DECIMAL(10,2) DEFAULT NULL AFTER coupon_id;
ALTER TABLE payments ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0.00 AFTER original_amount;
ALTER TABLE payments ADD CONSTRAINT fk_payment_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL;

-- ─────────────────────────────────────────────
--  SAMPLE COUPONS
-- ─────────────────────────────────────────────
INSERT IGNORE INTO coupons
    (code, description, type, discount_value, min_order_amount, max_discount, max_uses, valid_until, is_active)
VALUES
    ('WELCOME20',  '20% off for new students',          'percentage', 20.00, 0.00,   500.00, 100,  DATE_ADD(CURDATE(), INTERVAL 30 DAY),  1),
    ('FLAT200',    'Flat &#8377;200 off on orders above &#8377;499','flat',       200.00, 499.00, NULL,   50,   DATE_ADD(CURDATE(), INTERVAL 60 DAY),  1);
