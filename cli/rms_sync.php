<?php
/**
 * ดึงข้อมูลบุคลากรจาก RMS ผ่าน RVC-ONE — ใช้จาก cron / บรรทัดคำสั่งเท่านั้น
 *   php cli/rms_sync.php          ดึงเฉพาะที่เปลี่ยนตั้งแต่รอบก่อน (รอบแรกดึงทั้งหมด)
 *   php cli/rms_sync.php --full   ดึงทั้งหมดใหม่ (ผู้ที่ไม่อยู่ในรายชื่อ RMS แล้วจะถูกตั้งเป็นพ้นสภาพ)
 * exit code: 0 = สำเร็จ, 1 = ล้มเหลวบางส่วน (resource ที่ล้มเหลว since ไม่ขยับ)
 */
if (PHP_SAPI !== "cli") {
  http_response_code(404);
  exit;
}
$_SERVER["SCRIPT_FILENAME"] = __FILE__;
require dirname(__DIR__) . "/auto_load.php";

$st = (new RmsSync())->run(in_array("--full", $argv, true), "cli");
echo ($st["ok"] ? "OK" : "FAIL") . " " . $st["mode"] . ($st["error"] ? " error=" . $st["error"] : "") . "\n";
foreach ($st["resources"] as $res => $r) {
  $n = array_filter($r, fn($v) => is_int($v));
  echo "  $res: {$r["status"]}" . ($n ? " " . http_build_query($n, "", " ") : "") . (isset($r["error"]) ? " — " . $r["error"] : "") . "\n";
}
exit($st["ok"] ? 0 : 1);
