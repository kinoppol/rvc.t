<?php
/**
 * ดึงข้อมูลบุคลากรจาก RMS ผ่าน RVC-ONE (/api/rms.php) ลงตารางเดิมของระบบ
 * - lookups (people_stagov, people_dep, people_depgroup, rar): upsert ทุกครั้ง
 * - people: ไม่ใส่ since = ทั้งหมด / ใส่ since = เฉพาะที่เปลี่ยน · people_exit: 1 = พ้นสภาพ → ปิดบัญชี
 * - people_pro: ล้างแล้วเขียนใหม่ทั้งชุดใน transaction เดียว
 * - people_late: since + cursor · ลบรายการใน removed · ไม่มี detail1/detail2 (ไม่ได้สิทธิ์) = คงค่าเดิม
 * - resource ที่ยังไม่ได้รับสิทธิ์ (403) ข้ามไป ไม่ทำให้ส่วนอื่นล้มเหลว
 * - RMS/RVC-ONE ขัดข้อง: ไม่ล้างข้อมูลเดิม และ since ขยับเฉพาะเมื่อ resource นั้นครบทุกหน้า
 * - ไม่เขียนข้อมูลบุคลากรหรือ secret ลง log (บันทึกเพียงจำนวนแถว)
 */
class RmsSync
{
  private mysqli $link;
  private OaSync $settings;
  public int $pageLimit = 1000;
  const MAX_PAGES = 500;
  const RESOURCES = ["lookups", "people", "people_pro", "people_late"];
  const LABELS = ["lookups" => "ตารางอ้างอิง", "people" => "บุคลากร", "people_pro" => "ตำแหน่ง/สังกัด", "people_late" => "การลา/มาสาย"];

  function __construct(?mysqli $link = null)
  {
    $this->link = $link ?? Database::connect();
    $this->settings = new OaSync($this->link);
  }

  static function sinceKey(string $res): string
  {
    return "rms_since:" . $res;
  }

  /** เรียก /api/rms.php หนึ่งครั้ง — คืน json เมื่อสำเร็จ หรือโยน RmsSyncError พร้อมรหัสข้อผิดพลาด */
  private function call(array $params): array
  {
    $r = RvcOne::fetchRms($params);
    $j = $r["json"];
    if ($r["status"] === 200 && is_array($j) && ($j["ok"] ?? false) === true) return $j;
    $code = is_array($j) ? (string)($j["error"] ?? "") : "";
    $msg = is_array($j) ? trim((string)($j["message"] ?? "")) : (string)($r["error"] ?? "");
    throw new RmsSyncError($code !== "" ? $code : "http_" . $r["status"], "HTTP {$r["status"]}" . ($code !== "" ? " $code" : "") . ($msg !== "" ? ": $msg" : ""));
  }

  /** ดึงทุกหน้าของ resource — คืน [rows, first page json] */
  private function fetchAll(array $params, ?callable $onPage = null): array
  {
    $first = null;
    $pages = 0;
    $restarted = false;
    $start = $params;
    while (true) {
      if (++$pages > self::MAX_PAGES) throw new RmsSyncError("too_many_pages", "จำนวนหน้าเกิน " . self::MAX_PAGES . " หน้า หยุดเพื่อความปลอดภัย");
      try {
        $j = $this->call($params);
      } catch (RmsSyncError $e) {
        if ($e->errorCode === "bad_cursor" && !$restarted) {
          $restarted = true;
          $params = $start;
          $first = null;
          continue;
        }
        throw $e;
      }
      $first ??= $j;
      if ($onPage) $onPage($j, $j === $first);
      if (empty($j["has_more"]) || empty($j["next_cursor"])) break;
      $params = ["res" => $start["res"], "cursor" => (string)$j["next_cursor"]];
    }
    return $first;
  }

  // ---------------------------------------------------------------- run
  /**
   * @param bool $full ไม่ใช้ since (ดึงทั้งหมด)
   * @param array|null $only เฉพาะ resource ที่ระบุ (null = ทั้งหมด)
   * คืน ["ok", "mode", "resources" => [res => ["status" => ok|skipped|fail, ...ตัวนับ, "error"]], "error"]
   */
  function run(bool $full, string $actor, ?array $only = null): array
  {
    @set_time_limit(0);
    $mode = $full ? "full" : "incremental";
    $out = ["ok" => false, "mode" => $mode, "resources" => [], "scopes" => null, "error" => null];
    if (!RvcOne::configured()) {
      $out["error"] = "ยังไม่ได้ตั้งค่า client_secret ของ RVC-ONE";
      return $out;
    }
    $lock = $this->link->query("SELECT GET_LOCK('teacher_rms_sync', 0)")->fetch_row()[0];
    if ((int)$lock !== 1) {
      $out["error"] = "มีการดึงข้อมูล RMS อื่นกำลังทำงานอยู่";
      return $out;
    }
    Database::run($this->link, "INSERT INTO rms_sync_runs (mode, status, actor, started_at) VALUES (?, 'running', ?, NOW())", [$mode, $actor]);
    $runId = $this->link->insert_id;
    try {
      foreach (self::RESOURCES as $res) {
        if ($only !== null && !in_array($res, $only, true)) continue;
        try {
          $out["resources"][$res] = ["status" => "ok"] + $this->{"sync_" . $res}($full);
        } catch (RmsSyncError $e) {
          try { $this->link->rollback(); } catch (Throwable $x) {}
          $skipped = $e->errorCode === "scope_not_allowed";
          $out["resources"][$res] = ["status" => $skipped ? "skipped" : "fail", "error" => $skipped ? "ยังไม่ได้รับสิทธิ์ (scope rms." . $res . ")" : $e->getMessage()];
          // ไม่มีสิทธิ์/ตั้งค่าผิด → resource อื่นก็จะล้มเหมือนกัน หยุดเลย
          if (in_array($e->errorCode, ["invalid_client", "not_migrated", "rms_unavailable", "http_0", "http_404"], true)) {
            $out["error"] = $e->getMessage();
            break;
          }
        } catch (Throwable $e) {
          try { $this->link->rollback(); } catch (Throwable $x) {}
          $out["resources"][$res] = ["status" => "fail", "error" => $e->getMessage()];
        }
      }
      $statuses = array_column($out["resources"], "status");
      $out["ok"] = $out["error"] === null && !in_array("fail", $statuses, true) && in_array("ok", $statuses, true);
      if ($out["error"] === null && $statuses && !array_diff($statuses, ["skipped"])) $out["error"] = "ยังไม่ได้รับสิทธิ์อ่านข้อมูล RMS ใด ๆ — ให้ผู้ดูแล RVC-ONE เปิดสิทธิ์ «ข้อมูลจาก RMS» ให้แอปนี้";
    } finally {
      Database::run($this->link, "UPDATE rms_sync_runs SET status = ?, summary = ?, error = ?, finished_at = NOW() WHERE id = ?",
        [$out["ok"] ? "ok" : "fail", json_encode($out["resources"], JSON_UNESCAPED_UNICODE), $out["error"], $runId]);
      $this->link->query("SELECT RELEASE_LOCK('teacher_rms_sync')");
    }
    $parts = [];
    foreach ($out["resources"] as $res => $r) {
      $n = array_filter($r, fn($v, $k) => is_int($v), ARRAY_FILTER_USE_BOTH);
      $parts[] = $res . "=" . $r["status"] . ($n ? "(" . http_build_query($n, "", ",") . ")" : "");
    }
    error_log("[rms-sync] " . ($out["ok"] ? "ok" : "FAIL") . " $mode " . implode(" ", $parts) . ($out["error"] ? " error=" . $out["error"] : ""));
    return $out;
  }

  // ---------------------------------------------------------------- helpers
  private static function int($v): int
  {
    return is_numeric($v) ? (int)$v : 0;
  }

  private static function text($v, int $max): string
  {
    return mb_substr(trim((string)($v ?? "")), 0, $max);
  }

  private static function schoolId($v): string
  {
    $v = trim((string)($v ?? ""));
    if ($v === "") return "01";
    return ctype_digit($v) ? str_pad($v, 2, "0", STR_PAD_LEFT) : mb_substr($v, 0, 16);
  }

  private static function validPeopleId($v): ?string
  {
    $v = trim((string)($v ?? ""));
    return preg_match('/^\d{1,13}$/', $v) ? $v : null;
  }

  private static function date($v): ?string
  {
    $v = substr(trim((string)($v ?? "")), 0, 10);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
  }

  // ---------------------------------------------------------------- lookups
  private function sync_lookups(bool $full): array
  {
    $j = $this->call(["res" => "lookups"]);
    $d = $j["data"] ?? [];
    $tables = [
      "people_depgroup" => ["people_depgroup_id", ["people_depgroup_name" => 50]],
      "people_stagov" => ["people_stagov_id", ["people_stagov_name" => 200, "people_depgroup_id" => 0, "people_stagov_show" => 0]],
      "people_dep" => ["people_dep_id", ["people_dep_name" => 200, "people_depgroup_id" => 0, "people_dep_show" => 0]],
      "rar" => ["rar_id", ["rar_name" => 100]],
    ];
    $n = 0;
    $this->link->begin_transaction();
    foreach ($tables as $t => [$pk, $cols]) {
      foreach ((array)($d[$t] ?? []) as $row) {
        if (!is_array($row) || !is_numeric($row[$pk] ?? null)) continue;
        $names = [$pk];
        $vals = [(int)$row[$pk]];
        foreach ($cols as $c => $max) {
          if (!array_key_exists($c, $row)) continue;
          $names[] = $c;
          $vals[] = $max > 0 ? self::text($row[$c], $max) : self::int($row[$c]);
        }
        $upd = implode(", ", array_map(fn($c) => "`$c` = VALUES(`$c`)", array_slice($names, 1)));
        Database::run($this->link, "INSERT INTO `$t` (`" . implode("`, `", $names) . "`) VALUES (" . Database::placeholders(count($vals)) . ")"
          . ($upd !== "" ? " ON DUPLICATE KEY UPDATE $upd" : " ON DUPLICATE KEY UPDATE `$pk` = `$pk`"), $vals);
        $n++;
      }
    }
    $this->link->commit();
    return ["received" => $n];
  }

  // ---------------------------------------------------------------- people
  private function sync_people(bool $full): array
  {
    $since = $full ? null : $this->settings->getSetting(self::sinceKey("people"));
    $st = ["received" => 0, "inserted" => 0, "updated" => 0, "exited" => 0, "exited_missing" => 0];
    $activeIds = [];
    $serverTime = null;
    $this->fetchAll(["res" => "people"] + ($since ? ["since" => $since] : []), function ($j) use (&$st, &$activeIds, &$serverTime) {
      $serverTime ??= (string)($j["server_time"] ?? "");
      $this->link->begin_transaction();
      foreach ((array)($j["data"] ?? []) as $p) {
        $id = is_array($p) ? self::validPeopleId($p["people_id"] ?? null) : null;
        if ($id === null) continue;
        $st["received"]++;
        if ((int)($p["people_exit"] ?? 0) !== 0) {
          Database::run($this->link, "UPDATE people SET people_exit = 1 WHERE people_id = ? AND people_exit = 0", [$id]);
          $st["exited"] += $this->rowCount();
          continue;
        }
        $activeIds[$id] = true;
        // ระงับบัญชีใน RVC-ONE อยู่ → คงปิดไว้ แม้ RMS ยังเป็นปกติ
        $disabled = (int)(Database::run($this->link, "SELECT COUNT(*) FROM oa_users WHERE people_id = ? AND people_disabled = 1", [$id])->fetch_row()[0] ?? 0) > 0;
        $exists = Database::run($this->link, "SELECT 1 FROM people WHERE people_id = ?", [$id])->fetch_row();
        $vals = [self::text($p["people_name"] ?? "", 100), self::text($p["people_surname"] ?? "", 100), self::int($p["typebud_id"] ?? 0), $disabled ? 1 : 0];
        if ($exists) {
          Database::run($this->link, "UPDATE people SET people_name = ?, people_surname = ?, typebud_id = ?, people_exit = ? WHERE people_id = ?", [...$vals, $id]);
          if ($this->rowCount() > 0) $st["updated"]++;
        } else {
          Database::run($this->link, "INSERT INTO people (people_name, people_surname, typebud_id, people_exit, people_id) VALUES (?, ?, ?, ?, ?)", [...$vals, $id]);
          $st["inserted"]++;
        }
      }
      $this->link->commit();
    });
    if ($full) {
      // ดึงทั้งหมด: ใครไม่อยู่ในรายชื่อที่ยังทำงานของ RMS = พ้นสภาพ (กันข้อมูลผิดพลาด: ต้องได้รายชื่อไม่น้อยกว่าครึ่งของที่มีอยู่)
      $localActive = (int)$this->link->query("SELECT COUNT(*) FROM people WHERE people_exit = 0")->fetch_row()[0];
      if (count($activeIds) >= max(10, intdiv($localActive, 2))) {
        $ids = array_keys($activeIds);
        $res = $this->link->query("SELECT people_id FROM people WHERE people_exit = 0");
        $gone = [];
        while ($r = $res->fetch_row()) if (!isset($activeIds[$r[0]])) $gone[] = $r[0];
        foreach (array_chunk($gone, 200) as $chunk) {
          Database::run($this->link, "UPDATE people SET people_exit = 1 WHERE people_id IN (" . Database::placeholders(count($chunk)) . ")", $chunk);
          $st["exited_missing"] += $this->rowCount();
        }
      } else {
        $st["warning"] = "รายชื่อที่ได้น้อยผิดปกติ จึงไม่ปิดบัญชีผู้ที่ไม่อยู่ในรายชื่อ";
      }
    }
    if (!$serverTime) throw new RmsSyncError("no_server_time", "RVC-ONE ไม่ส่ง server_time มา");
    $this->settings->setSetting(self::sinceKey("people"), $serverTime);
    return $st;
  }

  // ---------------------------------------------------------------- people_pro
  private function sync_people_pro(bool $full): array
  {
    $rows = [];
    $this->fetchAll(["res" => "people_pro"], function ($j) use (&$rows) {
      foreach ((array)($j["data"] ?? []) as $r) {
        $id = is_array($r) ? self::validPeopleId($r["people_id"] ?? null) : null;
        if ($id === null) continue;
        $key = [$id, self::int($r["people_stagov_id"] ?? 0), self::int($r["people_dep_id"] ?? 0), self::schoolId($r["school_id"] ?? null)];
        $rows[implode("|", $key)] = $key;
      }
    });
    if (!$rows) throw new RmsSyncError("empty", "RVC-ONE ส่งรายการตำแหน่ง/สังกัดมาว่าง จึงไม่ล้างข้อมูลเดิม");
    $before = (int)$this->link->query("SELECT COUNT(*) FROM people_pro")->fetch_row()[0];
    $this->link->begin_transaction();
    $this->link->query("DELETE FROM people_pro");
    foreach (array_chunk(array_values($rows), 200) as $chunk) {
      $params = [];
      foreach ($chunk as $k) array_push($params, ...$k);
      Database::run($this->link, "INSERT INTO people_pro (people_id, people_stagov_id, people_dep_id, school_id, people_id_update) VALUES "
        . implode(", ", array_fill(0, count($chunk), "(?, ?, ?, ?, '')")), $params);
    }
    $this->link->commit();
    return ["received" => count($rows), "before" => $before];
  }

  // ---------------------------------------------------------------- people_late
  private function sync_people_late(bool $full): array
  {
    $since = $full ? null : $this->settings->getSetting(self::sinceKey("people_late"));
    $st = ["received" => 0, "inserted" => 0, "updated" => 0, "removed" => 0];
    $serverTime = null;
    $hasDetail = null;
    $this->fetchAll(["res" => "people_late", "limit" => $this->pageLimit] + ($since ? ["since" => $since] : []), function ($j, $isFirst) use (&$st, &$serverTime, &$hasDetail) {
      $serverTime ??= (string)($j["server_time"] ?? "");
      $this->link->begin_transaction();
      foreach ((array)($j["removed"] ?? []) as $rm) {
        if (!is_array($rm) || !is_numeric($rm["people_late_id"] ?? null)) continue;
        Database::run($this->link, "DELETE FROM people_late WHERE people_late_id = ?", [(int)$rm["people_late_id"]]);
        $st["removed"] += $this->rowCount();
      }
      foreach ((array)($j["data"] ?? []) as $r) {
        if (!is_array($r) || !is_numeric($r["people_late_id"] ?? null)) continue;
        $lid = (int)$r["people_late_id"];
        $pid = self::validPeopleId($r["people_id"] ?? null);
        $sd = self::date($r["startdate"] ?? null);
        $ed = self::date($r["enddate"] ?? null) ?? $sd;
        if ($pid === null || $sd === null) continue;
        $st["received"]++;
        $detail = array_key_exists("detail1", $r) || array_key_exists("detail2", $r);
        $hasDetail ??= $detail;
        $base = [$pid, self::int($r["rar_id"] ?? 0), $sd, $ed, is_numeric($r["sumdays"] ?? null) ? (float)$r["sumdays"] : 0.0];
        $d1 = (string)($r["detail1"] ?? "");
        $d2 = (string)($r["detail2"] ?? "");
        $exists = Database::run($this->link, "SELECT 1 FROM people_late WHERE people_late_id = ? LIMIT 1", [$lid])->fetch_row();
        if ($exists) {
          $sql = "UPDATE people_late SET people_id = ?, rar_id = ?, startdate = ?, enddate = ?, sumdays = ?" . ($detail ? ", detail1 = ?, detail2 = ?" : "") . " WHERE people_late_id = ?";
          Database::run($this->link, $sql, [...$base, ...($detail ? [$d1, $d2] : []), $lid]);
          if ($this->rowCount() > 0) $st["updated"]++;
        } else {
          Database::run($this->link, "INSERT INTO people_late (people_id, rar_id, startdate, enddate, sumdays, detail1, detail2, people_late_id, school_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [...$base, $d1, $d2, $lid, self::schoolId(null)]);
          $st["inserted"]++;
        }
      }
      $this->link->commit();
    });
    if (!$serverTime) throw new RmsSyncError("no_server_time", "RVC-ONE ไม่ส่ง server_time มา");
    $this->settings->setSetting(self::sinceKey("people_late"), $serverTime);
    if ($hasDetail === false) $st["no_detail"] = 1;
    return $st;
  }

  private function rowCount(): int
  {
    return (int)$this->link->query("SELECT ROW_COUNT()")->fetch_row()[0];
  }

  // ---------------------------------------------------------------- สำหรับหน้าผู้ดูแล
  function runs(int $limit = 10): array
  {
    return Database::run($this->link, "SELECT * FROM rms_sync_runs ORDER BY id DESC LIMIT " . max(1, $limit))->fetch_all(MYSQLI_ASSOC);
  }

  function lastSince(): array
  {
    return [
      "people" => $this->settings->getSetting(self::sinceKey("people")),
      "people_late" => $this->settings->getSetting(self::sinceKey("people_late")),
    ];
  }
}

class RmsSyncError extends RuntimeException
{
  public string $errorCode;

  function __construct(string $code, string $message)
  {
    parent::__construct($message);
    $this->errorCode = $code;
  }
}
