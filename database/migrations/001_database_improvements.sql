USE `ubfoodstall`;

CREATE TABLE IF NOT EXISTS `admin` (
  `Admin_ID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(254) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('Admin') NOT NULL DEFAULT 'Admin',
  PRIMARY KEY (`Admin_ID`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `admin` (`email`,`password`,`role`) VALUES
('admin@gmail.com','$2y$12$6ev0xGvyo0gCNUZwWGkFPeWkmHizxET.i2QmMaKd9eeMK/xmuXSXO','Admin');

ALTER TABLE `review`
  ADD COLUMN `Product_ID` INT(11) NULL AFTER `Stall_ID`,
  ADD INDEX `idx_review_product_date` (`Product_ID`,`reviewDate`);
UPDATE `review` r
JOIN `product` p ON p.`Product_ID` = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(r.`reviews`, ']', 1), '#', -1) AS UNSIGNED)
SET r.`Product_ID` = p.`Product_ID`
WHERE r.`Product_ID` IS NULL AND r.`reviews` LIKE '[Product #%';

ALTER TABLE `review`
  ADD CONSTRAINT `fk_review_product`
  FOREIGN KEY (`Product_ID`) REFERENCES `product` (`Product_ID`)
  ON UPDATE CASCADE ON DELETE SET NULL;
ALTER TABLE `review`
  DROP FOREIGN KEY `review_ibfk_3`,
  DROP INDEX `Vendor_ID`,
  DROP COLUMN `Vendor_ID`;

ALTER TABLE `product`
  ADD INDEX `idx_product_status_price_stall` (`status`,`price`,`Stall_ID`);

ALTER TABLE `food_stall`
  ADD INDEX `idx_food_stall_status_name` (`status`,`stallname`);
