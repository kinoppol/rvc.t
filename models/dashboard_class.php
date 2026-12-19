<?php
/**
 * ตัวเลขและข้อมูลแผนภูมิของหน้า "ภาพรวมระบบ" (system/?p=home)
 * ทุกฟังก์ชันคืนค่าว่างแทนการโยน error — หน้าภาพรวมต้องเปิดได้เสมอ แม้บางตารางยังไม่มี
 */
class Dashboard
{
  /** ประเภทการลาที่แยกสีในแผนภูมิ (ที่เหลือรวมเป็น "อื่น ๆ") */
  const LEAVE_MAIN = ["ลาป่วย", "ลากิจส่วนตัว", "ไปราชการ"];
  const TH_MONTHS = ["ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."];

  private mysqli $link;

  function __construct()
  {
    $this->link = Database::connect();
  }

  private function rows(string $sql, array $params = []): array
  {
    try {
      $r = Database::run($this->link, $sql, $params);
      return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
    } catch (Throwable $e) {
      return [];
    }
  }

  private function one(string $sql, array $params = [])
  {
    $r = $this->rows($sql, $params);
    return $r ? reset($r[0]) : null;
  }

  static function monthLabel(string $ym): string
  {
    [$y, $m] = array_map("intval", explode("-", $ym));
    return self::TH_MONTHS[$m - 1] . " " . substr((string)($y + 543), 2);
  }

  /** ตัวเลขสรุปด้านบน */
  function tiles(array $sem): array
  {
    [$s, $e] = $sem;
    $leave = $this->rows("SELECT COUNT(*) n, COALESCE(SUM(sumdays),0) d FROM people_late WHERE enddate >= ? AND startdate <= ?", [$s, $e])[0] ?? ["n" => 0, "d" => 0];
    $eduId = $_SESSION["sess_edu_id"] ?? $this->one("SELECT edu_id FROM edus WHERE status = 1 LIMIT 1");
    $docs = $this->rows("SELECT COUNT(*) n, COUNT(DISTINCT people_id) p FROM people_item WHERE edu_id = ?", [(int)$eduId])[0] ?? ["n" => 0, "p" => 0];
    return [
      "people" => (int)$this->one("SELECT COUNT(*) FROM people WHERE people_exit = 0"),
      "users7" => (int)$this->one("SELECT COUNT(DISTINCT actor) FROM app_audit_log WHERE action IN ('login','sso_login') AND result = 'ok' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)"),
      "logins7" => (int)$this->one("SELECT COUNT(*) FROM app_audit_log WHERE action IN ('login','sso_login') AND result = 'ok' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)"),
      "leave_n" => (int)$leave["n"],
      "leave_days" => (float)$leave["d"],
      "docs_n" => (int)$docs["n"],
      "docs_people" => (int)$docs["p"],
      "acting_now" => $this->rows("SELECT p.people_name, p.people_surname, a.enddate FROM acting a LEFT JOIN people p ON p.people_id = a.people_id WHERE CURDATE() BETWEEN a.startdate AND a.enddate ORDER BY a.startdate DESC"),
    ];
  }

  /** การลารายเดือน 12 เดือนล่าสุด แยกประเภท: [["ym"=>"2026-01","label"=>"ม.ค. 69","by"=>[ชื่อประเภท=>จำนวน]], ...] */
  function leaveByMonth(): array
  {
    $start = date("Y-m-01", strtotime("first day of -11 months"));
    $data = $this->rows("SELECT DATE_FORMAT(pl.startdate, '%Y-%m') ym, r.rar_name, COUNT(*) n FROM people_late pl LEFT JOIN rar r ON r.rar_id = pl.rar_id WHERE pl.startdate >= ? GROUP BY ym, r.rar_name", [$start]);
    $months = [];
    for ($i = 11; $i >= 0; $i--) {
      $ym = date("Y-m", strtotime("first day of -$i months"));
      $months[$ym] = ["ym" => $ym, "label" => self::monthLabel($ym), "by" => array_fill_keys(array_merge(self::LEAVE_MAIN, ["อื่น ๆ"]), 0)];
    }
    foreach ($data as $r) {
      if (!isset($months[$r["ym"]])) continue;
      $k = in_array($r["rar_name"], self::LEAVE_MAIN, true) ? $r["rar_name"] : "อื่น ๆ";
      $months[$r["ym"]]["by"][$k] += (int)$r["n"];
    }
    return array_values($months);
  }

  /** การลาในช่วงภาคเรียนตามประเภท [[label, value(รายการ), days]] */
  function leaveByType(array $sem): array
  {
    [$s, $e] = $sem;
    return array_map(fn($r) => ["label" => $r["rar_name"] ?: "ไม่ระบุ", "value" => (int)$r["n"], "days" => (float)$r["d"]],
      $this->rows("SELECT r.rar_name, COUNT(*) n, COALESCE(SUM(pl.sumdays),0) d FROM people_late pl LEFT JOIN rar r ON r.rar_id = pl.rar_id WHERE pl.enddate >= ? AND pl.startdate <= ? GROUP BY r.rar_name ORDER BY n DESC", [$s, $e]));
  }

  /** ผู้เข้าใช้งานรายวัน 14 วัน (จำนวนคนไม่ซ้ำต่อวัน) */
  function loginsByDay(): array
  {
    $data = [];
    foreach ($this->rows("SELECT DATE(created_at) d, COUNT(DISTINCT actor) n FROM app_audit_log WHERE action IN ('login','sso_login') AND result = 'ok' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY d") as $r) {
      $data[$r["d"]] = (int)$r["n"];
    }
    $out = [];
    for ($i = 13; $i >= 0; $i--) {
      $d = date("Y-m-d", strtotime("-$i days"));
      $out[] = ["date" => $d, "label" => (int)date("j", strtotime($d)) . " " . self::TH_MONTHS[(int)date("n", strtotime($d)) - 1], "value" => $data[$d] ?? 0];
    }
    return $out;
  }

  /** การส่งเอกสารในภาคเรียนปัจจุบัน: จำนวนผู้ส่งต่อรายการเอกสาร (มากสุด 8 รายการ) */
  function docsByItem(): array
  {
    $eduId = $_SESSION["sess_edu_id"] ?? $this->one("SELECT edu_id FROM edus WHERE status = 1 LIMIT 1");
    return array_map(fn($r) => ["label" => $r["item"] ?: "ไม่ระบุ", "value" => (int)$r["n"]],
      $this->rows("SELECT i.item, COUNT(DISTINCT pi.people_id) n FROM items i LEFT JOIN people_item pi ON pi.item_id = i.item_id AND pi.edu_id = i.edu_id WHERE i.edu_id = ? AND i.status = 1 GROUP BY i.item_id, i.item ORDER BY n DESC, i.item LIMIT 8", [(int)$eduId]));
  }

  /** สำรองข้อมูลครั้งล่าสุด */
  function lastBackup(): ?array
  {
    return $this->rows("SELECT actor, created_at FROM app_audit_log WHERE action = 'backup_export' AND result = 'ok' ORDER BY id DESC LIMIT 1")[0] ?? null;
  }
}
