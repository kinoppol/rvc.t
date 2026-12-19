<?php
/**
 * บทบาทหลังเข้าสู่ระบบ: "ครู" (บทบาทหลักตามตำแหน่ง) กับ "ผู้ช่วยงาน" (ระบบที่ได้รับมอบหมายใน people_system)
 * ผู้ใช้ที่มีทั้งสองบทบาทสลับไป-มาได้ โดยไม่ต้องออกจากระบบ
 */
class Role
{
  const MAIN = "main";
  const HELPER = "helper";
  const MAIN_KEYS = ["sess_admin", "sess_system", "sess_teacher", "sess_boss", "sess_boss_name", "sess_boss_dep_id", "sess_employee"];

  /** เรียกหลังเข้าสู่ระบบสำเร็จ: เก็บสิทธิ์บทบาทหลักและหาระบบที่เป็นผู้ช่วยงาน */
  static function init(): void
  {
    $main = [];
    foreach (self::MAIN_KEYS as $k) {
      if (array_key_exists($k, $_SESSION)) $main[$k] = $_SESSION[$k];
    }
    $_SESSION["role_main"] = $main;
    $_SESSION["role_helper"] = self::helperSystems((string)($_SESSION["sess_id"] ?? ""));
    $_SESSION["sess_role"] = self::MAIN;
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

  static function current(): string
  {
    return $_SESSION["sess_role"] ?? self::MAIN;
  }

  static function canSwitch(): bool
  {
    // บัญชีผู้ดูแลระบบล้วน (app_admins) ไม่มีบทบาทครู แต่บุคลากรที่ได้รับแต่งตั้งเป็นผู้ดูแลยังสลับบทบาทได้
    $app = (string)($_SESSION["sess_app_admin"] ?? "");
    return !empty($_SESSION["logged_in"]) && ($app === "" || str_starts_with($app, AppAdmin::STAFF_PREFIX))
      && isset($_SESSION["role_main"]) && !empty($_SESSION["role_helper"]);
  }

  static function switchTo(string $role): bool
  {
    if (!isset($_SESSION["role_main"])) return false;
    if ($role === self::HELPER) {
      if (empty($_SESSION["role_helper"])) return false;
      foreach (self::MAIN_KEYS as $k) unset($_SESSION[$k]);
      $_SESSION["sess_admin"] = true;
      $_SESSION["sess_system"] = $_SESSION["role_helper"];
      $_SESSION["sess_role"] = self::HELPER;
      return true;
    }
    if ($role === self::MAIN) {
      foreach (self::MAIN_KEYS as $k) unset($_SESSION[$k]);
      foreach ($_SESSION["role_main"] as $k => $v) $_SESSION[$k] = $v;
      $_SESSION["sess_role"] = self::MAIN;
      return true;
    }
    return false;
  }

  static function label(string $role): string
  {
    return $role === self::HELPER ? "ผู้ช่วยงาน" : (!empty($_SESSION["role_main"]["sess_boss"]) ? "ผู้บริหาร" : "ครู");
  }
}
