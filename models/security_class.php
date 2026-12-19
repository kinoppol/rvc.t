<?php
/**
 * ความปลอดภัยส่วนกลาง: session, CSRF, ตรวจสิทธิ์การเรียก controllers, จำกัดการเดารหัสผ่าน
 * ถูกเรียกจาก auto_load.php ทุกคำขอ
 */
class Security
{
  /** action ที่เปิดให้เรียกได้โดยไม่ต้องเข้าสู่ระบบ [controller => [flag, ...]] */
  const PUBLIC_FLAGS = [
    "acting_controller" => ["get", "get_limit"],
    "doc_controller" => ["get"],
    "people_controller" => ["login"],
    "personnel_controller" => ["login"],
    "rms_controller" => ["login"],
    "assessor_controller" => ["login"],
  ];

  /** action เข้าสู่ระบบ (จำกัดจำนวนครั้งที่ผิด) */
  const LOGIN_FLAGS = ["login"];

  /** controller ที่ครูและบุคลากรใช้ลงชื่อเข้าใช้ด้วยรหัสผ่าน (ปิดในโหมด "RVC-ONE เท่านั้น") */
  const STAFF_PASSWORD_LOGIN = ["people_controller", "personnel_controller", "rms_controller"];

  /** action ที่เปลี่ยนแปลงข้อมูล: ต้องมี CSRF token */
  const WRITE_FLAGS = ["save", "delete", "chStatus", "toggle", "ch_stepUp", "ch_stepDown",
    "importPeople", "importPeoplePro", "importStudentGroup", "saveBackup"];

  /** controller ที่การเปลี่ยนแปลงข้อมูลทำได้เฉพาะผู้ดูแล (sess_admin) */
  const ADMIN_WRITE_CONTROLLERS = ["acting_controller", "assessor_controller", "budget_controller",
    "doc_controller", "edu_controller", "info_controller", "item_controller", "karuphan_controller",
    "parcel_controller", "people_system_controller", "personnel_system_controller", "plan_controller",
    "project_controller", "research_controller", "system_controller", "rms_controller"];

  /** action ที่ต้องเป็นผู้ประเมิน/ผู้บริหาร/ผู้ดูแล */
  const REVIEWER_FLAGS = ["ch_stepUp", "ch_stepDown"];

  const MAX_LOGIN_FAILS = 10;      // ต่อชื่อผู้ใช้ ต่อ 15 นาที
  const MAX_LOGIN_FAILS_IP = 60;   // ต่อ IP ต่อ 15 นาที (วิทยาลัยใช้ IP ขาออกร่วมกัน)
  const LOGIN_WINDOW = 900;

  static function startSession(): void
  {
    if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === "cli") return;
    $secure = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
      || (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https");
    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");
    session_set_cookie_params([
      "lifetime" => 0,
      "path" => "/",
      "secure" => $secure,
      "httponly" => true,
      "samesite" => "Lax",
    ]);
    session_start();
    Role::upgradeSession();
    Impersonate::enforceTimeout();
    if (!empty($_SESSION["sess_app_admin"])) AppAdmin::revalidateStaffAdmin();
  }

  static function sendHeaders(): void
  {
    if (headers_sent()) return;
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
    header("Referrer-Policy: same-origin");
  }

  // ---------------------------------------------------------------- CSRF
  static function csrfToken(): string
  {
    if (empty($_SESSION["_csrf"])) {
      $_SESSION["_csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["_csrf"];
  }

  static function csrfValid(): bool
  {
    $sent = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? ($_POST["_csrf"] ?? "");
    return is_string($sent) && !empty($_SESSION["_csrf"]) && hash_equals($_SESSION["_csrf"], $sent);
  }

  static function csrfField(): string
  {
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::csrfToken()) . '">';
  }

  // ---------------------------------------------------------------- roles
  static function loggedIn(): bool
  {
    return !empty($_SESSION["logged_in"]);
  }

  static function isAdmin(): bool
  {
    return self::loggedIn() && (!empty($_SESSION["sess_admin"]) || !empty($_SESSION["sess_app_admin"]));
  }

  static function isAppAdmin(): bool
  {
    return self::loggedIn() && !empty($_SESSION["sess_app_admin"]);
  }

  static function isReviewer(): bool
  {
    return self::isAdmin() || !empty($_SESSION["sess_boss"]) || !empty($_SESSION["sess_assessor_type"]);
  }

  /** เรียกหลังเข้าสู่ระบบสำเร็จ: เปลี่ยน session id กัน session fixation */
  static function onLogin(): void
  {
    session_regenerate_id(true);
  }

  // ---------------------------------------------------------------- controller guard
  static function deny(int $code, string $message, array $extra = []): void
  {
    http_response_code($code);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["success" => false, "message" => $message] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
  }

  /** ตรวจสิทธิ์ก่อนเข้า controllers/*.php */
  static function guardController(): void
  {
    $script = str_replace("\\", "/", realpath($_SERVER["SCRIPT_FILENAME"] ?? "") ?: "");
    $dir = str_replace("\\", "/", dirname(__DIR__) . "/controllers");
    if ($script === "" || dirname($script) !== $dir) return;

    $controller = basename($script, ".php");
    $flag = (string)($_GET["flag"] ?? "get");
    if ($flag === "") $flag = "get";

    $public = in_array($flag, self::PUBLIC_FLAGS[$controller] ?? [], true);

    if (in_array($flag, self::LOGIN_FLAGS, true) && $public) {
      if (in_array($controller, self::STAFF_PASSWORD_LOGIN, true) && !RvcOne::passwordLoginAllowed()) {
        self::deny(403, "ระบบเปิดให้ลงชื่อเข้าใช้ผ่าน RVC-ONE เท่านั้น", ["sso_only" => true]);
      }
      self::throttleLogin($controller);
      return;
    }
    if (!$public && !self::loggedIn()) {
      self::deny(401, "กรุณาเข้าสู่ระบบ");
    }
    $isWrite = in_array($flag, self::WRITE_FLAGS, true) || $_SERVER["REQUEST_METHOD"] === "POST";
    if ($isWrite && !self::csrfValid()) {
      self::deny(403, "หน้าเว็บหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่", ["csrf" => true]);
    }
    if (in_array($flag, self::WRITE_FLAGS, true) && in_array($controller, self::ADMIN_WRITE_CONTROLLERS, true) && !self::isAdmin()) {
      self::deny(403, "ไม่มีสิทธิ์ดำเนินการ");
    }
    if (in_array($flag, self::REVIEWER_FLAGS, true) && !self::isReviewer()) {
      self::deny(403, "ไม่มีสิทธิ์ดำเนินการ");
    }
  }

  // ---------------------------------------------------------------- login throttle
  private static function throttleDir(): string
  {
    $d = dirname(__DIR__) . "/logs/throttle";
    if (!is_dir($d)) @mkdir($d, 0770, true);
    return $d;
  }

  private static function throttleRead(string $key): array
  {
    $f = self::throttleDir() . "/" . hash("sha256", $key) . ".json";
    $now = time();
    $list = is_file($f) ? (json_decode((string)@file_get_contents($f), true) ?: []) : [];
    return array_values(array_filter($list, fn($t) => $t > $now - self::LOGIN_WINDOW));
  }

  private static function throttleAdd(string $key): void
  {
    $list = self::throttleRead($key);
    $list[] = time();
    @file_put_contents(self::throttleDir() . "/" . hash("sha256", $key) . ".json", json_encode($list), LOCK_EX);
  }

  /**
   * IP ของผู้ใช้จริง: เครื่องนี้อยู่หลัง Cloudflare Tunnel (cloudflared ส่งต่อมาจาก IP ภายใน)
   * เชื่อ header CF-Connecting-IP / X-Forwarded-For เฉพาะเมื่อคำขอมาจาก proxy ที่ไว้ใจได้ —
   * ค่าเริ่มต้น: loopback และ IP ภายใน (10/8, 172.16/12, 192.168/16, fc00::/7)
   * กำหนดเองได้ใน config.php: "trusted_proxies" => ["192.168.100.1", "10.0.0.0/8"]
   */
  static function clientIp(): string
  {
    static $ip = null;
    if ($ip !== null) return $ip;
    $remote = (string)($_SERVER["REMOTE_ADDR"] ?? "0.0.0.0");
    $ip = $remote;
    if (!self::trustedProxy($remote)) return $ip;
    $cf = trim((string)($_SERVER["HTTP_CF_CONNECTING_IP"] ?? ""));
    if ($cf !== "" && filter_var($cf, FILTER_VALIDATE_IP)) return $ip = $cf;
    // X-Forwarded-For: ไล่จากขวา ข้าม proxy ที่ไว้ใจได้ ตัวแรกที่ไม่ใช่ proxy คือผู้ใช้
    $xff = array_reverse(array_map("trim", explode(",", (string)($_SERVER["HTTP_X_FORWARDED_FOR"] ?? ""))));
    foreach ($xff as $h) {
      if (!filter_var($h, FILTER_VALIDATE_IP)) break;
      $ip = $h;
      if (!self::trustedProxy($h)) break;
    }
    return $ip;
  }

  private static function trustedProxy(string $ip): bool
  {
    $list = (Database::config() ?? [])["trusted_proxies"] ?? null;
    if (!is_array($list)) {
      // ค่าเริ่มต้น: loopback หรือ IP ภายใน
      return filter_var($ip, FILTER_VALIDATE_IP) !== false
        && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
    foreach ($list as $cidr) if (self::ipInCidr($ip, (string)$cidr)) return true;
    return false;
  }

  private static function ipInCidr(string $ip, string $cidr): bool
  {
    [$net, $bits] = array_pad(explode("/", $cidr, 2), 2, null);
    $a = @inet_pton($ip);
    $b = @inet_pton($net);
    if ($a === false || $b === false || strlen($a) !== strlen($b)) return false;
    $bits = $bits === null ? strlen($a) * 8 : (int)$bits;
    $bytes = intdiv($bits, 8);
    if (substr($a, 0, $bytes) !== substr($b, 0, $bytes)) return false;
    $rem = $bits % 8;
    if ($rem === 0) return true;
    $mask = chr((0xFF << (8 - $rem)) & 0xFF);
    return (($a[$bytes] & $mask) === ($b[$bytes] & $mask));
  }

  /** ตรวจ/บันทึกจำนวนครั้งที่เข้าสู่ระบบผิด ใช้ได้ทั้ง controller และหน้า admin */
  static function loginBlocked(string $scope, string $user): bool
  {
    return count(self::throttleRead("u|$scope|" . mb_strtolower($user))) >= self::MAX_LOGIN_FAILS
      || count(self::throttleRead("ip|" . self::clientIp())) >= self::MAX_LOGIN_FAILS_IP;
  }

  static function loginFailed(string $scope, string $user): void
  {
    self::throttleAdd("u|$scope|" . mb_strtolower($user));
    self::throttleAdd("ip|" . self::clientIp());
  }

  private static function throttleLogin(string $controller): void
  {
    $user = (string)($_POST["user"] ?? $_POST["pwd"] ?? $_POST["pass"] ?? "");
    if ($controller === "assessor_controller") $user = "assessor"; // ผู้ประเมินใช้รหัสอย่างเดียว
    if (self::loginBlocked($controller, $user)) {
      self::deny(429, "เข้าสู่ระบบผิดหลายครั้งเกินไป กรุณารอ 15 นาที");
    }
    $before = session_id();
    // ตรวจผลหลัง controller ทำงานเสร็จ
    register_shutdown_function(function () use ($controller, $user, $before) {
      $out = ob_get_level() > 0 ? (string)ob_get_contents() : "";
      $ok = !empty($_SESSION["logged_in"]) && strpos($out, '"success":true') !== false;
      if ($ok) {
        if (session_id() === $before) self::onLogin();
      } else {
        self::loginFailed($controller, $user);
      }
    });
  }

  // ---------------------------------------------------------------- uploads
  const UPLOAD_EXT = ["pdf", "doc", "docx", "xls", "xlsx", "ppt", "pptx", "jpg", "jpeg", "png", "gif", "zip", "txt", "csv"];

  /** ย้ายไฟล์อัปโหลดอย่างปลอดภัย คืนชื่อไฟล์ใหม่ หรือ null ถ้าไม่ผ่าน */
  static function storeUpload(array $file, string $dir): ?string
  {
    if (($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file["tmp_name"])) return null;
    $ext = strtolower(pathinfo((string)$file["name"], PATHINFO_EXTENSION));
    if (!in_array($ext, self::UPLOAD_EXT, true)) return null;
    if ($file["size"] > 20 * 1024 * 1024) return null;
    $name = "file-" . bin2hex(random_bytes(8)) . "." . $ext;
    return move_uploaded_file($file["tmp_name"], rtrim($dir, "/") . "/" . $name) ? $name : null;
  }

  /** ชื่อไฟล์ที่ปลอดภัยสำหรับลบ/อ้างอิงในโฟลเดอร์เดียว (กัน ../) */
  static function safeFileName(?string $name): string
  {
    $name = basename((string)$name);
    return preg_match('/^[A-Za-z0-9._-]+$/', $name) && $name[0] !== "." ? $name : "";
  }

  /** ยอมรับเฉพาะลิงก์ http/https */
  static function safeUrl(?string $url): string
  {
    $url = trim((string)$url);
    return preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) ? $url : "";
  }
}
