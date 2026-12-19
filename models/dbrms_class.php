<?php
/**
 * การเชื่อมต่อฐานข้อมูล RMS (rms2012)
 * ค่าการเชื่อมต่ออ่านจาก config.php ส่วน "rms" — จะถูกแทนด้วยวิธีเชื่อมต่อใหม่ที่ผู้พัฒนา RMS กำหนด
 */
class Dbrms
{
	private static $link = null;

	static function connect()
	{
		if (self::$link instanceof mysqli) {
			return self::$link;
		}
		$cfg = Database::config();
		$c = $cfg["rms"] ?? null;
		if (!$c || empty($c["host"])) {
			http_response_code(503);
			die(json_encode(["success" => false, "message" => "ยังไม่ได้ตั้งค่าการเชื่อมต่อ RMS"]));
		}
		mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
		try {
			$link = new mysqli($c["host"], $c["user"], $c["pwd"], $c["name"], (int)($c["port"] ?? 3306));
		} catch (mysqli_sql_exception $e) {
			error_log("RMS connect failure: " . $e->getMessage());
			http_response_code(503);
			die(json_encode(["success" => false, "message" => "เชื่อมต่อ RMS ไม่ได้"]));
		}
		$link->set_charset("utf8mb4");
		Database::applyTimeZone($link);
		self::$link = $link;
		return $link;
	}
}
