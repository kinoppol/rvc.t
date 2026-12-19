<?php
/**
 * สิทธิ์หลังเข้าสู่ระบบ: รวมบทบาทหลักตามตำแหน่ง (ครู/ผู้บริหาร/หัวหน้างาน) กับระบบที่ได้รับมอบหมายเป็น
 * "ผู้ช่วยงาน" (people_system) ไว้ใน session เดียว ผู้ใช้เห็นทุกเมนูที่ใช้ได้โดยไม่ต้องสลับบทบาท
 * - sess_system: level 1 = หัวหน้า/ผู้ดูแลระบบนั้น, level 2 = ผู้ช่วยงาน (ระบบที่เป็นทั้งสองแบบนับเป็น level 1)
 */
class Role
{
  const MAIN = "main";
  const HELPER = "helper";
  const MAIN_KEYS = ["sess_admin", "sess_system", "sess_teacher", "sess_boss", "sess_boss_name", "sess_boss_dep_id", "sess_employee"];

  /** เรียกหลังเข้าสู่ระบบสำเร็จ: เพิ่มระบบที่เป็นผู้ช่วยงานเข้าไปในสิทธิ์ของผู้ใช้ */
  static function init(): void
  {
    $systems = self::merge($_SESSION["sess_system"] ?? [], self::helperSystems((string)($_SESSION["sess_id"] ?? "")));
    if ($systems) {
      $_SESSION["sess_system"] = $systems;
      $_SESSION["sess_admin"] = true;
    }
    unset($_SESSION["role_main"], $_SESSION["role_helper"], $_SESSION["sess_role"]);
  }

  /** รวมรายการระบบ: ไม่ซ้ำ ถ้าเป็นทั้งหัวหน้าและผู้ช่วยในระบบเดียวกันใช้สิทธิ์หัวหน้า */
  static function merge(array $main, array $helper): array
  {
    $out = [];
    foreach (array_merge($main, $helper) as $s) {
      $id = (string)$s["system_id"];
      if (!isset($out[$id]) || (int)$s["level"] < (int)$out[$id]["level"]) $out[$id] = $s;
    }
    return array_values($out);
  }

  static function helperSystems(string $peopleId): array
  {
    if ($peopleId === "") return [];
    $systems = [];
    $res = (new People_system())->get_people_system_admin($peopleId);
    while ($res && ($d = $res->fetch_object())) {
      $systems[] = ["system_depgroup_id" => $d->people_depgroup_id, "system_id" => $d->people_dep_id,
        "system" => $d->people_dep_name, "has_item" => $d->has_item, "level" => 2];
    }
    return $systems;
  }

  /** ระบบที่ผู้ใช้มีสิทธิ์ตามรหัสแผนก/งาน (null ถ้าไม่มีสิทธิ์) */
  static function system($peopleDepId): ?array
  {
    foreach ($_SESSION["sess_system"] ?? [] as $s) {
      if ((string)$s["system_id"] === (string)$peopleDepId) return $s;
    }
    return null;
  }

  /** session เก่าที่ยังแยกบทบาทอยู่ (ก่อนอัปเดต): รวมให้เป็นแบบใหม่ */
  static function upgradeSession(): void
  {
    if (!isset($_SESSION["role_main"])) return;
    $main = $_SESSION["role_main"];
    $helper = $_SESSION["role_helper"] ?? [];
    foreach (self::MAIN_KEYS as $k) unset($_SESSION[$k]);
    foreach ($main as $k => $v) $_SESSION[$k] = $v;
    $systems = self::merge($_SESSION["sess_system"] ?? [], $helper);
    if ($systems) {
      $_SESSION["sess_system"] = $systems;
      $_SESSION["sess_admin"] = true;
    }
    unset($_SESSION["role_main"], $_SESSION["role_helper"], $_SESSION["sess_role"]);
  }
}
