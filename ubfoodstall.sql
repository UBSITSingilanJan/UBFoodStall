CREATE DATABASE IF NOT EXISTS ubfoodstall CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ubfoodstall;

CREATE TABLE IF NOT EXISTS users (
  User_ID INT UNSIGNED NOT NULL AUTO_INCREMENT,
  firstname VARCHAR(50) NOT NULL,
  lastname VARCHAR(50) NOT NULL,
  email VARCHAR(254) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('Admin','Customer','Vendor') NOT NULL,
  contact VARCHAR(20) DEFAULT NULL,
  department ENUM('BSIT','SON','SOE','Others') DEFAULT NULL,
  year_level TINYINT UNSIGNED DEFAULT NULL,
  user_type ENUM('Student','Instructor','Staff') DEFAULT NULL,
  PRIMARY KEY (User_ID),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role),
  CONSTRAINT chk_users_year_level CHECK (year_level IS NULL OR year_level BETWEEN 1 AND 9)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS food_stall (
  Stall_ID INT UNSIGNED NOT NULL AUTO_INCREMENT,
  Vendor_ID INT UNSIGNED NOT NULL,
  location VARCHAR(100) NOT NULL,
  status ENUM('Open','Closed') NOT NULL DEFAULT 'Open',
  stallname VARCHAR(80) NOT NULL,
  PRIMARY KEY (Stall_ID), KEY idx_food_stall_vendor (Vendor_ID),
  CONSTRAINT fk_food_stall_vendor FOREIGN KEY (Vendor_ID) REFERENCES users(User_ID) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product (
  Product_ID INT UNSIGNED NOT NULL AUTO_INCREMENT,
  Stall_ID INT UNSIGNED NOT NULL,
  productname VARCHAR(100) NOT NULL,
  image_path VARCHAR(255) DEFAULT NULL,
  price DECIMAL(10,2) NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('Available','Not Available') NOT NULL DEFAULT 'Available',
  PRIMARY KEY (Product_ID), KEY idx_product_stall (Stall_ID),
  CONSTRAINT fk_product_stall FOREIGN KEY (Stall_ID) REFERENCES food_stall(Stall_ID) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT chk_product_price CHECK (price > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS review (
  Review_ID INT UNSIGNED NOT NULL AUTO_INCREMENT,
  Customer_ID INT UNSIGNED DEFAULT NULL,
  Stall_ID INT UNSIGNED NOT NULL,
  Product_ID INT UNSIGNED DEFAULT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  reviews VARCHAR(1000) NOT NULL,
  reviewDate DATE NOT NULL,
  PRIMARY KEY (Review_ID), KEY idx_review_stall_date (Stall_ID,reviewDate), KEY idx_review_product_date (Product_ID,reviewDate),
  CONSTRAINT fk_review_customer FOREIGN KEY (Customer_ID) REFERENCES users(User_ID) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_review_stall FOREIGN KEY (Stall_ID) REFERENCES food_stall(Stall_ID) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_review_product FOREIGN KEY (Product_ID) REFERENCES product(Product_ID) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO users(firstname,lastname,email,password,role)
VALUES('System','Administrator','admin@gmail.com','$2y$12$6ev0xGvyo0gCNUZwWGkFPeWkmHizxET.i2QmMaKd9eeMK/xmuXSXO','Admin')
ON DUPLICATE KEY UPDATE email=VALUES(email);
INSERT INTO users(firstname,lastname,email,department,year_level,user_type,password,role) VALUES
('Janelle','Sambahon','janellesambahon@gmail.com','BSIT',3,'Student','$2y$10$nPrmaNLiGL3XvkolkzLvnOD.KvuVprcq0OlAoSLV4QMTszzm5UrjW','Customer'),
('Marc','Soledad','marcsoledad@gmail.com','BSIT',3,'Student','$2y$10$nPrmaNLiGL3XvkolkzLvnOD.KvuVprcq0OlAoSLV4QMTszzm5UrjW','Customer'),
('Chesney','Tecla','chesneytecla@gmail.com','SON',3,'Instructor','$2y$10$nPrmaNLiGL3XvkolkzLvnOD.KvuVprcq0OlAoSLV4QMTszzm5UrjW','Customer')
ON DUPLICATE KEY UPDATE email=VALUES(email);
INSERT INTO users(firstname,lastname,contact,email,password,role) VALUES
('Maria','Perido','09876754324','cristinaperido@gmail.com','$2y$10$nPrmaNLiGL3XvkolkzLvnOD.KvuVprcq0OlAoSLV4QMTszzm5UrjW','Vendor')
ON DUPLICATE KEY UPDATE email=VALUES(email);
INSERT INTO food_stall(Vendor_ID,location,status,stallname)
SELECT User_ID,'FGB Building','Open','Chicken Masarap' FROM users WHERE email='cristinaperido@gmail.com' AND role='Vendor'
AND NOT EXISTS (SELECT 1 FROM food_stall s WHERE s.Vendor_ID=users.User_ID AND s.stallname='Chicken Masarap');
INSERT INTO product(Stall_ID,productname,price,stock,status)
SELECT s.Stall_ID,x.productname,x.price,x.stock,IF(x.stock>0,'Available','Not Available')
FROM food_stall s JOIN users u ON u.User_ID=s.Vendor_ID
CROSS JOIN (SELECT 'Fried Chicken (1pc)' productname,45.00 price,30 stock UNION ALL SELECT 'Chicken Wings (3pcs)',60.00,8 UNION ALL SELECT 'Java Rice',15.00,50 UNION ALL SELECT 'Iced Tea',20.00,0) x
WHERE u.email='cristinaperido@gmail.com' AND s.stallname='Chicken Masarap'
AND NOT EXISTS (SELECT 1 FROM product p WHERE p.Stall_ID=s.Stall_ID AND p.productname=x.productname);
