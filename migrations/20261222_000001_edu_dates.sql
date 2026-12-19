-- วันเริ่ม/สิ้นสุดของภาคเรียน (ใช้เป็นช่วงวันที่เริ่มต้นของตัวกรอง เช่น หน้าวันขาดลา)
-- ว่างได้: ระบบประมาณจากชื่อภาคเรียน (1 = 16 พ.ค.–31 ต.ค., 2 = 1 พ.ย.–15 มี.ค., 3/S = 16 มี.ค.–15 พ.ค.)

-- @up
ALTER TABLE `edus`
  ADD COLUMN IF NOT EXISTS `startdate` date DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `enddate` date DEFAULT NULL;

-- @down
ALTER TABLE `edus`
  DROP COLUMN IF EXISTS `startdate`,
  DROP COLUMN IF EXISTS `enddate`;
