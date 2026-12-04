-- Phase 8: remember each product's purchase price on the sale line, so the
-- profit report keeps the cost at the time of sale even if the price changes.
--   mysql -u root store_db < database/upgrades/003_sale_item_cost.sql
USE `store_db`;
ALTER TABLE `sale_items`
    ADD COLUMN `cost_price` DECIMAL(12,2) NULL
        COMMENT 'Product purchase price at time of sale (NULL = unknown), for profit reports'
        AFTER `list_price`;

-- Sales saved before this upgrade: use the product's current purchase price
-- (best available estimate). Products without a purchase price stay NULL.
UPDATE `sale_items` si
  JOIN `products` p ON p.id = si.product_id
   SET si.cost_price = p.purchase_price
 WHERE si.cost_price IS NULL;

-- Settings added in Phase 8 (kept if they already exist).
INSERT IGNORE INTO `store_settings` (`setting_key`, `setting_value`) VALUES ('low_stock_level', '5');
