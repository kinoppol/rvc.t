<?php
/**
 * การเชื่อมต่อฐานข้อมูลหลัก (teacher)
 * ค่าการเชื่อมต่ออ่านจาก config.php ที่ install.php สร้างให้ (ไม่เก็บรหัสผ่านไว้ในโค้ด)
 */
class Database
{
	private static $link = null;
	private static $config = null;

	/** อ่าน config.php (คืน null ถ้ายังไม่ได้ติดตั้ง) */
	static function config(): ?array
	{
		if (self::$config === null) {
			$file = dirname(__DIR__) . "/config.php";
			self::$config = is_file($file) ? (include $file) : [];
		}
		return self::$config ?: null;
	}

	/** เขียน config.php แบบ atomic (tmp + rename) แล้วล้างค่าที่จำไว้ */
	/** เวลาของระบบ: Asia/Bangkok (UTC+7 ไม่มี DST) ใช้ทั้ง PHP และ MariaDB */
	const TIME_ZONE = "Asia/Bangkok";
	const DB_TIME_ZONE = "+07:00";

	/** ให้ NOW()/CURRENT_TIMESTAMP ของ MariaDB เป็นเวลาไทย แม้เซิร์ฟเวอร์ฐานข้อมูลตั้งเป็น UTC */
	static function applyTimeZone(mysqli $link): void
	{
		try {
			$link->query("SET time_zone = '" . self::DB_TIME_ZONE . "'");
		} catch (Throwable $e) {
			error_log("DB set time_zone failed: " . $e->getMessage());
		}
	}

	static function writeConfig(array $cfg): bool
	{
		$file = dirname(__DIR__) . "/config.php";
		$php = "<?php\n// สร้างโดย teacher@RVC เมื่อ " . date("Y-m-d H:i:s") . "\n// ห้ามเผยแพร่หรือ commit ไฟล์นี้ (อยู่ใน .gitignore)\nreturn " . var_export($cfg, true) . ";\n";
		$tmp = $file . ".tmp";
		if (@file_put_contents($tmp, $php, LOCK_EX) === false) return false;
		@chmod($tmp, 0640);
		if (!@rename($tmp, $file)) return false;
		if (function_exists("opcache_invalidate")) @opcache_invalidate($file, true);
		self::$config = $cfg;
		return true;
	}

	static function connect()
	{
		if (self::$link instanceof mysqli) {
			return self::$link;
		}
		$cfg = self::config();
		if (!$cfg || empty($cfg["db"])) {
			self::notInstalled();
		}
		$c = $cfg["db"];
		mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
		try {
			$link = new mysqli($c["host"], $c["user"], $c["pwd"], $c["name"], (int)($c["port"] ?? 3306));
		} catch (mysqli_sql_exception $e) {
			error_log("DB connect failure: " . $e->getMessage());
			http_response_code(500);
			die("@@ Connect failure");
		}
		$link->set_charset("utf8mb4");
		self::applyTimeZone($link);
		self::$link = $link;
		return $link;
	}

	/**
	 * รัน SQL แบบ prepared statement
	 * - ไม่มีพารามิเตอร์: ใช้ query() ตามเดิม
	 * - มีพารามิเตอร์: แทน ? ตามลำดับ ผูกค่าเป็นข้อความ (MySQL แปลงชนิดให้เอง)
	 * คืน mysqli_result สำหรับ SELECT หรือ true/false สำหรับคำสั่งอื่น
	 */
	static function run(mysqli $link, string $sql, array $params = [])
	{
		if (!$params) {
			return $link->query($sql);
		}
		$stmt = $link->prepare($sql);
		$values = [];
		foreach ($params as $p) {
			if (is_bool($p)) $p = (int)$p;
			$values[] = $p === null ? null : (string)$p;
		}
		$stmt->bind_param(str_repeat("s", count($values)), ...$values);
		$ok = $stmt->execute();
		$result = $stmt->get_result();
		return $result !== false ? $result : $ok;
	}

	/** สร้างรายการตัวเลขสำหรับ IN (...) อย่างปลอดภัย: รับ array หรือข้อความคั่นด้วย , */
	static function intList($values): string
	{
		if (!is_array($values)) {
			$values = explode(",", (string)$values);
		}
		$ints = [];
		foreach ($values as $v) {
			$v = trim((string)$v);
			if ($v !== "" && preg_match('/^-?\d+$/', $v)) $ints[] = (int)$v;
		}
		return $ints ? implode(",", $ints) : "NULL";
	}

	/** สร้าง ?,?,? สำหรับ IN (...) ที่เป็นข้อความ */
	static function placeholders(int $n): string
	{
		return $n > 0 ? implode(",", array_fill(0, $n, "?")) : "NULL";
	}

	private static function notInstalled()
	{
		if (PHP_SAPI !== "cli" && !headers_sent()) {
			$base = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/")), "/");
			// หาตำแหน่ง install.php จากโฟลเดอร์รากของแอป
			$root = str_replace("\\", "/", dirname(__DIR__));
			$doc = str_replace("\\", "/", realpath($_SERVER["DOCUMENT_ROOT"] ?? "") ?: "");
			$url = ($doc && str_starts_with($root, $doc)) ? substr($root, strlen($doc)) . "/install.php" : $base . "/install.php";
			header("Location: " . $url);
		}
		die("ระบบยังไม่ได้ติดตั้ง กรุณาเปิด install.php");
	}
}
