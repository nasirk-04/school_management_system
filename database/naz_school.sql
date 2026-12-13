-- ============================================================
--  NAZ PUBLIC MODEL SCHOOL  -  Database schema + starter data
--  Import with phpMyAdmin (Import tab) or:  mysql -u root < naz_school.sql
--  Safe to re-import: tables use IF NOT EXISTS and seeds use INSERT IGNORE.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `naz_school`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `naz_school`;
SET NAMES utf8mb4;

-- ------------------------------------------------------------
--  admins  (back-office users; roles: super_admin / editor)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`             VARCHAR(50)  NOT NULL,
  `full_name`            VARCHAR(100) NOT NULL,
  `email`                VARCHAR(150) NULL,
  `password_hash`        VARCHAR(255) NOT NULL,
  `role`                 ENUM('super_admin','editor') NOT NULL DEFAULT 'editor',
  `must_change_password` TINYINT(1)   NOT NULL DEFAULT 0,
  `last_login`           DATETIME     NULL,
  `created_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  classes
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `classes` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(60)  NOT NULL,
  `name_ur`     VARCHAR(100) NULL,
  `description` VARCHAR(255) NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_classes_name` (`name`),
  KEY `idx_classes_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  subjects  (configurable per class)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subjects` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id`   INT UNSIGNED NOT NULL,
  `name`       VARCHAR(100) NOT NULL,
  `name_ur`    VARCHAR(150) NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subject_class_name` (`class_id`,`name`),
  KEY `idx_subjects_class` (`class_id`),
  CONSTRAINT `fk_subjects_class` FOREIGN KEY (`class_id`)
    REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  students
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `students` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`     VARCHAR(100) NOT NULL,
  `email`         VARCHAR(150) NOT NULL,
  `phone`         VARCHAR(30)  NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `class_id`      INT UNSIGNED NULL,
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
  `last_login`    DATETIME     NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_email` (`email`),
  KEY `idx_students_class` (`class_id`),
  CONSTRAINT `fk_students_class` FOREIGN KEY (`class_id`)
    REFERENCES `classes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  study_material  (notes, past papers, model papers, worksheets, syllabus)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `study_material` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id`       INT UNSIGNED NOT NULL,
  `subject_id`     INT UNSIGNED NOT NULL,
  `title`          VARCHAR(200) NOT NULL,
  `material_type`  ENUM('notes','past_paper','model_paper','worksheet','syllabus') NOT NULL,
  `language`       ENUM('english','urdu','both') NOT NULL DEFAULT 'english',
  `description`    TEXT NULL,
  `file_name`      VARCHAR(100) NOT NULL,
  `original_name`  VARCHAR(255) NULL,
  `file_size`      INT UNSIGNED NOT NULL DEFAULT 0,
  `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by`    INT UNSIGNED NULL,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_material_class`   (`class_id`),
  KEY `idx_material_subject` (`subject_id`),
  KEY `idx_material_type`    (`material_type`),
  KEY `idx_material_lang`    (`language`),
  KEY `idx_material_title`   (`title`),
  KEY `idx_material_created` (`created_at`),
  CONSTRAINT `fk_material_class` FOREIGN KEY (`class_id`)
    REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_material_subject` FOREIGN KEY (`subject_id`)
    REFERENCES `subjects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_material_admin` FOREIGN KEY (`uploaded_by`)
    REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  download_history  (only recorded for logged-in students)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `download_history` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`    INT UNSIGNED NOT NULL,
  `material_id`   INT UNSIGNED NOT NULL,
  `action`        ENUM('view','download') NOT NULL DEFAULT 'download',
  `downloaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_dh_student_time` (`student_id`,`downloaded_at`),
  KEY `idx_dh_material` (`material_id`),
  CONSTRAINT `fk_dh_student` FOREIGN KEY (`student_id`)
    REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_dh_material` FOREIGN KEY (`material_id`)
    REFERENCES `study_material` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  teachers
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `teachers` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`            VARCHAR(100) NOT NULL,
  `name_ur`         VARCHAR(150) NULL,
  `designation`     VARCHAR(100) NULL,
  `designation_ur`  VARCHAR(150) NULL,
  `qualification`   VARCHAR(150) NULL,
  `subjects_taught` VARCHAR(200) NULL,
  `photo`           VARCHAR(100) NULL,
  `sort_order`      INT        NOT NULL DEFAULT 0,
  `is_active`       TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`      TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_teachers_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  announcements
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `announcements` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(200) NOT NULL,
  `title_ur`     VARCHAR(250) NULL,
  `body`         TEXT NOT NULL,
  `body_ur`      TEXT NULL,
  `publish_date` DATE NOT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by`   INT UNSIGNED NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ann_pub` (`is_published`,`publish_date`),
  CONSTRAINT `fk_ann_admin` FOREIGN KEY (`created_by`)
    REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  gallery
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gallery` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(150) NULL,
  `image`      VARCHAR(100) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_sort` (`sort_order`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  contact_messages  (contact form + admission enquiries)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NULL,
  `phone`      VARCHAR(30)  NULL,
  `subject`    VARCHAR(200) NULL,
  `message`    TEXT NOT NULL,
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_read` (`is_read`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  settings  (key / value store edited from Admin > Settings)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key`   VARCHAR(100) NOT NULL,
  `setting_value` MEDIUMTEXT NULL,
  `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  login_attempts  (brute-force throttling for admin + student login)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `scope`        VARCHAR(10)  NOT NULL,
  `identifier`   VARCHAR(150) NOT NULL,
  `ip_address`   VARCHAR(45)  NOT NULL,
  `attempted_at` DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_la_lookup` (`scope`,`identifier`,`ip_address`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
--  STARTER DATA
-- ============================================================

-- Default administrator.  Username: admin   Password: Admin@12345
-- The password is stored as a bcrypt hash and the account is forced to
-- choose a new password at first login.
INSERT IGNORE INTO `admins` (`username`,`full_name`,`email`,`password_hash`,`role`,`must_change_password`) VALUES
('admin','School Administrator',NULL,
 '$2y$10$WkViJF7UB8xJGQH1ax5XLeCrSgcmdwW/pB7wbJ57l2J82xbBvwlL.','super_admin',1);

-- The 12 classes requested for the school
INSERT IGNORE INTO `classes` (`name`,`name_ur`,`sort_order`) VALUES
('Nursery','نرسری',1),
('Prep','پریپ',2),
('Class 1','پہلی جماعت',3),
('Class 2','دوسری جماعت',4),
('Class 3','تیسری جماعت',5),
('Class 4','چوتھی جماعت',6),
('Class 5','پانچویں جماعت',7),
('Class 6','چھٹی جماعت',8),
('Class 7','ساتویں جماعت',9),
('Class 8','آٹھویں جماعت',10),
('Class 9','نویں جماعت',11),
('Class 10','دسویں جماعت',12);

-- DEMO subject lists (common curriculum subject names, NOT school-specific data).
-- Edit, add or delete them any time from Admin > Subjects.
INSERT IGNORE INTO `subjects` (`class_id`,`name`,`name_ur`)
SELECT c.id, s.name, s.name_ur FROM `classes` c
JOIN (
  SELECT 'English' AS name, 'انگریزی' AS name_ur UNION ALL
  SELECT 'Urdu','اردو' UNION ALL
  SELECT 'Mathematics','ریاضی' UNION ALL
  SELECT 'Islamiyat','اسلامیات'
) s WHERE c.sort_order BETWEEN 1 AND 2;

INSERT IGNORE INTO `subjects` (`class_id`,`name`,`name_ur`)
SELECT c.id, s.name, s.name_ur FROM `classes` c
JOIN (
  SELECT 'English' AS name, 'انگریزی' AS name_ur UNION ALL
  SELECT 'Urdu','اردو' UNION ALL
  SELECT 'Mathematics','ریاضی' UNION ALL
  SELECT 'Islamiyat','اسلامیات' UNION ALL
  SELECT 'General Knowledge','جنرل نالج'
) s WHERE c.sort_order BETWEEN 3 AND 4;

INSERT IGNORE INTO `subjects` (`class_id`,`name`,`name_ur`)
SELECT c.id, s.name, s.name_ur FROM `classes` c
JOIN (
  SELECT 'English' AS name, 'انگریزی' AS name_ur UNION ALL
  SELECT 'Urdu','اردو' UNION ALL
  SELECT 'Mathematics','ریاضی' UNION ALL
  SELECT 'Science','سائنس' UNION ALL
  SELECT 'Social Studies','معاشرتی علوم' UNION ALL
  SELECT 'Islamiyat','اسلامیات' UNION ALL
  SELECT 'Computer','کمپیوٹر'
) s WHERE c.sort_order BETWEEN 5 AND 10;

INSERT IGNORE INTO `subjects` (`class_id`,`name`,`name_ur`)
SELECT c.id, s.name, s.name_ur FROM `classes` c
JOIN (
  SELECT 'English' AS name, 'انگریزی' AS name_ur UNION ALL
  SELECT 'Urdu','اردو' UNION ALL
  SELECT 'Mathematics','ریاضی' UNION ALL
  SELECT 'Physics','طبیعیات' UNION ALL
  SELECT 'Chemistry','کیمیا' UNION ALL
  SELECT 'Biology','حیاتیات' UNION ALL
  SELECT 'Computer Science','کمپیوٹر سائنس' UNION ALL
  SELECT 'Pakistan Studies','مطالعہ پاکستان' UNION ALL
  SELECT 'Islamiyat','اسلامیات'
) s WHERE c.sort_order BETWEEN 11 AND 12;

-- Site settings. Contact details are intentionally left EMPTY: fill them in
-- from Admin > Settings. Text marked "(Demo text)" should be replaced.
INSERT IGNORE INTO `settings` (`setting_key`,`setting_value`) VALUES
('school_name','Naz Public Model School'),
('school_name_ur','ناز پبلک ماڈل اسکول'),
('tagline','Quality Education, Bright Future.'),
('tagline_ur','معیاری تعلیم، روشن مستقبل'),
('address',''),
('phone',''),
('email',''),
('office_hours',''),
('facebook_url',''),
('about_en','Naz Public Model School is dedicated to quality education and a bright future for every student. (Demo text - replace it from Admin > Settings.)'),
('about_ur','ناز پبلک ماڈل اسکول ہر طالب علم کے لیے معیاری تعلیم اور روشن مستقبل کے لیے پُرعزم ہے۔ (ڈیمو متن - اسے ایڈمن سیٹنگز سے تبدیل کریں۔)'),
('principal_name',''),
('principal_message_en',''),
('principal_message_ur',''),
('admissions_info_en',''),
('admissions_info_ur',''),
('max_upload_mb','15'),
('require_student_login','0');

-- One clearly-labelled demo announcement so the homepage news block is not empty.
INSERT INTO `announcements` (`title`,`title_ur`,`body`,`body_ur`,`publish_date`,`is_published`)
SELECT '[DEMO] Welcome to our new school website',
       '[ڈیمو] ہماری نئی اسکول ویب سائٹ میں خوش آمدید',
       'This is a demo announcement. Delete or edit it from Admin > Announcements.',
       'یہ ایک ڈیمو اعلان ہے۔ اسے ایڈمن > اعلانات سے ایڈٹ یا ڈیلیٹ کریں۔',
       CURDATE(), 1
WHERE NOT EXISTS (SELECT 1 FROM `announcements` WHERE `title` LIKE '[DEMO]%');
