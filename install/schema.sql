-- โครงสร้างฐานข้อมูล teacher@RVC สำหรับติดตั้งใหม่ (สร้างจากฐานจริง 2026-12-19)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `acting` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `people_dep_id` int(11) NOT NULL,
  `people_id` varchar(13) NOT NULL,
  `startdate` date NOT NULL,
  `enddate` date NOT NULL,
  `detail` tinytext NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `assessor` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `assessor` varchar(255) NOT NULL,
  `pwd` varchar(6) NOT NULL,
  `assessor_type` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0=ระบุกลุ่ม, 1=ทั้งหมด',
  `people_dep_id` varchar(255) NOT NULL,
  `budget_id` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `budget` (
  `budget_id` int(11) NOT NULL AUTO_INCREMENT,
  `budget` varchar(4) NOT NULL,
  `startdate` date DEFAULT NULL,
  `enddate` date DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`budget_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ตารางภาคปีงบประมาณ';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `docs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `dt` datetime NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `is_open` tinyint(1) NOT NULL DEFAULT 0,
  `people_dep_id` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `edus` (
  `edu_id` int(11) NOT NULL AUTO_INCREMENT,
  `edu` varchar(64) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `budget_id` int(11) NOT NULL,
  PRIMARY KEY (`edu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ตารางภาคปีการศึกษา';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `items` (
  `item_id` int(11) NOT NULL AUTO_INCREMENT,
  `item` varchar(255) NOT NULL,
  `detail` tinytext DEFAULT NULL,
  `date_limit` date DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `edu_id` int(11) NOT NULL,
  `people_dep_id` int(11) NOT NULL,
  `site_system` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0=ไม่มีระบบ site 1=ระบบ PA 2 = ระบบเงินเดือน',
  PRIMARY KEY (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `parcels` (
  `parcel_id` int(11) NOT NULL AUTO_INCREMENT,
  `parcel` varchar(255) NOT NULL,
  `parcel_number` varchar(255) NOT NULL,
  `detail` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=ใช้งานได้\r\n2=ชำรุด\r\n3=เสื่อม\r\n4=สูญไป\r\n5=ไม่ใช้',
  `price_unit` float(9,2) NOT NULL,
  `price_sum` float(9,2) NOT NULL,
  `money_type_id` tinyint(1) NOT NULL,
  `budget` char(4) DEFAULT NULL,
  `people_dep_id` int(11) NOT NULL,
  PRIMARY KEY (`parcel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `people` (
  `people_id` varchar(13) NOT NULL,
  `people_position_number` varchar(10) DEFAULT NULL,
  `people_name` varchar(100) NOT NULL,
  `people_surname` varchar(100) NOT NULL,
  `people_nickname` varchar(160) NOT NULL,
  `people_birthday` varchar(10) DEFAULT NULL,
  `position_id` int(11) NOT NULL,
  `position2_id` int(11) NOT NULL,
  `people_mobile` varchar(15) NOT NULL,
  `people_email` varchar(250) NOT NULL,
  `type_id` int(11) NOT NULL,
  `typebud_id` int(11) NOT NULL,
  `people_exit` int(11) NOT NULL,
  `ath_pass` varchar(32) NOT NULL,
  `people_lineid` varchar(128) NOT NULL,
  PRIMARY KEY (`people_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `peoples` (
  `people_id` varchar(13) NOT NULL,
  `people_name` varchar(100) NOT NULL,
  `people_surname` varchar(100) NOT NULL,
  `people_pic` varchar(160) NOT NULL,
  `people_nickname` varchar(160) NOT NULL,
  `people_birthday` date NOT NULL,
  `people_user` varchar(32) NOT NULL,
  `people_pass` varchar(32) NOT NULL,
  `people_budget` varchar(10) NOT NULL,
  `sex_id` int(11) NOT NULL,
  `edu_id` int(11) NOT NULL,
  `people_address` varchar(50) NOT NULL,
  `people_startdate` date NOT NULL,
  `people_position_number` varchar(10) NOT NULL,
  `position_id` int(11) NOT NULL,
  `position2_id` int(11) NOT NULL,
  `people_std_id` varchar(10) NOT NULL,
  `province_id` int(11) NOT NULL,
  `amphure_id` int(11) NOT NULL,
  `tumbol_id` int(11) NOT NULL,
  `people_tel` varchar(15) NOT NULL,
  `people_mobile` varchar(15) NOT NULL,
  `people_email` varchar(250) NOT NULL,
  `type_id` int(11) NOT NULL,
  `typebud_id` int(11) NOT NULL,
  `people_exit` int(11) NOT NULL,
  `school_id` varchar(16) NOT NULL,
  `std_id` varchar(15) NOT NULL,
  `sgs_id` varchar(15) NOT NULL,
  `sync_order` int(11) NOT NULL,
  `lastlogin` datetime NOT NULL,
  `mms_counter` int(11) NOT NULL,
  `ath_pass` varchar(32) NOT NULL,
  `usergrp_id` varchar(5) NOT NULL,
  `barcode_disable` int(11) NOT NULL,
  `scan_disable` int(11) NOT NULL DEFAULT 0,
  `deactivate` varchar(1) NOT NULL,
  `people_website` varchar(100) NOT NULL,
  `people_rfid` varchar(32) NOT NULL,
  `linetoken` text NOT NULL,
  `std2018_user` varchar(64) NOT NULL,
  `std2018_pass` varchar(64) NOT NULL,
  `people_lineid` varchar(128) NOT NULL,
  `web_only` int(11) NOT NULL DEFAULT 0,
  `anylocate` int(11) NOT NULL DEFAULT 0,
  `plicense_id` int(11) NOT NULL DEFAULT 0,
  `plicense_file` text NOT NULL,
  `people_endlicense` date NOT NULL,
  `slb_dataorder` int(11) NOT NULL DEFAULT 0,
  `mail_dataorder` int(11) NOT NULL DEFAULT 0,
  `pms_app_connect` int(11) NOT NULL,
  `app_lastlogin` datetime NOT NULL,
  `cov_vaccine_status_id` varchar(5) NOT NULL,
  `cov_infected_status_id` varchar(5) NOT NULL,
  `cov_vaccine_file` varchar(250) NOT NULL,
  `cov_atk_status_id` varchar(5) NOT NULL,
  `people_atk` date NOT NULL,
  `people_dist` varchar(10) NOT NULL,
  `cartype_id1` varchar(3) NOT NULL,
  `cardetail1` varchar(10) NOT NULL,
  `province_id1` varchar(4) NOT NULL,
  `cartype_id2` varchar(3) NOT NULL,
  `cardetail2` varchar(10) NOT NULL,
  `province_id2` varchar(4) NOT NULL,
  `car_brand1` varchar(100) NOT NULL,
  `car_color1` varchar(100) NOT NULL,
  `car_pic11` varchar(64) NOT NULL,
  `car_pic12` varchar(64) NOT NULL,
  `car_pic13` varchar(64) NOT NULL,
  `car_pic14` varchar(64) NOT NULL,
  `car_brand2` varchar(100) NOT NULL,
  `car_color2` varchar(100) NOT NULL,
  `car_pic21` varchar(64) NOT NULL,
  `car_pic22` varchar(64) NOT NULL,
  `car_pic23` varchar(64) NOT NULL,
  `car_pic24` varchar(64) NOT NULL,
  `pdpa_status` int(11) NOT NULL DEFAULT 0,
  `m_regis` int(11) NOT NULL,
  `m_regis_id` varchar(64) NOT NULL,
  `stagov_name_namecard` text NOT NULL,
  `dep_name_namecard` text NOT NULL,
  `cartype_id3` varchar(3) NOT NULL,
  `cardetail3` varchar(10) NOT NULL,
  `province_id3` varchar(4) NOT NULL,
  `cartype_id4` varchar(3) NOT NULL,
  `cardetail4` varchar(10) NOT NULL,
  `province_id4` varchar(4) NOT NULL,
  `car_brand3` varchar(100) NOT NULL,
  `car_color3` varchar(100) NOT NULL,
  `car_pic31` varchar(64) NOT NULL,
  `car_pic32` varchar(64) NOT NULL,
  `car_pic33` varchar(64) NOT NULL,
  `car_pic34` varchar(64) NOT NULL,
  `car_brand4` varchar(100) NOT NULL,
  `car_color4` varchar(100) NOT NULL,
  `car_pic41` varchar(64) NOT NULL,
  `car_pic42` varchar(64) NOT NULL,
  `car_pic43` varchar(64) NOT NULL,
  `car_pic44` varchar(64) NOT NULL,
  `people_scout_rs13` int(11) NOT NULL DEFAULT 0,
  `people_scout_rs13_detail` text NOT NULL,
  `people_scout_rs13_aff` text NOT NULL,
  `people_scout_rs13_number` varchar(20) NOT NULL,
  `people_scout_rs19` int(11) NOT NULL DEFAULT 0,
  `people_scout_rs19_detail` varchar(32) NOT NULL,
  `plicense_type_id` int(11) NOT NULL DEFAULT 0,
  `plicense_number` varchar(64) NOT NULL,
  `plicense_startdate` date NOT NULL,
  `people_name_en` varchar(200) NOT NULL,
  `people_surname_en` varchar(200) NOT NULL,
  `sign1` int(11) NOT NULL,
  `sign2` int(11) NOT NULL,
  `sign3` int(11) NOT NULL,
  `sign4` int(11) NOT NULL,
  `sign5` int(11) NOT NULL,
  `sign6` int(11) NOT NULL,
  `sign7` int(11) NOT NULL,
  `sign8` int(11) NOT NULL,
  `sign9` int(11) NOT NULL,
  `people_id_update` varchar(16) NOT NULL,
  PRIMARY KEY (`people_id`,`school_id`)
) ENGINE=MyISAM DEFAULT CHARSET=tis620 COLLATE=tis620_thai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `people_dep` (
  `people_dep_id` int(11) NOT NULL,
  `people_depgroup_id` int(11) NOT NULL,
  `people_dep_name` varchar(200) NOT NULL,
  `people_dep_show` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`people_dep_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `people_dep2` (
  `people_dep_id` int(11) NOT NULL,
  `people_depgroup_id` int(11) NOT NULL,
  `people_dep_name` varchar(200) NOT NULL,
  `people_dep_show` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`people_dep_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `people_depgroup` (
  `people_depgroup_id` int(11) NOT NULL,
  `people_depgroup_name` varchar(50) NOT NULL,
  PRIMARY KEY (`people_depgroup_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `people_item` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `edu_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `people_id` varchar(13) NOT NULL,
  `title` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  `dt` datetime NOT NULL DEFAULT current_timestamp(),
  `step` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=เข้าสู่ระบบ, 2=ตรวจสอบแล้ว',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `people_late` (
  `people_id` varchar(13) NOT NULL,
  `rar_id` int(11) NOT NULL,
  `people_late_id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` varchar(16) NOT NULL,
  `startdate` date NOT NULL,
  `enddate` date NOT NULL,
  `sumdays` float NOT NULL,
  `detail1` mediumtext NOT NULL,
  `detail2` mediumtext NOT NULL,
  PRIMARY KEY (`people_late_id`,`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `people_pro` (
  `people_id` varchar(13) NOT NULL DEFAULT '0',
  `people_stagov_id` int(11) NOT NULL DEFAULT 0,
  `people_dep_id` int(11) NOT NULL DEFAULT 0,
  `school_id` varchar(16) NOT NULL,
  `people_id_update` varchar(16) NOT NULL,
  PRIMARY KEY (`people_id`,`people_stagov_id`,`people_dep_id`,`school_id`)
) ENGINE=MyISAM DEFAULT CHARSET=tis620 COLLATE=tis620_thai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `people_stagov` (
  `people_stagov_id` int(11) NOT NULL,
  `people_stagov_name` varchar(200) NOT NULL,
  `people_depgroup_id` int(11) NOT NULL,
  `people_stagov_show` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`people_stagov_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `people_system` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `people_id` varchar(13) NOT NULL DEFAULT '0',
  `people_dep_id` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `people_id` (`people_id`,`people_dep_id`),
  UNIQUE KEY `people_id_2` (`people_id`,`people_dep_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `position` (
  `position_id` int(11) NOT NULL,
  `position_name` varchar(50) NOT NULL,
  PRIMARY KEY (`position_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `position2` (
  `position2_id` int(11) NOT NULL,
  `position2_name` varchar(50) NOT NULL,
  PRIMARY KEY (`position2_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `p_budget_type` (
  `budget_type_id` tinyint(4) NOT NULL,
  `budget_type` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`budget_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ประเภทรายจ่าย';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `p_karuphan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `karuphan` varchar(255) NOT NULL,
  `money` float(10,2) NOT NULL DEFAULT 0.00,
  `money_approve` float(10,2) NOT NULL DEFAULT 0.00,
  `money_use` float(10,2) NOT NULL DEFAULT 0.00,
  `people_dep_id` int(11) NOT NULL,
  `budget_id` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ครุภัณฑ์';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `p_money_type` (
  `money_type_id` tinyint(4) NOT NULL,
  `money_type` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`money_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ประเภทเงินรับ';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `p_project` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project` varchar(255) NOT NULL,
  `money` float(10,2) NOT NULL DEFAULT 0.00,
  `money_use` float(10,2) NOT NULL DEFAULT 0.00,
  `people_dep_id` int(11) NOT NULL,
  `budget_id` int(11) NOT NULL,
  `project_type_id` tinyint(4) NOT NULL,
  `project_relative_id` tinyint(4) NOT NULL,
  `budget_type_id` tinyint(4) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0=เข้าสู่ระบบ\r\n1=ได้รับการอนุมัติ\r\n2=ดำเนินการแล้วเสร็จ\r\n3=รายงานผลเรียบร้อย\r\n4=ไม่ได้ดำเนินงานตามโครงการ',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='โครงการ';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `p_project_relative` (
  `project_relative_id` tinyint(4) NOT NULL,
  `project_relative` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`project_relative_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ความสอดคล้อง';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `p_project_type` (
  `project_type_id` tinyint(4) NOT NULL,
  `project_type` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`project_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ลักษณะโครงการ';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `rar` (
  `rar_id` int(11) NOT NULL AUTO_INCREMENT,
  `rar_name` varchar(100) NOT NULL,
  PRIMARY KEY (`rar_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `research` (
  `r_id` int(11) NOT NULL AUTO_INCREMENT,
  `edu` varchar(4) NOT NULL,
  `level` tinyint(1) NOT NULL COMMENT '2=ปวช., 3=ปวส., 4=ป.ตรี',
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `advisor` varchar(255) NOT NULL,
  `abstract` text DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `people_dep_id` int(11) NOT NULL,
  PRIMARY KEY (`r_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `systems` (
  `people_dep_id` int(11) NOT NULL,
  `people_dep_name` varchar(200) NOT NULL,
  `has_item` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`people_dep_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ตารางระบบ';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `type` (
  `type_id` int(11) NOT NULL,
  `type_name` varchar(75) NOT NULL,
  PRIMARY KEY (`type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE IF NOT EXISTS `typebud` (
  `typebud_id` int(11) NOT NULL,
  `typebud_name` varchar(100) NOT NULL,
  PRIMARY KEY (`typebud_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
SET FOREIGN_KEY_CHECKS=1;
