<?php
/**
 * โครงเมนูผู้ดูแลระบบชุดเดียว (เมนูด้านข้าง + แท็บในแต่ละหน้า) — หน้าอยู่ใน system/?p=<tab>
 * แท็บที่มี "frag" เป็นหน้าเดิมของระบบหลัก (pages/...) โหลดมาแสดงในหน้าผู้ดูแล
 */
class AdminNav
{
  const SECTIONS = [
    "home" => ["icon" => "fa-gauge", "label" => "ภาพรวมระบบ", "tabs" => [
      "home" => ["label" => "ภาพรวม", "icon" => "fa-gauge"],
    ]],
    "data" => ["icon" => "fa-table-list", "label" => "ข้อมูลพื้นฐาน", "tabs" => [
      "data_system" => ["label" => "ระบบงาน", "icon" => "fa-gears", "frag" => "pages/super/system.php"],
      "data_budget" => ["label" => "ปีงบประมาณ", "icon" => "fa-coins", "frag" => "pages/super/budget.php"],
      "data_edu" => ["label" => "ภาคเรียน / ปีการศึกษา", "icon" => "fa-calendar-days", "frag" => "pages/super/edu.php"],
      "data_dep" => ["label" => "แผนก / งาน", "icon" => "fa-sitemap", "frag" => "pages/super/people_dep.php"],
    ]],
    "people" => ["icon" => "fa-users-gear", "label" => "บุคลากรและสิทธิ์", "tabs" => [
      "people_list" => ["label" => "บุคลากร", "icon" => "fa-users", "frag" => "pages/super/personnel.php"],
      "people_helper" => ["label" => "ผู้ช่วยปฏิบัติงาน", "icon" => "fa-user-gear", "frag" => "pages/admin/people_system.php?people_dep_id=0"],
      "admins" => ["label" => "ผู้ดูแลระบบ", "icon" => "fa-user-shield"],
      "impersonate" => ["label" => "สวมสิทธิ์ผู้ใช้", "icon" => "fa-user-secret"],
    ]],
    "rvcone" => ["icon" => "fa-id-badge", "label" => "RVC-ONE / RMS", "tabs" => [
      "rvcone" => ["label" => "สถานะและการซิงค์", "icon" => "fa-rotate"],
      "rvcone_login" => ["label" => "รูปแบบการลงชื่อเข้าใช้", "icon" => "fa-door-open"],
      "rvcone_rms" => ["label" => "ข้อมูลจาก RMS", "icon" => "fa-database"],
      "rvcone_settings" => ["label" => "ตั้งค่าการเชื่อมต่อ", "icon" => "fa-gear"],
    ]],
    "maint" => ["icon" => "fa-screwdriver-wrench", "label" => "บำรุงรักษาระบบ", "tabs" => [
      "update" => ["label" => "อัปเดตระบบ", "icon" => "fa-cloud-arrow-down"],
      "migrations" => ["label" => "Migrations ฐานข้อมูล", "icon" => "fa-database"],
      "backup" => ["label" => "สำรอง / ย้ายข้อมูล", "icon" => "fa-box-archive"],
      "log" => ["label" => "ประวัติการดำเนินการ", "icon" => "fa-clock-rotate-left"],
      "install" => ["label" => "ตัวติดตั้ง", "icon" => "fa-up-right-from-square", "href" => "../install.php"],
    ]],
  ];

  /** หมวดของแท็บ */
  static function section(string $tab): ?string
  {
    foreach (self::SECTIONS as $key => $s) if (isset($s["tabs"][$tab])) return $key;
    return null;
  }

  static function tab(string $tab): ?array
  {
    $sec = self::section($tab);
    return $sec ? self::SECTIONS[$sec]["tabs"][$tab] : null;
  }

  /** แท็บแรกของหมวด (ปลายทางของเมนูด้านข้าง) */
  static function firstTab(string $section): string
  {
    return (string)array_key_first(self::SECTIONS[$section]["tabs"]);
  }
}
