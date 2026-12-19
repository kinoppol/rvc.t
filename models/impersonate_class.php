<?php
/**
 * ผู้ดูแลระบบ "สวมสิทธิ์" บุคลากร: เห็นและใช้งานระบบเหมือนบุคลากรคนนั้นเข้าสู่ระบบเอง
 * - session ของผู้ดูแลถูกเก็บไว้ใน $_SESSION["imp"]["origin"] และคืนกลับเมื่อเลิกสวมสิทธิ์
 * - ระหว่างสวมสิทธิ์จะไม่ได้สิทธิ์ผู้ดูแลระบบ (แม้บุคลากรคนนั้นจะเป็นผู้ดูแล) จึงสวมสิทธิ์ซ้อนหรือเข้าหน้า system/ ไม่ได้
 * - บันทึกการเริ่ม/เลิกใน app_audit_log และ audit ระหว่างนั้นระบุชื่อผู้ดูแลตัวจริง
 */
class Impersonate
{
  /** ค่าใน session ที่ไม่ผูกกับผู้ใช้ (ภาคเรียน ปีงบ CSRF) คงไว้ทั้งสองฝั่ง */
  const KEEP = ["_csrf", "sess_edu_id", "sess_edu", "sess_budget_id", "sess_budget", "sess_pa_id"];
  const MAX_SECONDS = 4 * 3600;

  static function active(): bool
  {
    return !empty($_SESSION["imp"]["origin"]);
  }

  /** ผู้ดูแลตัวจริง (เช่น admin หรือ people:1234) */
  static function actor(): string
  {
    return (string)($_SESSION["imp"]["actor"] ?? "");
  }

  static function info(): ?array
  {
    return self::active() ? $_SESSION["imp"] : null;
  }

  /** บุคลากรที่สวมสิทธิ์ได้: ยังทำงานอยู่และมีตำแหน่งใน people_pro (เข้าสู่ระบบได้จริง) */
  static function candidates(): array
  {
    return Database::connect()->query("SELECT p.people_id, TRIM(p.people_name) people_name, TRIM(p.people_surname) people_surname,
        GROUP_CONCAT(DISTINCT st.people_stagov_name ORDER BY st.people_stagov_id SEPARATOR ', ') positions
      FROM people p JOIN people_pro pp ON pp.people_id = p.people_id
      LEFT JOIN people_stagov st ON st.people_stagov_id = pp.people_stagov_id
      WHERE p.people_exit = 0
      GROUP BY p.people_id, p.people_name, p.people_surname
      ORDER BY p.people_name, p.people_surname")->fetch_all(MYSQLI_ASSOC);
  }

  /** เริ่มสวมสิทธิ์ คืนข้อความผิดพลาด หรือ null ถ้าสำเร็จ */
  static function start(string $peopleId): ?string
  {
    if (!Security::isAppAdmin()) return "เฉพาะผู้ดูแลระบบ";
    if (self::active()) return "กำลังสวมสิทธิ์ผู้ใช้อื่นอยู่ กรุณากลับเป็นผู้ดูแลก่อน";
    $peopleId = preg_replace('/\D/', "", $peopleId);
    if ($peopleId === "") return "กรุณาเลือกบุคลากร";
    $res = (new People())->find_for_login($peopleId);
    $row = $res ? $res->fetch_object() : null;
    if (!$row) return "ไม่พบบุคลากรที่เลือก หรือบุคลากรพ้นสภาพ / ไม่มีตำแหน่งในระบบ";

    $actor = (string)$_SESSION["sess_app_admin"];
    $origin = $_SESSION;
    unset($origin["_csrf"], $origin["sys_flash"]);
    foreach (array_keys($_SESSION) as $k) if (!in_array($k, self::KEEP, true)) unset($_SESSION[$k]);
    Security::onLogin();
    $_SESSION["imp"] = ["origin" => $origin, "actor" => $actor, "actor_name" => (string)($origin["sess_name"] ?? $actor),
      "people_id" => (string)$row->people_id, "started" => time()];
    People::beginSession($row); // applyStaffAdmin ข้ามสิทธิ์ผู้ดูแลระหว่างสวมสิทธิ์
    AppAdmin::audit("impersonate_start", "ok", ["people_id" => (string)$row->people_id, "name" => $_SESSION["sess_name"] ?? ""]);
    return null;
  }

  /** เลิกสวมสิทธิ์และคืน session ของผู้ดูแล */
  static function stop(string $reason = "manual"): bool
  {
    if (!self::active()) return false;
    $imp = $_SESSION["imp"];
    AppAdmin::audit("impersonate_stop", "ok", ["people_id" => $imp["people_id"], "reason" => $reason,
      "minutes" => (int)round((time() - (int)$imp["started"]) / 60)]);
    $keep = array_intersect_key($_SESSION, array_flip(self::KEEP));
    $_SESSION = $imp["origin"];
    foreach ($keep as $k => $v) $_SESSION[$k] = $v;
    Security::onLogin();
    // สิทธิ์ผู้ดูแลอาจถูกถอนระหว่างนั้น
    if (!empty($_SESSION["sess_app_admin"])) AppAdmin::revalidateStaffAdmin();
    return true;
  }

  /** เรียกทุก request: หมดเวลาแล้วกลับเป็นผู้ดูแลอัตโนมัติ */
  static function enforceTimeout(): void
  {
    if (self::active() && time() - (int)$_SESSION["imp"]["started"] > self::MAX_SECONDS) self::stop("timeout");
  }
}
