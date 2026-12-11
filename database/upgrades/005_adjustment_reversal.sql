-- Reverse a balance adjustment entered by mistake. Nothing is deleted:
-- the adjustment is marked 'reversed' and an opposite ADJUSTMENT_REVERSAL
-- ledger entry is posted (the ledger's unique key blocks a second reversal).
--   mysql -u root store_db < database/upgrades/005_adjustment_reversal.sql
USE `store_db`;

ALTER TABLE `customer_adjustments`
    ADD COLUMN `status`          ENUM('active','reversed') NOT NULL DEFAULT 'active' AFTER `reason`,
    ADD COLUMN `reversal_reason` VARCHAR(255)  NULL AFTER `status`,
    ADD COLUMN `reversed_by`     INT UNSIGNED  NULL AFTER `reversal_reason`,
    ADD COLUMN `reversed_at`     DATETIME      NULL AFTER `reversed_by`,
    ADD CONSTRAINT `fk_adjustments_reversed_by` FOREIGN KEY (`reversed_by`) REFERENCES `users` (`id`);

ALTER TABLE `customer_ledger`
    MODIFY `entry_type` ENUM('OPENING','SALE','SALE_RECEIPT','PAYMENT','SALE_VOID','SALE_RECEIPT_VOID',
                             'PAYMENT_REVERSAL','ADJUSTMENT','ADJUSTMENT_REVERSAL') NOT NULL;
