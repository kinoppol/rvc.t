<?php
// เริ่มเข้าสู่ระบบผ่าน RVC-ONE — ใช้ URL นี้กรอกในช่อง "URL เริ่ม SSO ของแอป" ที่ RVC-ONE ด้วย
require __DIR__ . "/common.php";

if (!RvcOne::ssoAvailable()) {
  oa_page(503, "ยังไม่ได้เปิดใช้การเข้าสู่ระบบผ่าน RVC-ONE", "ผู้ดูแลระบบยังไม่ได้ตั้งค่าการเชื่อมต่อ RVC-ONE\nกรุณาเข้าสู่ระบบด้วยเลขประจำตัวประชาชนและรหัสผ่านตามเดิม");
}
$state = bin2hex(random_bytes(24));
$_SESSION["oa_state"] = $state;
oa_set_state_cookie($state);
header("Cache-Control: no-store");
header("Location: " . RvcOne::authorizeUrl($state));
exit;
