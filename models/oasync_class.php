<?php
/**
 * ซิงค์รายชื่อผู้ใช้จาก RVC-ONE (User-sync API) ลงตาราง oa_users
 * - full: ดึงทั้งหมด / incremental: ดึงเฉพาะที่เปลี่ยนตั้งแต่ since ของรอบก่อน
 * - upsert ด้วย id ของ RVC-ONE แบบ idempotent แล้วลิงก์กับ people ด้วยเลขประชาชน (สำรอง: ชื่อ-นามสกุลตรงกันคนเดียว)
 * - status = suspended → ปิดบัญชีใน people (people_exit = 1) และเปิดคืนเมื่อกลับเป็น active (เฉพาะที่ระบบนี้เป็นผู้ปิด)
 * - บันทึก server_time เป็น since ของรอบถัดไปเมื่อครบทุกหน้าเท่านั้น
 */
class OaSync
{
  private mysqli $link;
  public int $pageLimit = self::PAGE_LIMIT;
  const MAX_PAGES = 2000;
  const PAGE_LIMIT = 500;

  function __construct(?mysqli $link = null)
  {
    $this->link = $link ?? Database::connect();
  }

  // ---------------------------------------------------------------- settings
  function getSetting(string $name): ?string
  {
    $r = Database::run($this->link, "SELECT value FROM app_settings WHERE name = ?", [$name])->fetch_row();
    return $r[0] ?? null;
  }

  function setSetting(string $name, ?string $value): void
  {
    Database::run($this->link, "INSERT INTO app_settings (name, value, updated_at) VALUES (?, ?, NOW())
      ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = NOW()", [$name, $value]);
  }

  static function sinceKey(string $types): string
  {
    return "oa_sync_since:" . $types;
  }

  // ---------------------------------------------------------------- run
  /** คืนสรุปผลของรอบ ["ok", "mode", "pages", "received", "inserted", "updated", "suspended", "linked", "server_time", "error"] */
  function run(bool $full, string $actor): array
  {
    @set_time_limit(0);
    $types = RvcOne::settings()["sync_types"];
    $since = $full ? null : $this->getSetting(self::sinceKey($types));
    $mode = $since === null ? "full" : "incremental";
    $stats = ["ok" => false, "mode" => $mode, "types" => $types, "since" => $since, "pages" => 0, "received" => 0,
      "inserted" => 0, "updated" => 0, "suspended" => 0, "reactivated" => 0, "linked" => 0, "server_time" => null, "error" => null];

    if (!RvcOne::configured()) {
      $stats["error"] = "ยังไม่ได้ตั้งค่า client_secret ของ RVC-ONE";
      return $stats;
    }
    // กันรันซ้อนกัน (cron + กดมือพร้อมกัน)
    $lock = $this->link->query("SELECT GET_LOCK('teacher_oa_sync', 0)")->fetch_row()[0];
    if ((int)$lock !== 1) {
      $stats["error"] = "มีการซิงค์อื่นกำลังทำงานอยู่";
      return $stats;
    }
    Database::run($this->link, "INSERT INTO oa_sync_runs (mode, types, since_used, status, actor, started_at) VALUES (?, ?, ?, 'running', ?, NOW())",
      [$mode, $types, $since, $actor]);
    $runId = $this->link->insert_id;

    try {
      $params = ["type" => $types, "limit" => $this->pageLimit];
      if ($since !== null) $params["since"] = $since;
      $serverTime = null;
      $restarted = false;
      while (true) {
        if ($stats["pages"] >= self::MAX_PAGES) throw new RuntimeException("จำนวนหน้าเกิน " . self::MAX_PAGES . " หน้า หยุดเพื่อความปลอดภัย");
        $r = RvcOne::fetchUsers($params);
        $j = $r["json"];
        if ($r["status"] !== 200 || !is_array($j) || ($j["ok"] ?? false) !== true) {
          $code = is_array($j) ? (string)($j["error"] ?? "") : "";
          if ($code === "bad_cursor" && !$restarted) {
            // cursor ใช้ไม่ได้ → เริ่มรอบใหม่จากหน้าแรก (upsert ซ้ำได้ ไม่เสียหาย)
            $restarted = true;
            $params = ["type" => $types, "limit" => $this->pageLimit] + ($since !== null ? ["since" => $since] : []);
            $serverTime = null;
            continue;
          }
          $msg = is_array($j) ? trim($code . " " . ($j["message"] ?? "")) : ($r["error"] ?? "");
          throw new RuntimeException("RVC-ONE ตอบ HTTP {$r["status"]}" . ($msg !== "" ? ": $msg" : ""));
        }
        $stats["pages"]++;
        $serverTime ??= (string)($j["server_time"] ?? "");
        $this->link->begin_transaction();
        foreach (($j["users"] ?? []) as $u) {
          if (!is_array($u) || !isset($u["id"])) continue;
          $res = $this->upsertUser($u);
          $stats["received"]++;
          foreach (["inserted", "updated", "suspended", "reactivated", "linked"] as $k) $stats[$k] += $res[$k];
        }
        $this->link->commit();
        if (empty($j["has_more"]) || empty($j["next_cursor"])) break;
        $params = ["cursor" => (string)$j["next_cursor"], "limit" => $this->pageLimit];
      }
      if ($serverTime === "" || $serverTime === null) throw new RuntimeException("RVC-ONE ไม่ส่ง server_time มา");
      // ครบทุกหน้าแล้วจึงขยับ since
      $this->setSetting(self::sinceKey($types), $serverTime);
      $stats["server_time"] = $serverTime;
      $stats["ok"] = true;
    } catch (Throwable $e) {
      try { $this->link->rollback(); } catch (Throwable $x) {}
      $stats["error"] = $e->getMessage();
    } finally {
      Database::run($this->link, "UPDATE oa_sync_runs SET server_time = ?, pages = ?, received = ?, inserted = ?, updated = ?, suspended = ?,
        linked = ?, status = ?, error = ?, finished_at = NOW() WHERE id = ?",
        [$stats["server_time"], $stats["pages"], $stats["received"], $stats["inserted"], $stats["updated"], $stats["suspended"],
          $stats["linked"], $stats["ok"] ? "ok" : "fail", $stats["error"], $runId]);
      $this->link->query("SELECT RELEASE_LOCK('teacher_oa_sync')");
    }
    $line = sprintf("[oa-sync] %s %s pages=%d received=%d inserted=%d updated=%d suspended=%d reactivated=%d linked=%d%s",
      $stats["ok"] ? "ok" : "FAIL", $mode, $stats["pages"], $stats["received"], $stats["inserted"], $stats["updated"],
      $stats["suspended"], $stats["reactivated"], $stats["linked"], $stats["error"] ? " error=" . $stats["error"] : "");
    error_log($line);
    return $stats;
  }

  // ---------------------------------------------------------------- upsert
  private static function str($v, int $max = 255): ?string
  {
    if ($v === null || is_array($v)) return null;
    $v = trim((string)$v);
    return $v === "" ? null : mb_substr($v, 0, $max);
  }

  /** upsert ผู้ใช้หนึ่งคน (ใช้ทั้งตอนซิงค์และตอน SSO) — คืนตัวนับการเปลี่ยนแปลง */
  function upsertUser(array $u): array
  {
    $out = ["inserted" => 0, "updated" => 0, "suspended" => 0, "reactivated" => 0, "linked" => 0];
    $id = (int)$u["id"];
    if ($id <= 0) return $out;
    $prev = Database::run($this->link, "SELECT * FROM oa_users WHERE oa_user_id = ?", [$id])->fetch_assoc();

    $type = self::str($u["user_type"] ?? null, 20) ?? ($prev["user_type"] ?? "staff");
    $status = (($u["status"] ?? "active") === "suspended") ? "suspended" : "active";
    $nid = self::str($u["national_id"] ?? null, 20);
    $nid = $nid !== null ? preg_replace('/\D/', "", $nid) : null;
    // ช่อง optional ที่ไม่ได้ส่งมา = คงค่าเดิมไว้
    $opt = function (string $key, int $max = 255) use ($u, $prev) {
      return array_key_exists($key, $u) ? self::str($u[$key], $max) : ($prev[$key] ?? null);
    };
    $json = function (string $key) use ($u, $prev) {
      return array_key_exists($key, $u) ? json_encode(is_array($u[$key]) ? $u[$key] : [], JSON_UNESCAPED_UNICODE) : ($prev[$key] ?? null);
    };
    $row = [
      "user_type" => $type,
      "first_name" => self::str($u["first_name"] ?? null, 150) ?? "",
      "last_name" => self::str($u["last_name"] ?? null, 150) ?? "",
      "department" => self::str($u["department"] ?? null),
      "status" => $status,
      "email" => $opt("email"),
      "google_email" => $opt("google_email"),
      "username" => $opt("username", 150),
      "national_id" => array_key_exists("national_id", $u) ? $nid : ($prev["national_id"] ?? null),
      "student_code" => $opt("student_code", 30),
      "birthdate" => $opt("birthdate", 20),
      "position" => $opt("position"),
      "phones" => $json("phones"),
      "duties" => $json("duties"),
      "oa_updated_at" => self::str($u["updated_at"] ?? null, 40),
    ];

    // ลิงก์กับ people (เฉพาะครูและบุคลากร)
    [$peopleId, $method] = [$prev["people_id"] ?? null, $prev["link_method"] ?? null];
    if ($type === "staff") {
      if ($row["national_id"] !== null && preg_match('/^\d{13}$/', $row["national_id"])) {
        $p = Database::run($this->link, "SELECT people_id FROM people WHERE people_id = ?", [$row["national_id"]])->fetch_row();
        if ($p) [$peopleId, $method] = [$p[0], "national_id"];
      }
      if ($peopleId === null && $row["first_name"] !== "" && $row["last_name"] !== "") {
        $res = Database::run($this->link, "SELECT people_id FROM people WHERE TRIM(people_name) = ? AND TRIM(people_surname) = ? LIMIT 2",
          [$row["first_name"], $row["last_name"]])->fetch_all();
        if (count($res) === 1) [$peopleId, $method] = [$res[0][0], "name"];
      }
    }
    if ($peopleId !== null && ($prev["people_id"] ?? null) !== $peopleId) $out["linked"] = 1;

    $fields = array_keys($row);
    $sql = "INSERT INTO oa_users (oa_user_id, " . implode(", ", $fields) . ", people_id, link_method, synced_at) VALUES (?"
      . str_repeat(", ?", count($fields)) . ", ?, ?, NOW()) ON DUPLICATE KEY UPDATE "
      . implode(", ", array_map(fn($f) => "$f = VALUES($f)", array_merge($fields, ["people_id", "link_method", "synced_at"])));
    Database::run($this->link, $sql, array_merge([$id], array_values($row), [$peopleId, $method]));
    if (!$prev) $out["inserted"] = 1;
    else {
      foreach ($row as $k => $v) {
        if ((string)($prev[$k] ?? "") !== (string)($v ?? "")) { $out["updated"] = 1; break; }
      }
    }

    // ระงับ/เปิดคืนบัญชีใน people
    if ($peopleId !== null) {
      if ($status === "suspended" && empty($prev["people_disabled"])) {
        Database::run($this->link, "UPDATE people SET people_exit = 1 WHERE people_id = ? AND people_exit = 0", [$peopleId]);
        // affected_rows ของ prepared statement ไม่ส่งกลับทาง link จึงใช้ ROW_COUNT()
        if ((int)$this->link->query("SELECT ROW_COUNT()")->fetch_row()[0] > 0) {
          Database::run($this->link, "UPDATE oa_users SET people_disabled = 1 WHERE oa_user_id = ?", [$id]);
        }
        if (($prev["status"] ?? "") !== "suspended") $out["suspended"] = 1;
      } elseif ($status === "active" && !empty($prev["people_disabled"])) {
        Database::run($this->link, "UPDATE people SET people_exit = 0 WHERE people_id = ?", [$peopleId]);
        Database::run($this->link, "UPDATE oa_users SET people_disabled = 0 WHERE oa_user_id = ?", [$id]);
        $out["reactivated"] = 1;
      }
    } elseif ($status === "suspended" && ($prev["status"] ?? "") !== "suspended") {
      $out["suspended"] = 1;
    }
    return $out;
  }

  // ---------------------------------------------------------------- reports
  function summary(): array
  {
    $r = $this->link->query("SELECT
        SUM(user_type = 'staff') staff, SUM(user_type = 'student') student,
        SUM(user_type = 'staff' AND people_id IS NOT NULL) linked,
        SUM(user_type = 'staff' AND people_id IS NULL AND status = 'active') unlinked,
        SUM(status = 'suspended') suspended
      FROM oa_users")->fetch_assoc();
    return array_map("intval", $r ?: []);
  }

  function runs(int $limit = 15): array
  {
    return Database::run($this->link, "SELECT * FROM oa_sync_runs ORDER BY id DESC LIMIT " . max(1, $limit))->fetch_all(MYSQLI_ASSOC);
  }

  /** ครูและบุคลากร (active) ที่เข้าสู่ระบบผ่าน RVC-ONE ไม่ได้ พร้อมสาเหตุ */
  function unlinkedStaff(int $limit = 100): array
  {
    $rows = Database::run($this->link, "SELECT o.*, p.people_exit,
        (SELECT COUNT(*) FROM people_pro pp WHERE pp.people_id = o.people_id) pro_rows
      FROM oa_users o LEFT JOIN people p ON p.people_id = o.people_id
      WHERE o.user_type = 'staff' AND o.status = 'active'
        AND (o.people_id IS NULL OR p.people_id IS NULL OR p.people_exit <> 0
             OR NOT EXISTS (SELECT 1 FROM people_pro pp WHERE pp.people_id = o.people_id))
      ORDER BY o.first_name LIMIT " . max(1, $limit))->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as &$r) $r["diagnosis"] = $this->diagnose($r);
    return $rows;
  }

  static function maskId(?string $id): string
  {
    $id = (string)$id;
    return strlen($id) >= 6 ? substr($id, 0, 4) . str_repeat("•", strlen($id) - 6) . substr($id, -2) : $id;
  }

  /**
   * หาสาเหตุที่ผู้ใช้ RVC-ONE เข้าสู่ระบบนี้ไม่ได้ (รับแถวจาก oa_users)
   * คืน ["code", "missing" => สิ่งที่ขาด (สั้น), "user" => ข้อความถึงผู้ใช้, "admin" => วิธีแก้สำหรับผู้ดูแล] หรือ null ถ้าเข้าได้
   */
  function diagnose(array $o): ?array
  {
    $name = trim(($o["first_name"] ?? "") . " " . ($o["last_name"] ?? ""));
    if (($o["status"] ?? "") === "suspended") {
      return ["code" => "suspended", "missing" => "บัญชีถูกระงับใน RVC-ONE",
        "user" => "บัญชี RVC-ONE ของคุณถูกระงับการใช้งาน", "admin" => "เปิดใช้งานบัญชีใน RVC-ONE"];
    }
    if (($o["user_type"] ?? "") !== "staff") {
      return ["code" => "not_staff", "missing" => "ไม่ใช่ครูหรือบุคลากร",
        "user" => "teacher@RVC เปิดให้ใช้งานเฉพาะครูและบุคลากรของวิทยาลัย", "admin" => "ประเภทผู้ใช้ใน RVC-ONE ต้องเป็น staff"];
    }
    $pid = $o["people_id"] ?? null;
    if ($pid) {
      $p = Database::run($this->link, "SELECT people_exit FROM people WHERE people_id = ?", [$pid])->fetch_row();
      if (!$p) $pid = null;
      elseif ((int)$p[0] !== 0) {
        return ["code" => "people_exit", "missing" => "ข้อมูลบุคลากรถูกตั้งเป็นพ้นสภาพ/ปิดใช้งาน",
          "user" => "ข้อมูลบุคลากรของคุณใน teacher@RVC ถูกตั้งเป็นพ้นสภาพหรือปิดใช้งานอยู่\nกรุณาแจ้งงานบุคลากรหรือผู้ดูแลระบบให้เปิดใช้งาน",
          "admin" => "แก้สถานะพ้นสภาพ (people_exit) ของบุคลากร " . self::maskId($pid)];
      } else {
        $pro = Database::run($this->link, "SELECT 1 FROM people_pro WHERE people_id = ? LIMIT 1", [$pid])->fetch_row();
        if (!$pro) {
          return ["code" => "no_people_pro", "missing" => "ยังไม่มีข้อมูลตำแหน่ง/สังกัด",
            "user" => "พบข้อมูลของคุณแล้ว แต่ยังไม่มีข้อมูลตำแหน่งและสังกัดใน teacher@RVC\nกรุณาแจ้งงานบุคลากรหรือผู้ดูแลระบบให้เพิ่มข้อมูลตำแหน่ง/สังกัดของคุณ",
            "admin" => "เพิ่มข้อมูลตำแหน่ง/สังกัด (people_pro) ให้บุคลากร " . self::maskId($pid)];
        }
        return null;
      }
    }
    $nid = (string)($o["national_id"] ?? "");
    $byName = $name !== "" ? Database::run($this->link, "SELECT COUNT(*) FROM people WHERE TRIM(people_name) = ? AND TRIM(people_surname) = ?",
      [trim((string)$o["first_name"]), trim((string)$o["last_name"])])->fetch_row()[0] : 0;
    if ($nid === "") {
      if ((int)$byName > 1) {
        return ["code" => "name_ambiguous", "missing" => "ไม่มีเลขประจำตัวประชาชน และชื่อซ้ำหลายคน",
          "user" => "บัญชี RVC-ONE ของคุณไม่มีเลขประจำตัวประชาชน และมีบุคลากรชื่อ “{$name}” มากกว่าหนึ่งคน ระบบจึงระบุตัวคุณไม่ได้\nกรุณาแจ้งผู้ดูแล RVC-ONE ให้เพิ่มเลขประจำตัวประชาชนในบัญชีของคุณ",
          "admin" => "เพิ่มเลขประจำตัวประชาชนในบัญชี RVC-ONE (หรือเปิดสิทธิ์ส่ง national_id ให้แอปนี้)"];
      }
      return ["code" => "no_national_id", "missing" => "ไม่มีเลขประจำตัวประชาชน และไม่พบชื่อในข้อมูลบุคลากร",
        "user" => "บัญชี RVC-ONE ของคุณยังไม่มีเลขประจำตัวประชาชน และไม่พบชื่อ “{$name}” ในข้อมูลบุคลากรของ teacher@RVC\nกรุณาแจ้งผู้ดูแล RVC-ONE ให้เพิ่มเลขประจำตัวประชาชนในบัญชีของคุณ หากยังเข้าไม่ได้ ให้แจ้งงานบุคลากรให้เพิ่มข้อมูลของคุณใน teacher@RVC",
        "admin" => "เพิ่มเลขประจำตัวประชาชนในบัญชี RVC-ONE หรือแก้ชื่อ-นามสกุลให้ตรงกับข้อมูลบุคลากร"];
    }
    if (!preg_match('/^\d{13}$/', $nid)) {
      return ["code" => "bad_national_id", "missing" => "เลขประจำตัวประชาชนใน RVC-ONE ไม่ครบ 13 หลัก",
        "user" => "เลขประจำตัวประชาชนในบัญชี RVC-ONE ของคุณไม่ถูกต้อง (ต้องมี 13 หลัก)\nกรุณาแจ้งผู้ดูแล RVC-ONE ให้แก้ไข",
        "admin" => "แก้เลขประจำตัวประชาชนในบัญชี RVC-ONE"];
    }
    $hint = (int)$byName > 0 ? " (พบชื่อ “{$name}” ในระบบ แต่เลขประจำตัวประชาชนไม่ตรงกัน)" : "";
    return ["code" => "national_id_not_found", "missing" => "ไม่พบเลขประจำตัวประชาชนนี้ในข้อมูลบุคลากร" . $hint,
      "user" => "ไม่พบเลขประจำตัวประชาชน " . self::maskId($nid) . " ในข้อมูลบุคลากรของ teacher@RVC" . $hint
        . "\nกรุณาแจ้งงานบุคลากรหรือผู้ดูแลระบบให้เพิ่มข้อมูลของคุณ หรือตรวจเลขประจำตัวประชาชนในบัญชี RVC-ONE ให้ถูกต้อง",
      "admin" => "เพิ่มบุคลากรเลข " . self::maskId($nid) . " ใน teacher@RVC (นำเข้าจาก RMS) หรือแก้เลขใน RVC-ONE ให้ตรง"];
  }
}
