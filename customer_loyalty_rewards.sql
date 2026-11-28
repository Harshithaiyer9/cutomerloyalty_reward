-- Customer Loyalty Rewards System
-- Import this file using phpMyAdmin.
-- Tested design target: MySQL 5.7+ / MariaDB bundled with XAMPP.
-- IMPORTANT: This file creates the database and tables. It does not create an admin account.
-- We will add the first admin securely during the application setup.

CREATE DATABASE IF NOT EXISTS customer_loyalty_rewards
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE customer_loyalty_rewards;

-- 1. Customers
CREATE TABLE IF NOT EXISTS customers (
    customer_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    points_balance INT NOT NULL DEFAULT 0,
    account_status ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Admin accounts
CREATE TABLE IF NOT EXISTS admins (
    admin_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    account_status ENUM('active', 'disabled') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Product reward codes
-- PHP will generate a random code and store its SHA-256 hash in code_hash.
-- The original code is shown to the admin only when the code batch is generated.
CREATE TABLE IF NOT EXISTS product_codes (
    code_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code_hash CHAR(64) NOT NULL UNIQUE,
    code_last4 CHAR(4) NOT NULL,
    product_name VARCHAR(120) NOT NULL DEFAULT 'General Product',
    batch_number VARCHAR(60) DEFAULT NULL,
    code_status ENUM('unused', 'redeemed', 'disabled') NOT NULL DEFAULT 'unused',
    generated_by INT UNSIGNED DEFAULT NULL,
    redeemed_by INT UNSIGNED DEFAULT NULL,
    generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    redeemed_at DATETIME DEFAULT NULL,
    CONSTRAINT fk_product_codes_admin
        FOREIGN KEY (generated_by) REFERENCES admins(admin_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_product_codes_customer
        FOREIGN KEY (redeemed_by) REFERENCES customers(customer_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_product_codes_status (code_status),
    INDEX idx_product_codes_redeemed_by (redeemed_by),
    INDEX idx_product_codes_batch (batch_number)
) ENGINE=InnoDB;

-- 4. Rewards catalogue
CREATE TABLE IF NOT EXISTS rewards (
    reward_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reward_name VARCHAR(120) NOT NULL,
    description TEXT,
    points_required INT UNSIGNED NOT NULL,
    reward_status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_rewards_admin
        FOREIGN KEY (created_by) REFERENCES admins(admin_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_rewards_status (reward_status)
) ENGINE=InnoDB;

-- 5. Customer reward redemptions
CREATE TABLE IF NOT EXISTS redemptions (
    redemption_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    reward_id INT UNSIGNED NOT NULL,
    points_used INT UNSIGNED NOT NULL,
    redemption_status ENUM('pending', 'processing', 'fulfilled', 'cancelled')
        NOT NULL DEFAULT 'pending',
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    admin_notes VARCHAR(500) DEFAULT NULL,
    CONSTRAINT fk_redemptions_customer
        FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_redemptions_reward
        FOREIGN KEY (reward_id) REFERENCES rewards(reward_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_redemptions_customer (customer_id),
    INDEX idx_redemptions_status (redemption_status)
) ENGINE=InnoDB;

-- 6. Points ledger: records every points earning and spending operation.
-- Positive points = earned; negative points = spent.
-- A product code can appear in at most one points transaction.
CREATE TABLE IF NOT EXISTS point_transactions (
    transaction_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    product_code_id BIGINT UNSIGNED DEFAULT NULL,
    redemption_id BIGINT UNSIGNED DEFAULT NULL,
    transaction_type ENUM('earned', 'redeemed', 'adjustment') NOT NULL,
    points INT NOT NULL,
    balance_after INT UNSIGNED NOT NULL,
    transaction_note VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_point_transactions_customer
        FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_point_transactions_code
        FOREIGN KEY (product_code_id) REFERENCES product_codes(code_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_point_transactions_redemption
        FOREIGN KEY (redemption_id) REFERENCES redemptions(redemption_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_points_per_product_code (product_code_id),
    UNIQUE KEY uq_points_per_redemption (redemption_id),
    INDEX idx_point_transactions_customer (customer_id),
    INDEX idx_point_transactions_created (created_at)
) ENGINE=InnoDB;

-- Sample rewards for development and testing.
-- These are examples; the admin can add, edit or deactivate rewards later.
INSERT INTO rewards (reward_name, description, points_required, reward_status)
SELECT 'Chocolate Gift Pack', 'A sample chocolate gift pack.', 100, 'active'
WHERE NOT EXISTS (
    SELECT 1 FROM rewards WHERE reward_name = 'Chocolate Gift Pack'
);

INSERT INTO rewards (reward_name, description, points_required, reward_status)
SELECT 'Reusable Water Bottle', 'A sample reusable water bottle.', 200, 'active'
WHERE NOT EXISTS (
    SELECT 1 FROM rewards WHERE reward_name = 'Reusable Water Bottle'
);

INSERT INTO rewards (reward_name, description, points_required, reward_status)
SELECT 'Gift Voucher', 'A sample gift voucher.', 500, 'active'
WHERE NOT EXISTS (
    SELECT 1 FROM rewards WHERE reward_name = 'Gift Voucher'
);

-- End of database setup.
