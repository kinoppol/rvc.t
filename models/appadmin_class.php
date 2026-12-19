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

  static function audit(string $action, string $result, $detail = null, ?mysqli $link = null): void
  {
    try {
      $link = $link ?? Database::connect();
      $actor = $_SESSION["sess_app_admin"] ?? ($_SESSION["sess_id"] ?? "guest");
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
