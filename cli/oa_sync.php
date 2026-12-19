<?php
/**
 * ซิงค์รายชื่อผู้ใช้จาก RVC-ONE — ใช้จาก cron / บรรทัดคำสั่งเท่านั้น
 *   php cli/oa_sync.php          ซิงค์เฉพาะที่เปลี่ยนตั้งแต่รอบก่อน (รอบแรกดึงทั้งหมด)
 *   php cli/oa_sync.php --full   ซิงค์ทั้งหมดใหม่
 * exit code: 0 = สำเร็จ, 1 = ล้มเหลว (since ไม่ขยับ)
 */
if (PHP_SAPI !== "cli") {
  http_response_code(404);
  exit;
}
$_SERVER["SCRIPT_FILENAME"] = __FILE__;
require dirname(__DIR__) . "/auto_load.php";

$full = in_array("--full", $argv, true);
$st = (new OaSync())->run($full, "cli");
printf("%s %s: pages=%d received=%d inserted=%d updated=%d suspended=%d reactivated=%d linked=%d%s\n",
  $st["ok"] ? "OK" : "FAIL", $st["mode"], $st["pages"], $st["received"], $st["inserted"], $st["updated"],
  $st["suspended"], $st["reactivated"], $st["linked"],
  $st["ok"] ? " next_since=" . $st["server_time"] : " error=" . $st["error"]);
exit($st["ok"] ? 0 : 1);
