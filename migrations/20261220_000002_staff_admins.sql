-- บุคลากรที่ได้รับแต่งตั้งเป็นผู้ดูแลระบบ (เข้าสู่ระบบด้วยบัญชีบุคลากรของตัวเอง แล้วเห็นเมนูผู้ดูแลระบบ)

-- @up
CREATE TABLE IF NOT EXISTS `app_admin_people` (
  `people_id` varchar(13) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `granted_by` varchar(100) NOT NULL,
  `granted_at` datetime NOT NULL,
  `revoked_by` varchar(100) DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`people_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- @down
DROP TABLE IF EXISTS `app_admin_people`;
