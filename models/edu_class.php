<?php
class Edu {
  private $table = 'edus';
  private $pk = "edu_id";
  private $link;
  private $fields = "edu_id, edu, status";

  function __construct() {
    $this->link = Database::connect();
  }

  /** มีคอลัมน์ startdate/enddate แล้วหรือยัง (ก่อนรัน migration 20261222_000001_edu_dates) */
  function hasDates(): bool {
    static $has = null;
    if ($has === null) {
      $r = Database::run($this->link, "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'edus' AND COLUMN_NAME = 'startdate'", []);
      $has = (int)$r->fetch_row()[0] > 0;
    }
    return $has;
  }

  /**
   * ช่วงวันที่ของภาคเรียน [start, end, estimated] — ใช้ค่าที่บันทึกไว้ ถ้าไม่มีประมาณจากชื่อ เช่น "2/2569"
   * ภาค 1 = 16 พ.ค.–31 ต.ค., ภาค 2 = 1 พ.ย.–15 มี.ค. ปีถัดไป, ภาค 3/S (ฤดูร้อน) = 16 มี.ค.–15 พ.ค. ปีถัดไป
   */
  /** ช่วงวันที่ของภาคเรียนปัจจุบัน [start, end] — อ่านจากฐานข้อมูลทุกครั้ง (ผู้ดูแลแก้วันที่แล้วเห็นผลทันที) */
  static function current(): array {
    try {
      $row = (new self())->getActive()->fetch_object();
    } catch (Throwable $e) {
      $row = null;
    }
    [$s, $e] = $row ? self::range((string)$row->edu, $row->startdate ?? null, $row->enddate ?? null) : self::range((string)($_SESSION["sess_edu"] ?? ""));
    return [$s ?: date("Y-m-d", strtotime("-6 months")), $e ?: date("Y-m-d")];
  }

  /** ตัวกรอง "ตั้งแต่ … ถึง …" (ค่าเริ่มต้น = ภาคเรียนปัจจุบัน) ใช้คู่กับ bindDateRange() ใน script.js */
  static function rangeFilterHtml(): string {
    [$s, $e] = self::current();
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
    $edu = $h($_SESSION["sess_edu"] ?? "");
    return '<div class="text-right date-range" title="ค่าเริ่มต้น: ภาคเรียน ' . $edu . '">'
      . '<label for="min">ตั้งแต่</label> <input type="date" id="min" data-no-default value="' . $h($s) . '" class="border rounded-md">'
      . ' <label for="max">ถึง</label> <input type="date" id="max" data-no-default value="' . $h($e) . '" class="border rounded-md">'
      . ' <label for="rarFilter" class="ml-2">ประเภท</label> <select id="rarFilter" class="border rounded-md"><option value="">ทุกประเภท</option></select>'
      . ' <button type="button" class="date-range-all text-blue-600 hover:underline ml-1">ทั้งหมด</button>'
      . '</div>';
  }

  static function range(string $edu, ?string $start = null, ?string $end = null): array {
    $est = [null, null];
    if (preg_match('~^\s*([123sS])\s*/\s*(\d{4})\s*$~', $edu, $m)) {
      $y = (int)$m[2] - 543;
      switch (strtoupper($m[1])) {
        case "1": $est = ["$y-05-16", "$y-10-31"]; break;
        case "2": $est = ["$y-11-01", ($y + 1) . "-03-15"]; break;
        default:  $est = [($y + 1) . "-03-16", ($y + 1) . "-05-15"];
      }
    }
    $valid = fn($d) => is_string($d) && preg_match('~^\d{4}-\d{2}-\d{2}$~', $d) && $d !== "0000-00-00";
    $s = $valid($start) ? $start : $est[0];
    $e = $valid($end) ? $end : $est[1];
    return [$s, $e, !($valid($start) && $valid($end))];
  }

  function get($id = null) {
    if (is_null($id)):
      [$sql, $params] = ["select e.edu_id, e.edu, e.status, b.budget from edus e left join budget b on e.budget_id = b.budget_id where e.status = 1", []];
    else:
      [$sql, $params] = ["select e.edu_id, e.edu, e.status, b.budget from edus e left join budget b on e.budget_id = b.budget_id where e.edu_id = ? and e.status = 1", [$id]];
    endif;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function getAdmin() {
    [$sql, $params] = ["select e.*, b.budget from edus e left join budget b on e.budget_id = b.budget_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  //bootstrap.php
  function getActive() {
    [$sql, $params] = ["select * from $this->table where status = 1", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_all() {
    [$sql, $params] = ["select $this->fields from $this->table", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // จำเป็นต้องส่งค่า ID (auto_increment) กลับด้วย
  function save($id, $_edu, $budget_id, $startdate = null, $enddate = null) {
    $dates = $this->hasDates();
    if (is_null($id))
      [$sql, $params] = $dates
        ? ["insert into $this->table (edu, status, budget_id, startdate, enddate) values (?, 0, ?, ?, ?)", ["$_edu", $budget_id, $startdate, $enddate]]
        : ["insert into $this->table (edu, status, budget_id) values (?, 0, ?)", ["$_edu", $budget_id]];
    else
      [$sql, $params] = $dates
        ? ["update $this->table set edu = ?, budget_id = ?, startdate = ?, enddate = ? where $this->pk = ?", ["$_edu", $budget_id, $startdate, $enddate, $id]]
        : ["update $this->table set edu = ?, budget_id = ? where $this->pk = ?", ["$_edu", $budget_id, $id]];
    try {
      $result = Database::run($this->link, $sql, $params ?? []);
      if (is_null($id))
        return json_encode($result ? ["success" => true, "insert_id" => $this->link->insert_id] : ["success" => false]);
      else
        return json_encode($result ? ["success" => true] : ["success" => false]);
    } catch (\Throwable $th) {
      return false;
    }
  }

  function chStatus($id) {
    // $this->link->query("update $this->table set status = 0");
    [$sql, $params] = ["update $this->table set status = abs(status - 1) where $this->pk = ?", [$id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }
}