-- ดึงข้อมูล RMS ผ่าน RVC-ONE (/api/rms.php)
-- rms_sync_runs = ประวัติการดึงแต่ละรอบ (สรุปจำนวนต่อ resource ไม่เก็บข้อมูลจริง)
-- people_pro → InnoDB/utf8mb4 เพื่อล้างแล้วเขียนใหม่ทั้งชุดใน transaction เดียว
-- people: คอลัมน์ที่ไม่ได้รับจาก RMS แล้วมีค่าเริ่มต้น เพื่อเพิ่มบุคลากรใหม่ได้

-- @up
CREATE TABLE IF NOT EXISTS `rms_sync_runs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `mode` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL,
  `summary` text DEFAULT NULL,
  `error` text DEFAULT NULL,
  `actor` varchar(100) NOT NULL,
  `started_at` datetime NOT NULL,
  `finished_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `people_pro` ENGINE=InnoDB;
ALTER TABLE `people_pro` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `people_pro` MODIFY `people_id_update` varchar(16) NOT NULL DEFAULT '';
ALTER TABLE `people`
  MODIFY `people_nickname` varchar(160) NOT NULL DEFAULT '',
  MODIFY `position_id` int(11) NOT NULL DEFAULT 0,
  MODIFY `position2_id` int(11) NOT NULL DEFAULT 0,
  MODIFY `people_mobile` varchar(15) NOT NULL DEFAULT '',
  MODIFY `people_email` varchar(250) NOT NULL DEFAULT '',
  MODIFY `type_id` int(11) NOT NULL DEFAULT 0,
  MODIFY `typebud_id` int(11) NOT NULL DEFAULT 0,
  MODIFY `people_exit` int(11) NOT NULL DEFAULT 0,
  MODIFY `ath_pass` varchar(32) NOT NULL DEFAULT '',
  MODIFY `people_lineid` varchar(128) NOT NULL DEFAULT '';

-- @down
DROP TABLE IF EXISTS `rms_sync_runs`;
