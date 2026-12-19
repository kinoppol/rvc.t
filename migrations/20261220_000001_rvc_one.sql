-- RVC-ONE: SSO + User-sync
-- oa_users  = รายชื่อผู้ใช้ที่ซิงค์จาก RVC-ONE (คีย์ = id ของ RVC-ONE) พร้อมลิงก์ไปยัง people.people_id
-- app_settings = ค่าตั้งค่าที่เปลี่ยนระหว่างใช้งาน (เช่น since ของรอบซิงค์ถัดไป)
-- oa_sync_runs = ประวัติการซิงค์แต่ละรอบ

-- @up
CREATE TABLE IF NOT EXISTS `oa_users` (
  `oa_user_id` int unsigned NOT NULL,
  `user_type` varchar(20) NOT NULL,
  `first_name` varchar(150) NOT NULL DEFAULT '',
  `last_name` varchar(150) NOT NULL DEFAULT '',
  `department` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `email` varchar(255) DEFAULT NULL,
  `google_email` varchar(255) DEFAULT NULL,
  `username` varchar(150) DEFAULT NULL,
  `national_id` varchar(20) DEFAULT NULL,
  `student_code` varchar(30) DEFAULT NULL,
  `birthdate` varchar(20) DEFAULT NULL,
  `position` varchar(255) DEFAULT NULL,
  `phones` text DEFAULT NULL,
  `duties` text DEFAULT NULL,
  `people_id` varchar(13) DEFAULT NULL,
  `link_method` varchar(20) DEFAULT NULL,
  `people_disabled` tinyint(1) NOT NULL DEFAULT 0,
  `oa_updated_at` varchar(40) DEFAULT NULL,
  `synced_at` datetime NOT NULL,
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`oa_user_id`),
  KEY `idx_oa_national_id` (`national_id`),
  KEY `idx_oa_people_id` (`people_id`),
  KEY `idx_oa_type_status` (`user_type`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_settings` (
  `name` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `oa_sync_runs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `mode` varchar(20) NOT NULL,
  `types` varchar(30) NOT NULL,
  `since_used` varchar(40) DEFAULT NULL,
  `server_time` varchar(40) DEFAULT NULL,
  `pages` int NOT NULL DEFAULT 0,
  `received` int NOT NULL DEFAULT 0,
  `inserted` int NOT NULL DEFAULT 0,
  `updated` int NOT NULL DEFAULT 0,
  `suspended` int NOT NULL DEFAULT 0,
  `linked` int NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL,
  `error` text DEFAULT NULL,
  `actor` varchar(100) NOT NULL,
  `started_at` datetime NOT NULL,
  `finished_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- @down
DROP TABLE IF EXISTS `oa_sync_runs`;
DROP TABLE IF EXISTS `app_settings`;
DROP TABLE IF EXISTS `oa_users`;
