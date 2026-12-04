-- Upgrade for databases installed before the selling price became optional.
-- New installs (database/install.sql) already include this change.
--   mysql -u root store_db < database/upgrades/001_optional_selling_price.sql
USE `store_db`;

ALTER TABLE `products` DROP CONSTRAINT `chk_products_prices`;
ALTER TABLE `products`
    MODIFY `selling_price` DECIMAL(12,2) NULL COMMENT 'Suggested price; the sale screen can change it',
    ADD CONSTRAINT `chk_products_prices`
        CHECK ((`selling_price` IS NULL OR `selling_price` >= 0) AND (`purchase_price` IS NULL OR `purchase_price` >= 0));
