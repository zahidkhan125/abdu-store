-- Custom items: a sale line can be an item that is not in the product list
-- (name, qty and price typed on the bill). Such lines have product_id NULL
-- and never change stock.
--   mysql -u root store_db < database/upgrades/004_custom_sale_items.sql
USE `store_db`;
ALTER TABLE `sale_items`
    MODIFY `product_id` INT UNSIGNED NULL COMMENT 'NULL = custom item typed on the bill';
