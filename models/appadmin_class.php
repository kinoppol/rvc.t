<?php
/**
 * บัญชีผู้ดูแลระบบในเครื่อง (ไม่พึ่ง RMS) เก็บรหัสผ่านด้วย password_hash
 */
class AppAdmin
{
  private mysqli $link;

  function __construct(?mysqli $link = null)
  {
    $this->link = $link ?? Database::connect();
  }

  function all(): array
  {
    $res = $this->link->query("SELECT id, username, display_name, is_active, last_login_at, created_at FROM app_admins ORDER BY username");
    return $res->fetch_all(MYSQLI_ASSOC);
  }

  function count(): int
  {
    return (int)$this->link->query("SELECT COUNT(*) c FROM app_admins WHERE is_active = 1")->fetch_assoc()["c"];
  }

  function find(string $username): ?array
  {
    $r = Database::run($this->link, "SELECT * FROM app_admins WHERE username = ?", [$username]);
    return $r->fetch_assoc() ?: null;
  }

  static function validUsername(string $u): bool
  {
    return (bool)preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $u);
  }

  static function passwordProblem(string $pwd, string $confirm): ?string
  {
    if (mb_strlen($pwd) < 8) return "รหัสผ่านต้องยาวอย่างน้อย 8 ตัวอักษร";
    if ($pwd !== $confirm) return "ยืนยันรหัสผ่านไม่ตรงกัน";
    return null;
  }

  /** สร้างใหม่หรือเปลี่ยนรหัสผ่าน (ถ้าชื่อผู้ใช้มีอยู่แล้ว) */
  function save(string $username, string $displayName, string $password): bool
  {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    return (bool)Database::run($this->link,
      "INSERT INTO app_admins (username, display_name, password_hash, is_active) VALUES (?, ?, ?, 1)
       ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), password_hash = VALUES(password_hash), is_active = 1",
      [$username, $displayName, $hash]);
  }

  function setPassword(int $id, string $password): bool
  {
    return (bool)Database::run($this->link, "UPDATE app_admins SET password_hash = ? WHERE id = ?",
      [password_hash($password, PASSWORD_DEFAULT), $id]);
  }

  function setActive(int $id, bool $active): bool
  {
    return (bool)Database::run($this->link, "UPDATE app_admins SET is_active = ? WHERE id = ?", [$active ? 1 : 0, $id]);
  }

  /** ตรวจรหัสผ่าน คืนข้อมูลผู้ดูแลถ้าถูกต้อง */
  function verify(string $username, string $password): ?array
  {
    $a = $this->find($username);
    if (!$a || !(int)$a["is_active"]) {
      password_verify($password, '$2y$10$jYt102YI3iRSU2qiHm5OZeWoCZsNA8qta2Q1KrCPBSP8nwPSinaUW'); // ใช้เวลาเท่ากัน
      return null;
    }
    if (!password_verify($password, $a["password_hash"])) return null;
    if (password_needs_rehash($a["password_hash"], PASSWORD_DEFAULT)) $this->setPassword((int)$a["id"], $password);
    Database::run($this->link, "UPDATE app_admins SET last_login_at = NOW() WHERE id = ?", [$a["id"]]);
    return $a;
  }

  /** ตั้งค่า session ให้ผู้ดูแลใช้งานทุกเมนูของระบบหลักได้ */
  function startSession(array $a): void
  {
    Security::onLogin();
    $_SESSION["logged_in"] = true;
    $_SESSION["sess_app_admin"] = $a["username"];
    $_SESSION["sess_admin"] = true;
    $_SESSION["sess_id"] = "admin:" . $a["username"];
    $_SESSION["sess_name"] = $a["display_name"] !== "" ? $a["display_name"] : $a["username"];
    $systems = [["system_depgroup_id" => 0, "system_id" => 0, "system" => "ผู้ดูแลระบบ", "has_item" => 0, "level" => 1]];
    $res = $this->link->query("SELECT s.people_dep_id, s.people_dep_name, s.has_item, pd.people_depgroup_id
      FROM systems s LEFT JOIN people_dep pd ON s.people_dep_id = pd.people_dep_id ORDER BY s.people_dep_id");
    while ($r = $res->fetch_assoc()) {
      $systems[] = ["system_depgroup_id" => (int)$r["people_depgroup_id"], "system_id" => (int)$r["people_dep_id"],
        "system" => $r["people_dep_name"], "has_item" => (int)$r["has_item"], "level" => 1];
    }
    $_SESSION["sess_system"] = $systems;
  }

  // ---------------------------------------------------------------- บุคลากรที่เป็นผู้ดูแลระบบ
  const STAFF_PREFIX = "people:";
  const ADMIN_SYSTEM = ["system_depgroup_id" => 0, "system_id" => 0, "system" => "ผู้ดูแลระบบ", "has_item" => 0, "level" => 1];

  static function isStaffAdmin(string $peopleId): bool
  {
    if ($peopleId === "") return false;
    try {
      $r = Database::run(Database::connect(), "SELECT 1 FROM app_admin_people a JOIN people p ON p.people_id = a.people_id
        WHERE a.people_id = ? AND a.active = 1 AND p.people_exit = 0", [$peopleId])->fetch_row();
      return (bool)$r;
    } catch (Throwable $e) {
      return false; // ยังไม่ได้รัน migration
    }
  }

  function staffAdmins(): array
  {
    return $this->link->query("SELECT a.*, p.people_name, p.people_surname, p.people_exit
      FROM app_admin_people a LEFT JOIN people p ON p.people_id = a.people_id
      ORDER BY a.active DESC, p.people_name")->fetch_all(MYSQLI_ASSOC);
  }

  /** บุคลากรที่ยังทำงานอยู่และยังไม่ได้เป็นผู้ดูแล สำหรับเลือกแต่งตั้ง */
  function staffCandidates(): array
  {
    return $this->link->query("SELECT p.people_id, TRIM(p.people_name) people_name, TRIM(p.people_surname) people_surname
      FROM people p LEFT JOIN app_admin_people a ON a.people_id = p.people_id AND a.active = 1
      WHERE p.people_exit = 0 AND a.people_id IS NULL ORDER BY p.people_name, p.people_surname")->fetch_all(MYSQLI_ASSOC);
  }

  function grantStaff(string $peopleId, string $actor): bool
  {
    $p = Database::run($this->link, "SELECT people_id FROM people WHERE people_id = ? AND people_exit = 0", [$peopleId])->fetch_row();
    if (!$p) return false;
    Database::run($this->link, "INSERT INTO app_admin_people (people_id, active, granted_by, granted_at) VALUES (?, 1, ?, NOW())
      ON DUPLICATE KEY UPDATE active = 1, granted_by = VALUES(granted_by), granted_at = NOW(), revoked_by = NULL, revoked_at = NULL", [$peopleId, $actor]);
    return true;
  }

  function revokeStaff(string $peopleId, string $actor): bool
  {
    Database::run($this->link, "UPDATE app_admin_people SET active = 0, revoked_by = ?, revoked_at = NOW() WHERE people_id = ? AND active = 1", [$actor, $peopleId]);
    return (int)$this->link->query("SELECT ROW_COUNT()")->fetch_row()[0] > 0;
  }

  /** เรียกหลังบุคลากรเข้าสู่ระบบ (ก่อน Role::init): ให้สิทธิ์ผู้ดูแลระบบถ้าได้รับแต่งตั้ง */
  static function applyStaffAdmin(string $peopleId): void
  {
    if (Impersonate::active() || !self::isStaffAdmin($peopleId)) return; // สวมสิทธิ์อยู่: ไม่ให้สิทธิ์ผู้ดูแล
    $_SESSION["sess_app_admin"] = self::STAFF_PREFIX . $peopleId;
    $_SESSION["sess_admin"] = true;
    $systems = $_SESSION["sess_system"] ?? [];
    $hasAdmin = false;
    foreach ($systems as $s) if ((int)$s["system_id"] === 0) $hasAdmin = true;
    if (!$hasAdmin) array_unshift($systems, self::ADMIN_SYSTEM);
    $_SESSION["sess_system"] = $systems;
  }

  /** ถอนสิทธิ์ทันทีถ้าถูกถอดจากผู้ดูแลระหว่างที่ยังเข้าสู่ระบบอยู่ */
  static function revalidateStaffAdmin(): void
  {
    $v = (string)($_SESSION["sess_app_admin"] ?? "");
    if (!str_starts_with($v, self::STAFF_PREFIX)) return;
    $pid = substr($v, strlen(self::STAFF_PREFIX));
    if (($_SESSION["sess_id"] ?? "") === $pid && self::isStaffAdmin($pid)) return;
    unset($_SESSION["sess_app_admin"]);
    $strip = function (array $systems): array {
      return array_values(array_filter($systems, fn($s) => (int)$s["system_id"] !== 0));
    };
    if (isset($_SESSION["sess_system"])) {
      $_SESSION["sess_system"] = $strip($_SESSION["sess_system"]);
      if (!$_SESSION["sess_system"]) unset($_SESSION["sess_system"], $_SESSION["sess_admin"]);
    }
    if (isset($_SESSION["role_main"]["sess_system"])) {
      $_SESSION["role_main"]["sess_system"] = $strip($_SESSION["role_main"]["sess_system"]);
      if (!$_SESSION["role_main"]["sess_system"]) unset($_SESSION["role_main"]["sess_system"], $_SESSION["role_main"]["sess_admin"]);
    }
  }

  static function audit(string $action, string $result, $detail = null, ?mysqli $link = null): void
  {
    try {
      $link = $link ?? Database::connect();
      $actor = $_SESSION["sess_app_admin"] ?? ($_SESSION["sess_id"] ?? "guest");
      if (Impersonate::active()) $actor = Impersonate::actor() . " (แทน " . ($_SESSION["sess_id"] ?? "") . ")";
      Database::run($link, "INSERT INTO app_audit_log (actor, action, result, detail, ip) VALUES (?, ?, ?, ?, ?)",
        [$actor, $action, $result, is_string($detail) || $detail === null ? $detail : json_encode($detail, JSON_UNESCAPED_UNICODE), Security::clientIp()]);
    } catch (Throwable $e) {
      error_log("audit failed: " . $e->getMessage());
    }
  }

  static function auditLog(int $limit = 100, ?string $action = null): array
  {
    $link = Database::connect();
    $limit = max(1, min(500, $limit));
    if ($action) {
      $res = Database::run($link, "SELECT * FROM app_audit_log WHERE action = ? ORDER BY id DESC LIMIT $limit", [$action]);
    } else {
      $res = $link->query("SELECT * FROM app_audit_log ORDER BY id DESC LIMIT $limit");
    }
    return $res->fetch_all(MYSQLI_ASSOC);
  }
}
