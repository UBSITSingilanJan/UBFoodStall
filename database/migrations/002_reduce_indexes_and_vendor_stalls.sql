USE `ubfoodstall`;
ALTER TABLE `food_stall`
  DROP INDEX `uq_food_stall_vendor`,
  DROP INDEX `idx_food_stall_status_name`,
  ADD INDEX `idx_food_stall_vendor` (`Vendor_ID`);
ALTER TABLE `product`
  DROP INDEX `idx_product_status_price_stall`;
