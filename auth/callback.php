<?php
// Callback ของ RVC-ONE (redirect_uri) — IdP POST token_id, token_key, state มาที่นี่
require __DIR__ . "/common.php";
header("Cache-Control: no-store");

// ผู้ใช้กดไม่อนุญาต / ยกเลิก
if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
  $err = (string)($_GET["error"] ?? "");
  unset($_SESSION["oa_state"]);
  oa_set_state_cookie("");
  if ($err === "access_denied") {
    oa_page(200, "ยกเลิกการเข้าสู่ระบบแล้ว", "คุณไม่ได้อนุญาตให้ teacher@RVC เข้าถึงข้อมูลบัญชี RVC-ONE\nหากต้องการใช้งาน กดเข้าสู่ระบบอีกครั้งแล้วเลือกอนุญาต", "fa-circle-info", "cyan");
  }
  oa_page(400, "คำขอไม่ถูกต้อง", "หน้านี้ใช้รับผลการเข้าสู่ระบบจาก RVC-ONE เท่านั้น");
}

if (!RvcOne::ssoAvailable()) {
  oa_page(503, "ยังไม่ได้เปิดใช้การเข้าสู่ระบบผ่าน RVC-ONE", "กรุณาติดต่อผู้ดูแลระบบ");
}

// ---- ตรวจ state (กัน CSRF)
$posted = (string)($_POST["state"] ?? "");
$expected = (string)($_SESSION["oa_state"] ?? ($_COOKIE[OA_STATE_COOKIE] ?? ""));
unset($_SESSION["oa_state"]);
oa_set_state_cookie("");
if ($expected !== "") {
  if ($posted === "" || !hash_equals($expected, $posted)) {
    oa_page(400, "การเข้าสู่ระบบไม่ถูกต้อง", "ข้อมูลยืนยันการเข้าสู่ระบบไม่ตรงกัน (state) กรุณาเริ่มเข้าสู่ระบบใหม่");
  }
} elseif ($posted !== "") {
  // มี state มาแต่เราไม่มีค่าที่เก็บไว้ (หมดเวลา/ปิดเบราว์เซอร์ระหว่างทาง)
  oa_page(400, "หมดเวลาการเข้าสู่ระบบ", "กรุณาเริ่มเข้าสู่ระบบใหม่อีกครั้ง");
}
// $expected === "" และ $posted === "" = ผู้ใช้กดเปิดจากหน้า Workspace ของ RVC-ONE (IdP-initiated) — ตรวจโทเคนด้านล่างเป็นด่านจริง

// ---- ตรวจโทเคนกับ RVC-ONE ฝั่ง server เสมอ
$tokenId = (string)($_POST["token_id"] ?? "");
$tokenKey = (string)($_POST["token_key"] ?? "");
if (!preg_match('/^\d{1,12}_\d{9,12}$/', $tokenId) || !preg_match('/^[0-9a-fA-F]{64}$/', $tokenKey)) {
  oa_page(400, "ข้อมูลการเข้าสู่ระบบไม่ถูกต้อง", "กรุณาเริ่มเข้าสู่ระบบใหม่อีกครั้ง");
}
$v = RvcOne::verifyToken($tokenId, $tokenKey);
if (!$v["valid"]) {
  $why = $v["error"];
  AppAdmin::audit("sso_login", "fail", ["reason" => $why]);
  if ($why === "unavailable") {
    oa_page(401, "ติดต่อระบบ RVC-ONE ไม่ได้", "ไม่สามารถตรวจสอบการเข้าสู่ระบบได้ในขณะนี้ กรุณาลองใหม่ภายหลัง\nหรือเข้าสู่ระบบด้วยเลขประจำตัวประชาชนและรหัสผ่าน");
  }
  if ($why === "invalid_client") {
    oa_page(401, "การตั้งค่าการเชื่อมต่อไม่ถูกต้อง", "teacher@RVC ยืนยันตัวกับ RVC-ONE ไม่ผ่าน กรุณาแจ้งผู้ดูแลระบบ");
  }
  oa_page(401, "การเข้าสู่ระบบหมดอายุหรือไม่ถูกต้อง", "กรุณาเริ่มเข้าสู่ระบบใหม่อีกครั้ง");
}

// ---- จับคู่ผู้ใช้ RVC-ONE กับบุคลากรในระบบ
$u = $v["user"];
$sync = new OaSync();
try {
  $sync->upsertUser($u);
} catch (Throwable $e) {
  error_log("oa upsert on sso failed: " . $e->getMessage());
}
$link = Database::connect();
$oa = Database::run($link, "SELECT * FROM oa_users WHERE oa_user_id = ?", [(int)$u["id"]])->fetch_assoc();
$name = trim(($u["first_name"] ?? "") . " " . ($u["last_name"] ?? ""));
if (!$oa || $oa["status"] === "suspended") {
  AppAdmin::audit("sso_login", "fail", ["oa_user_id" => (int)$u["id"], "reason" => "suspended"]);
  oa_page(403, "บัญชีถูกระงับ", "บัญชี RVC-ONE ของคุณถูกระงับการใช้งาน");
}
if ($oa["user_type"] !== "staff") {
  AppAdmin::audit("sso_login", "fail", ["oa_user_id" => (int)$u["id"], "reason" => "not_staff"]);
  oa_page(403, "ระบบนี้สำหรับครูและบุคลากร", "teacher@RVC เปิดให้ใช้งานเฉพาะครูและบุคลากรของวิทยาลัย");
}
$row = $oa["people_id"] ? (new People())->find_for_login($oa["people_id"])->fetch_object() : null;
if (!$row) {
  AppAdmin::audit("sso_login", "fail", ["oa_user_id" => (int)$u["id"], "reason" => "no_people"]);
  oa_page(403, "ไม่พบข้อมูลของคุณใน teacher@RVC",
    "บัญชี RVC-ONE ($name) ยังไม่ได้เชื่อมกับข้อมูลบุคลากรในระบบ หรือบัญชีถูกปิดใช้งาน\nกรุณาแจ้งผู้ดูแลระบบพร้อมรหัสผู้ใช้ RVC-ONE: " . (int)$u["id"]);
}

// ---- สร้าง session ของระบบนี้
foreach (array_keys($_SESSION) as $k) {
  if (!in_array($k, ["csrf_token", "sess_edu_id", "sess_edu", "sess_budget_id", "sess_budget"], true)) unset($_SESSION[$k]);
}
Security::onLogin();
People::beginSession($row);
$_SESSION["sess_sso"] = "rvcone";
$_SESSION["oa_user_id"] = (int)$u["id"];
Database::run($link, "UPDATE oa_users SET last_login_at = NOW() WHERE oa_user_id = ?", [(int)$u["id"]]);
AppAdmin::audit("sso_login", "ok", ["oa_user_id" => (int)$u["id"], "people_id" => $row->people_id]);
header("Location: " . oa_base());
exit;
