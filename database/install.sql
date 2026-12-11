-- =====================================================================
--  General Store & Udhar Management System - Installation Script
--  Target: MySQL 5.7+ / MariaDB 10.3+ (InnoDB, utf8mb4)
--
--  Usage (command line):
--      mysql -u root -p < database/install.sql
--  Or in phpMyAdmin: Import -> choose this file.
--
--  The script creates the database `store_db`. If you want a different
--  name, change the two lines below AND application/config/database.php.
--
--  Default login:  admin / admin123   (you will be asked to change it)
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `store_db`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `store_db`;

-- ---------------------------------------------------------------------
-- Sessions (CodeIgniter database session driver)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `ci_sessions`;
CREATE TABLE `ci_sessions` (
    `id`         VARCHAR(128)     NOT NULL,
    `ip_address` VARCHAR(45)      NOT NULL,
    `timestamp`  INT(10) UNSIGNED NOT NULL DEFAULT 0,
    `data`       BLOB             NOT NULL,
    PRIMARY KEY (`id`),
    KEY `ci_sessions_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Users
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`                 VARCHAR(100) NOT NULL,
    `username`             VARCHAR(50)  NOT NULL,
    `password_hash`        VARCHAR(255) NOT NULL,
    `role`                 ENUM('admin','shopkeeper') NOT NULL DEFAULT 'shopkeeper',
    `can_override_price`   TINYINT(1)   NOT NULL DEFAULT 0,
    `must_change_password` TINYINT(1)   NOT NULL DEFAULT 0,
    `status`               ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `failed_logins`        SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `locked_until`         DATETIME     NULL,
    `last_login_at`        DATETIME     NULL,
    `created_at`           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Customers
--   current_balance is a CACHE of SUM(debit) - SUM(credit) from
--   customer_ledger. It is only ever changed by Ledger_service inside
--   the same DB transaction that writes the ledger row.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `customer_code`   VARCHAR(20)   NULL,
    `name`            VARCHAR(100)  NOT NULL,
    `mobile`          VARCHAR(15)   NOT NULL COMMENT 'Normalised: 923XXXXXXXXX',
    `address`         VARCHAR(255)  NULL,
    `status`          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `current_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `registered_at`   DATE          NOT NULL,
    `created_by`      INT UNSIGNED  NULL,
    `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_customers_code`   (`customer_code`),
    UNIQUE KEY `uq_customers_mobile` (`mobile`),
    KEY `idx_customers_name`    (`name`),
    KEY `idx_customers_status`  (`status`),
    KEY `idx_customers_balance` (`current_balance`),
    CONSTRAINT `fk_customers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Product categories & products
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `product_categories`;
CREATE TABLE `product_categories` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `status`     ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
    `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `category_id`    INT UNSIGNED  NULL,
    `name`           VARCHAR(150)  NOT NULL,
    `unit`           VARCHAR(20)   NOT NULL DEFAULT 'piece',
    `purchase_price` DECIMAL(12,2) NULL,
    `selling_price`  DECIMAL(12,2) NULL COMMENT 'Suggested price; the sale screen can change it',
    `track_stock`    TINYINT(1)    NOT NULL DEFAULT 0,
    `stock_qty`      DECIMAL(12,3) NULL,
    `status`         ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_by`     INT UNSIGNED  NULL,
    `created_at`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_name` (`name`),
    KEY `idx_products_status` (`status`),
    KEY `idx_products_category` (`category_id`),
    CONSTRAINT `fk_products_category`   FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`),
    CONSTRAINT `fk_products_created_by` FOREIGN KEY (`created_by`)  REFERENCES `users` (`id`),
    CONSTRAINT `chk_products_prices` CHECK ((`selling_price` IS NULL OR `selling_price` >= 0) AND (`purchase_price` IS NULL OR `purchase_price` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Sales
--   request_token makes a sale submission idempotent (double-click safe).
--   balance_before / balance_after are snapshots for receipts & WhatsApp;
--   the ledger remains the source of truth.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `sales`;
CREATE TABLE `sales` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `reference_no`    VARCHAR(20)   NULL,
    `request_token`   CHAR(32)      NOT NULL,
    `customer_id`     INT UNSIGNED  NULL,
    `sale_date`       DATETIME      NOT NULL,
    `items_subtotal`  DECIMAL(12,2) NOT NULL,
    `discount`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `total_amount`    DECIMAL(12,2) NOT NULL,
    `amount_received` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `amount_due`      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `payment_status`  ENUM('paid','partial','credit') NOT NULL,
    `balance_before`  DECIMAL(12,2) NULL,
    `balance_after`   DECIMAL(12,2) NULL,
    `notes`           VARCHAR(255)  NULL,
    `status`          ENUM('completed','void') NOT NULL DEFAULT 'completed',
    `void_reason`     VARCHAR(255)  NULL,
    `voided_by`       INT UNSIGNED  NULL,
    `voided_at`       DATETIME      NULL,
    `created_by`      INT UNSIGNED  NOT NULL,
    `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sales_reference` (`reference_no`),
    UNIQUE KEY `uq_sales_token`     (`request_token`),
    KEY `idx_sales_date_status`     (`sale_date`, `status`),
    KEY `idx_sales_customer_date`   (`customer_id`, `sale_date`),
    CONSTRAINT `fk_sales_customer`   FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
    CONSTRAINT `fk_sales_created_by` FOREIGN KEY (`created_by`)  REFERENCES `users` (`id`),
    CONSTRAINT `fk_sales_voided_by`  FOREIGN KEY (`voided_by`)   REFERENCES `users` (`id`),
    CONSTRAINT `chk_sales_amounts` CHECK (
        `items_subtotal` >= 0 AND `discount` >= 0 AND `discount` <= `items_subtotal`
        AND `total_amount` = `items_subtotal` - `discount`
        AND `amount_received` >= 0 AND `amount_received` <= `total_amount`
        AND `amount_due` = `total_amount` - `amount_received`
    ),
    CONSTRAINT `chk_sales_credit_needs_customer` CHECK (`amount_due` = 0 OR `customer_id` IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `sale_items`;
CREATE TABLE `sale_items` (
    `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `sale_id`          INT UNSIGNED  NOT NULL,
    `product_id`       INT UNSIGNED  NULL COMMENT 'NULL = custom item typed on the bill',
    `product_name`     VARCHAR(150)  NOT NULL COMMENT 'Snapshot at time of sale',
    `unit`             VARCHAR(20)   NOT NULL COMMENT 'Snapshot at time of sale',
    `qty`              DECIMAL(10,3) NOT NULL,
    `list_price`       DECIMAL(12,2) NOT NULL COMMENT 'Product price at time of sale',
    `cost_price`       DECIMAL(12,2) NULL     COMMENT 'Product purchase price at time of sale (NULL = unknown), for profit reports',
    `unit_price`       DECIMAL(12,2) NOT NULL COMMENT 'Price actually charged',
    `line_total`       DECIMAL(12,2) NOT NULL,
    `price_overridden` TINYINT(1)    NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_sale_items_sale`    (`sale_id`),
    KEY `idx_sale_items_product` (`product_id`),
    CONSTRAINT `fk_sale_items_sale`    FOREIGN KEY (`sale_id`)    REFERENCES `sales` (`id`),
    CONSTRAINT `fk_sale_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
    CONSTRAINT `chk_sale_items` CHECK (`qty` > 0 AND `unit_price` >= 0 AND `line_total` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Customer payments (udhar recoveries)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `customer_payments`;
CREATE TABLE `customer_payments` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `reference_no`    VARCHAR(20)   NULL,
    `request_token`   CHAR(32)      NOT NULL,
    `customer_id`     INT UNSIGNED  NOT NULL,
    `payment_date`    DATETIME      NOT NULL,
    `amount`          DECIMAL(12,2) NOT NULL,
    `method`          ENUM('cash','bank','other') NOT NULL DEFAULT 'cash',
    `reference_text`  VARCHAR(100)  NULL COMMENT 'Bank txn id / cheque no.',
    `notes`           VARCHAR(255)  NULL,
    `balance_before`  DECIMAL(12,2) NOT NULL,
    `balance_after`   DECIMAL(12,2) NOT NULL,
    `status`          ENUM('active','reversed') NOT NULL DEFAULT 'active',
    `reversal_reason` VARCHAR(255)  NULL,
    `reversed_by`     INT UNSIGNED  NULL,
    `reversed_at`     DATETIME      NULL,
    `recorded_by`     INT UNSIGNED  NOT NULL,
    `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payments_reference` (`reference_no`),
    UNIQUE KEY `uq_payments_token`     (`request_token`),
    KEY `idx_payments_date_status`     (`payment_date`, `status`),
    KEY `idx_payments_customer_date`   (`customer_id`, `payment_date`),
    CONSTRAINT `fk_payments_customer`    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
    CONSTRAINT `fk_payments_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
    CONSTRAINT `fk_payments_reversed_by` FOREIGN KEY (`reversed_by`) REFERENCES `users` (`id`),
    CONSTRAINT `chk_payments_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Manual balance adjustments (admin only; reason mandatory)
--   Used for opening-balance corrections, returns, write-offs, etc.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `customer_adjustments`;
CREATE TABLE `customer_adjustments` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `reference_no`    VARCHAR(20)   NULL,
    `request_token`   CHAR(32)      NOT NULL,
    `customer_id`     INT UNSIGNED  NOT NULL,
    `adjustment_date` DATETIME      NOT NULL,
    `direction`       ENUM('debit','credit') NOT NULL COMMENT 'debit = increases balance',
    `amount`          DECIMAL(12,2) NOT NULL,
    `reason`          VARCHAR(255)  NOT NULL,
    `status`          ENUM('active','reversed') NOT NULL DEFAULT 'active',
    `reversal_reason` VARCHAR(255)  NULL,
    `reversed_by`     INT UNSIGNED  NULL,
    `reversed_at`     DATETIME      NULL,
    `created_by`      INT UNSIGNED  NOT NULL,
    `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_adjustments_reference` (`reference_no`),
    UNIQUE KEY `uq_adjustments_token`     (`request_token`),
    KEY `idx_adjustments_customer` (`customer_id`),
    CONSTRAINT `fk_adjustments_customer`   FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
    CONSTRAINT `fk_adjustments_created_by` FOREIGN KEY (`created_by`)  REFERENCES `users` (`id`),
    CONSTRAINT `fk_adjustments_reversed_by` FOREIGN KEY (`reversed_by`) REFERENCES `users` (`id`),
    CONSTRAINT `chk_adjustments_amount` CHECK (`amount` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Customer ledger  (APPEND-ONLY: rows are never updated or deleted)
--   debit  = customer owes more (opening balance, purchase)
--   credit = customer owes less (payment, receipt at sale, reversal)
--   Running balance is computed on read, ordered by (entry_date, id).
--   UNIQUE(source_type, source_id, entry_type) blocks duplicate postings.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `customer_ledger`;
CREATE TABLE `customer_ledger` (
    `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `customer_id`  INT UNSIGNED  NOT NULL,
    `entry_date`   DATETIME      NOT NULL,
    `entry_type`   ENUM('OPENING','SALE','SALE_RECEIPT','PAYMENT','SALE_VOID','SALE_RECEIPT_VOID',
                        'PAYMENT_REVERSAL','ADJUSTMENT','ADJUSTMENT_REVERSAL') NOT NULL,
    `source_type`  ENUM('customer','sale','payment','adjustment') NOT NULL,
    `source_id`    INT UNSIGNED  NOT NULL,
    `reference_no` VARCHAR(20)   NOT NULL,
    `description`  VARCHAR(255)  NOT NULL,
    `debit`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `credit`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `created_by`   INT UNSIGNED  NOT NULL,
    `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ledger_source` (`source_type`, `source_id`, `entry_type`),
    KEY `idx_ledger_customer_date` (`customer_id`, `entry_date`, `id`),
    KEY `idx_ledger_reference` (`reference_no`),
    CONSTRAINT `fk_ledger_customer`   FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
    CONSTRAINT `fk_ledger_created_by` FOREIGN KEY (`created_by`)  REFERENCES `users` (`id`),
    CONSTRAINT `chk_ledger_amounts` CHECK (
        `debit` >= 0 AND `credit` >= 0 AND (`debit` = 0 OR `credit` = 0) AND (`debit` + `credit`) > 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Optional stock movement history (used only when products.track_stock=1)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `stock_movements`;
CREATE TABLE `stock_movements` (
    `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `product_id`    INT UNSIGNED  NOT NULL,
    `movement_date` DATETIME      NOT NULL,
    `qty_change`    DECIMAL(12,3) NOT NULL COMMENT 'negative = out',
    `reason`        ENUM('opening','sale','sale_void','adjustment') NOT NULL,
    `source_type`   VARCHAR(20)   NULL,
    `source_id`     INT UNSIGNED  NULL,
    `notes`         VARCHAR(255)  NULL,
    `created_by`    INT UNSIGNED  NOT NULL,
    `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_stock_product_date` (`product_id`, `movement_date`),
    CONSTRAINT `fk_stock_product`    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
    CONSTRAINT `fk_stock_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Store settings (key / value)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `store_settings`;
CREATE TABLE `store_settings` (
    `setting_key`   VARCHAR(64) NOT NULL,
    `setting_value` TEXT        NULL,
    `updated_at`    DATETIME    NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- WhatsApp message log
--   Click-to-chat can only ever be 'prepared' (we cannot know if the
--   shopkeeper pressed Send). sent/delivered/read/failed are reserved for
--   the future Meta WhatsApp Cloud API driver + webhooks.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `whatsapp_logs`;
CREATE TABLE `whatsapp_logs` (
    `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `customer_id`         INT UNSIGNED NULL,
    `template_key`        VARCHAR(50)  NOT NULL,
    `source_type`         VARCHAR(20)  NULL,
    `source_id`           INT UNSIGNED NULL,
    `phone`               VARCHAR(15)  NOT NULL,
    `message`             TEXT         NOT NULL,
    `channel`             ENUM('click_to_chat','cloud_api') NOT NULL DEFAULT 'click_to_chat',
    `status`              ENUM('prepared','sent','delivered','read','failed') NOT NULL DEFAULT 'prepared',
    `provider_message_id` VARCHAR(100) NULL,
    `api_response`        TEXT         NULL,
    `created_by`          INT UNSIGNED NULL,
    `created_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_wa_customer` (`customer_id`),
    KEY `idx_wa_source` (`source_type`, `source_id`),
    KEY `idx_wa_provider_id` (`provider_message_id`),
    CONSTRAINT `fk_wa_customer`   FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
    CONSTRAINT `fk_wa_created_by` FOREIGN KEY (`created_by`)  REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- Seed data
-- =====================================================================

-- Default administrator: admin / admin123 (must change on first login)
INSERT INTO `users` (`name`, `username`, `password_hash`, `role`, `can_override_price`, `must_change_password`)
VALUES ('Administrator', 'admin', '$2y$10$jLgEt53ac/71rn.nVkwIJOD3xpuwP4/OOWWDnNQhLik3irpGXB5Ca', 'admin', 1, 1);

INSERT INTO `store_settings` (`setting_key`, `setting_value`) VALUES
('store_name',           'My General Store'),
('store_address',        'Main Bazaar, Lahore'),
('store_mobile',         '03001234567'),
('store_whatsapp',       '923001234567'),
('store_logo',           ''),
('currency',             'PKR'),
('currency_symbol',      'Rs.'),
('receipt_footer',       'Thank you for shopping with us!'),
('allow_negative_stock', '1'),
('low_stock_level',      '5'),
('whatsapp_enabled',     '1'),
('whatsapp_open_with',   'auto'),
('whatsapp_sale_template',
 'Assalam-o-Alaikum {{customer_name}},\n\n{{store_name}} se khareedari karne ka shukriya.\n\nAap ki khareedari ki tafseel ({{reference_no}}):\n\n{{item_list}}\n\nKul bill: Rs. {{sale_amount}}\nWusool raqam: Rs. {{received_amount}}\nPichla udhar: Rs. {{previous_balance}}\n\nAap ka kul baqaya udhar: Rs. {{current_balance}}\n\nShukriya!'),
('whatsapp_payment_template',
 'Assalam-o-Alaikum {{customer_name}},\n\nAap ki Rs. {{payment_amount}} ki adaigi wusool ho gayi hai ({{reference_no}}).\n\nPichla baqaya: Rs. {{previous_balance}}\nAdaigi wusool: Rs. {{payment_amount}}\nBaqi udhar: Rs. {{current_balance}}\n\nShukriya!\n{{store_name}}'),
('whatsapp_balance_template',
 'Assalam-o-Alaikum {{customer_name}},\n\n{{store_name}} ki taraf se yaad-dehani.\nAap ka baqaya udhar Rs. {{current_balance}} hai.\nMeharbani farma kar jald adaigi kar dein.\n\nShukriya!');
