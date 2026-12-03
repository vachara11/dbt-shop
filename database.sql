-- =========================================================
--  DBT Shop — Database Schema
--  MySQL 5.7+ / MariaDB 10.3+
-- =========================================================
CREATE DATABASE IF NOT EXISTS `dbt_shop`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `dbt_shop`;

-- ---------- admins ----------
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `contacts`;
DROP TABLE IF EXISTS `site_stats`;
DROP TABLE IF EXISTS `admins`;

CREATE TABLE `admins` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `email`         VARCHAR(150) DEFAULT NULL,
  `last_login`    DATETIME     DEFAULT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- categories ----------
CREATE TABLE `categories` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `slug`       VARCHAR(120) NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- products ----------
CREATE TABLE `products` (
  `id`          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED   DEFAULT NULL,
  `name`        VARCHAR(200)   NOT NULL,
  `slug`        VARCHAR(220)   NOT NULL,
  `description` TEXT           DEFAULT NULL,
  `price`       DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  `image`       VARCHAR(255)   DEFAULT NULL,
  `shopee_url`  VARCHAR(500)   NOT NULL,
  `is_active`   TINYINT(1)     NOT NULL DEFAULT 1,
  `view_count`  INT UNSIGNED   NOT NULL DEFAULT 0,
  `click_count` INT UNSIGNED   NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prod_slug` (`slug`),
  KEY `idx_prod_cat` (`category_id`),
  KEY `idx_prod_active` (`is_active`),
  KEY `idx_prod_clicks` (`click_count`),
  CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`)
    REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- contacts ----------
CREATE TABLE `contacts` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) DEFAULT NULL,
  `phone`      VARCHAR(30)  DEFAULT NULL,
  `subject`    VARCHAR(200) NOT NULL,
  `message`    TEXT         NOT NULL,
  `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
  `ip_address` VARCHAR(45)  DEFAULT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_read` (`is_read`),
  KEY `idx_contact_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- site_stats (รายวัน) ----------
CREATE TABLE `site_stats` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `stat_date`      DATE         NOT NULL,
  `page_views`     INT UNSIGNED NOT NULL DEFAULT 0,
  `product_clicks` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stat_date` (`stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
--  DUMMY DATA
-- =========================================================
INSERT INTO `categories` (`name`, `slug`) VALUES
('กล่องและที่เก็บของ', 'storage-box'),
('เครื่องครัว',        'kitchenware'),
('ของใช้ในห้องน้ำ',    'bathroom'),
('อุปกรณ์ทำความสะอาด','cleaning');

INSERT INTO `products`
  (`category_id`,`name`,`slug`,`description`,`price`,`image`,`shopee_url`,`is_active`,`view_count`,`click_count`)
VALUES
(1,'กล่องพลาสติกใสมีฝาปิด 3 ขนาด','clear-plastic-box-set','กล่องเก็บของพลาสติกใส ใช้จัดระเบียบบ้าน กันฝุ่น กันชื้น',259.00,NULL,'https://shopee.co.th/product/111111/222222',1,120,34),
(1,'ชั้นวางของอเนกประสงค์ 4 ชั้น','multipurpose-rack-4tier','ชั้นวางของเหล็กเคลือบสี รับน้ำหนักได้ 20 กก. ต่อชั้น',890.00,NULL,'https://shopee.co.th/product/111111/222223',1,98,27),
(2,'กระทะเทฟลอน 28 ซม. ไร้น้ำมัน','teflon-pan-28cm','กระทะเทฟลอนเคลือบ 3 ชั้น ใช้ได้กับเตาแก๊สและเตาแม่เหล็กไฟฟ้า',459.00,NULL,'https://shopee.co.th/product/111111/222224',1,210,61),
(2,'ชุดมีดทำครัวสแตนเลส 5 ชิ้น','stainless-knife-set-5','ชุดมีดทำครัวสแตนเลส 5 ชิ้น พร้อมที่วาง ใบมีดคมทนทาน',690.00,NULL,'https://shopee.co.th/product/111111/222225',1,150,44),
(3,'ที่แขวนผ้าเช็ดตัว 2 ชั้น ไร้ตะปู','towel-rack-2tier','ที่แขวนผ้าสแตนเลส 2 ชั้น ติดตั้งง่ายด้วยกาว ไม่ต้องเจาะผนัง',199.00,NULL,'https://shopee.co.th/product/111111/222226',1,77,18),
(3,'ชุดจ่ายสบู่แขวนผนัง 3 ช่อง','soap-dispenser-3slot','ชุดจ่ายสบู่และที่วางแปรงสีฟัน 3 ช่อง พร้อมที่แขวน',329.00,NULL,'https://shopee.co.th/product/111111/222227',1,64,15),
(4,'ไม้ถูพื้นไมโครไฟเบอร์ 360 องศา','spin-mop-360','ไม้ถูพื้นพร้อมถังปั่น ระบบ 360 องศา ไมโครไฟเบอร์ดูดซับดี',790.00,NULL,'https://shopee.co.th/product/111111/222228',1,305,92),
(4,'ชุดอุปกรณ์ทำความสะอาด 6 ชิ้น','cleaning-kit-6pcs','ชุดอุปกรณ์ทำความสะอาดบ้าน 6 ชิ้น แปรงขัด หัว squeegee ฯลฯ',349.00,NULL,'https://shopee.co.th/product/111111/222229',1,88,22);

-- ---------- site_stats 14 วันย้อนหลัง ----------
INSERT INTO `site_stats` (`stat_date`,`page_views`,`product_clicks`) VALUES
(CURDATE() - INTERVAL 13 DAY, 142, 18),
(CURDATE() - INTERVAL 12 DAY, 178, 25),
(CURDATE() - INTERVAL 11 DAY, 165, 20),
(CURDATE() - INTERVAL 10 DAY, 201, 33),
(CURDATE() - INTERVAL 9 DAY,  189, 29),
(CURDATE() - INTERVAL 8 DAY,  233, 41),
(CURDATE() - INTERVAL 7 DAY,  210, 36),
(CURDATE() - INTERVAL 6 DAY,  256, 48),
(CURDATE() - INTERVAL 5 DAY,  241, 39),
(CURDATE() - INTERVAL 4 DAY,  287, 55),
(CURDATE() - INTERVAL 3 DAY,  302, 62),
(CURDATE() - INTERVAL 2 DAY,  278, 51),
(CURDATE() - INTERVAL 1 DAY,  331, 74),
(CURDATE(),                   196, 43);

-- ⚠️ ตาราง admins: จะถูกสร้างข้อมูลโดย setup-admin.php
--    (เพราะ password_hash ต้องสร้างจาก PHP จริงเท่านั้น)