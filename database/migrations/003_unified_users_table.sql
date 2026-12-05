USE `ubfoodstall`;
DELIMITER $$
DROP PROCEDURE IF EXISTS `ubfoodstall_check_unified_users_migration`$$
CREATE PROCEDURE `ubfoodstall_check_unified_users_migration`()
BEGIN
  DECLARE duplicate_email_count INT DEFAULT 0;
  DECLARE orphan_vendor_count INT DEFAULT 0;
  DECLARE orphan_customer_count INT DEFAULT 0;

  IF (SELECT COUNT(*) FROM information_schema.tables
      WHERE table_schema = DATABASE() AND table_name IN ('admin','customer','vendor','food_stall','review')) <> 5 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Migration stopped: expected legacy admin, customer, vendor, food_stall, and review tables.';
  END IF;

  IF EXISTS (SELECT 1 FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'users') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Migration stopped: users table already exists. Do not run this migration twice.';
  END IF;

  SELECT COUNT(*) INTO duplicate_email_count
  FROM (
    SELECT LOWER(TRIM(email)) AS normalized_email
    FROM (
      SELECT email FROM admin
      UNION ALL SELECT email FROM customer
      UNION ALL SELECT email FROM vendor
    ) AS all_accounts
    GROUP BY LOWER(TRIM(email))
    HAVING COUNT(*) > 1
  ) AS duplicates_found;

  IF duplicate_email_count > 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Migration stopped: duplicate email found across legacy account tables. Resolve duplicates before retrying.';
  END IF;

  SELECT COUNT(*) INTO orphan_vendor_count
  FROM food_stall s LEFT JOIN vendor v ON v.Vendor_ID = s.Vendor_ID
  WHERE v.Vendor_ID IS NULL;

  IF orphan_vendor_count > 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Migration stopped: food_stall contains Vendor_ID values with no matching vendor account.';
  END IF;

  SELECT COUNT(*) INTO orphan_customer_count
  FROM review r LEFT JOIN customer c ON c.Customer_ID = r.Customer_ID
  WHERE r.Customer_ID IS NOT NULL AND c.Customer_ID IS NULL;

  IF orphan_customer_count > 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Migration stopped: review contains Customer_ID values with no matching customer account.';
  END IF;
END$$
CALL `ubfoodstall_check_unified_users_migration`()$$
DROP PROCEDURE `ubfoodstall_check_unified_users_migration`$$
DELIMITER ;
CREATE TABLE `users` (
  `User_ID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `firstname` VARCHAR(50) NOT NULL DEFAULT '',
  `lastname` VARCHAR(50) NOT NULL DEFAULT '',
  `email` VARCHAR(254) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('Admin','Customer','Vendor') NOT NULL,
  `contact` VARCHAR(20) DEFAULT NULL,
  `department` ENUM('BSIT','SON','SOE','Others') DEFAULT NULL,
  `year_level` TINYINT UNSIGNED DEFAULT NULL,
  `user_type` ENUM('Student','Instructor','Staff') DEFAULT NULL,
  PRIMARY KEY (`User_ID`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  CONSTRAINT `chk_users_year_level`
    CHECK (`year_level` IS NULL OR `year_level` BETWEEN 1 AND 9)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`firstname`,`lastname`,`email`,`password`,`role`)
SELECT 'System','Administrator',`email`,`password`,'Admin' FROM `admin`;

INSERT INTO `users` (`firstname`,`lastname`,`email`,`password`,`role`,`department`,`year_level`,`user_type`)
SELECT `firstname`,`lastname`,`email`,`password`,'Customer',`department`,`year_level`,`user_type`
FROM `customer`;

INSERT INTO `users` (`firstname`,`lastname`,`email`,`password`,`role`,`contact`)
SELECT `firstname`,`lastname`,`email`,`password`,'Vendor',`contact`
FROM `vendor`;
CREATE TEMPORARY TABLE `vendor_id_map` AS
SELECT v.`Vendor_ID` AS `old_id`, u.`User_ID` AS `new_id`
FROM `vendor` v JOIN `users` u ON u.`email` = v.`email` AND u.`role` = 'Vendor';

CREATE TEMPORARY TABLE `customer_id_map` AS
SELECT c.`Customer_ID` AS `old_id`, u.`User_ID` AS `new_id`
FROM `customer` c JOIN `users` u ON u.`email` = c.`email` AND u.`role` = 'Customer';
ALTER TABLE `food_stall` DROP FOREIGN KEY `fk_food_stall_vendor`;
ALTER TABLE `review` DROP FOREIGN KEY `fk_review_customer`;

UPDATE `food_stall` s
JOIN `vendor_id_map` m ON s.`Vendor_ID` = m.`old_id`
SET s.`Vendor_ID` = m.`new_id`;

UPDATE `review` r
JOIN `customer_id_map` m ON r.`Customer_ID` = m.`old_id`
SET r.`Customer_ID` = m.`new_id`;

ALTER TABLE `food_stall`
  ADD CONSTRAINT `fk_food_stall_vendor`
  FOREIGN KEY (`Vendor_ID`) REFERENCES `users` (`User_ID`)
  ON UPDATE CASCADE ON DELETE CASCADE;

ALTER TABLE `review`
  ADD CONSTRAINT `fk_review_customer`
  FOREIGN KEY (`Customer_ID`) REFERENCES `users` (`User_ID`)
  ON UPDATE CASCADE ON DELETE SET NULL;
DROP TABLE `customer`;
DROP TABLE `vendor`;
DROP TABLE `admin`;
DROP TEMPORARY TABLE `vendor_id_map`;
DROP TEMPORARY TABLE `customer_id_map`;
SELECT `role`, COUNT(*) AS `account_count` FROM `users` GROUP BY `role` ORDER BY `role`;
SELECT COUNT(*) AS `stalls_with_missing_vendor`
FROM `food_stall` s LEFT JOIN `users` u ON u.`User_ID` = s.`Vendor_ID`
WHERE u.`User_ID` IS NULL;
SELECT COUNT(*) AS `reviews_with_missing_customer`
FROM `review` r LEFT JOIN `users` u ON u.`User_ID` = r.`Customer_ID`
WHERE r.`Customer_ID` IS NOT NULL AND u.`User_ID` IS NULL;
