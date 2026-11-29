-- =====================================================
-- ZAD | زاد — بنية قاعدة البيانات
-- MySQL 8 / MariaDB 10.4+
--
-- الاستيراد:
--   mysql -u root < database/schema.sql
--
-- ملاحظة: لا يتم إنشاء حساب مشرف هنا.
-- استخدم: php tools/create-admin.php
-- =====================================================

CREATE DATABASE IF NOT EXISTS `zad_learning_hub`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE `zad_learning_hub`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------
-- المشرفون
-- -----------------------------------------------------

DROP TABLE IF EXISTS `admins`;

CREATE TABLE `admins` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `last_login` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_general_ci;

-- -----------------------------------------------------
-- المواد الدراسية
-- -----------------------------------------------------

DROP TABLE IF EXISTS `categories`;

CREATE TABLE `categories` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `track` ENUM('specialization', 'cultural') NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_category` (`name`, `track`)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_general_ci;

-- -----------------------------------------------------
-- المجلدات (هرمية داخل كل مادة)
-- -----------------------------------------------------

DROP TABLE IF EXISTS `folders`;

CREATE TABLE `folders` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `category_id` INT(11) NOT NULL,
    `parent_id` INT(11) DEFAULT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `sort_order` INT(11) DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_folder_category` (`category_id`),
    KEY `fk_folder_parent` (`parent_id`),
    CONSTRAINT `fk_folder_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_folder_parent`
        FOREIGN KEY (`parent_id`) REFERENCES `folders` (`id`)
        ON DELETE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_general_ci;

-- -----------------------------------------------------
-- المحتوى التعليمي
-- -----------------------------------------------------

DROP TABLE IF EXISTS `posts`;

CREATE TABLE `posts` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `drive_id` VARCHAR(64) DEFAULT NULL,
    `drive_path` VARCHAR(500) DEFAULT NULL,
    `category_id` INT(11) NOT NULL,
    `folder_id` INT(11) DEFAULT NULL,
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `content_type` ENUM('book', 'exam', 'summary', 'note') NOT NULL,
    `content_body` LONGTEXT DEFAULT NULL,
    `file_path` VARCHAR(500) DEFAULT NULL,
    `original_filename` VARCHAR(255) DEFAULT NULL,
    `mime_type` VARCHAR(100) DEFAULT NULL,
    `file_size` BIGINT(20) UNSIGNED DEFAULT NULL,
    `is_published` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_post_drive` (`drive_id`),
    KEY `idx_post_category` (`category_id`),
    KEY `idx_post_folder` (`folder_id`),
    KEY `idx_post_type` (`content_type`),
    CONSTRAINT `fk_post_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_post_folder`
        FOREIGN KEY (`folder_id`) REFERENCES `folders` (`id`)
        ON DELETE SET NULL
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_general_ci;

-- -----------------------------------------------------
-- الزوار (إحصاءات مجهولة الهوية)
-- -----------------------------------------------------

DROP TABLE IF EXISTS `visitor_daily`;

DROP TABLE IF EXISTS `visitors`;

CREATE TABLE `visitors` (
    `id` BIGINT(20) NOT NULL AUTO_INCREMENT,
    `visitor_token` CHAR(64) NOT NULL,
    `first_seen` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `last_seen` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `visitor_token` (`visitor_token`)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_general_ci;

CREATE TABLE `visitor_daily` (
    `id` BIGINT(20) NOT NULL AUTO_INCREMENT,
    `visitor_id` BIGINT(20) NOT NULL,
    `visit_date` DATE NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_daily_visit` (`visitor_id`, `visit_date`),
    CONSTRAINT `fk_daily_visitor`
        FOREIGN KEY (`visitor_id`) REFERENCES `visitors` (`id`)
        ON DELETE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_general_ci;

-- -----------------------------------------------------
-- البيانات الأساسية (المواد الافتراضية)
-- -----------------------------------------------------

INSERT INTO `categories` (`name`, `description`, `track`) VALUES
    ('البرمجة', 'أساسيات البرمجة ولغات التطوير.', 'specialization'),
    ('الشبكات', 'أساسيات الشبكات والأمن السيبراني.', 'specialization'),
    ('الاتصالات', 'مبادئ الاتصالات وهندسة الأنظمة.', 'specialization'),
    ('تكنولوجيا المعلومات', 'أساسيات تكنولوجيا المعلومات.', 'specialization'),
    ('اللغة العربية', 'قواعد النحو والصرف والأدب والبلاغة.', 'cultural'),
    ('التربية الدينية', 'القرآن الكريم والتوحيد والفقه والسيرة.', 'cultural'),
    ('الاقتصاد', 'مبادئ الاقتصاد والمالية العامة.', 'cultural'),
    ('الدراسات الاجتماعية', 'التاريخ والجغرافيا والمواطنة.', 'cultural'),
    ('الفيزياء', 'الميكانيكا والكهرباء والموجات.', 'cultural'),
    ('اللغة الإنجليزية', 'القواعد والقراءة والكتابة والمحادثة.', 'cultural'),
    ('الرياضيات', 'الجبر والهندسة والتفاضل والتكامل.', 'cultural');

SET FOREIGN_KEY_CHECKS = 1;
