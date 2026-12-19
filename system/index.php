<?php
/**
 * หน้าผู้ดูแลระบบ: เข้าสู่ระบบ, Migrations, อัปเดตระบบจาก git, บัญชีผู้ดูแล, ประวัติการดำเนินการ
 * ทุกหน้า (ยกเว้น login) จำกัดเฉพาะผู้ดูแลระบบที่สร้างจาก install.php
 */
require_once __DIR__ . "/../auto_load.php";
require_once __DIR__ . "/layout.php";

const BASE = "../";
$p = (string)($_GET["p"] ?? "home");
$isPost = $_SERVER["REQUEST_METHOD"] === "POST";


/** เหตุที่ยังเปิดโหมด "RVC-ONE เท่านั้น" ไม่ได้ (null = เปิดได้) */
function rvcone_sso_only_blocker(): ?string
{
  if (!RvcOne::configured()) return "ยังตั้งค่าการเชื่อมต่อ RVC-ONE ไม่ครบ (client_secret)";
  if (!RvcOne::ssoAvailable()) return "ยังไม่ได้เปิดปุ่ม “ลงชื่อเข้าใช้ผ่านระบบ RVC-ONE”";
  if (RvcOne::settings()["redirect_uri"] !== rvcone_app_base() . "auth/callback.php") return "redirect_uri ยังไม่ตรงกับ URL ของเครื่องนี้";
  if ((new AppAdmin())->count() < 1) return "ต้องมีบัญชีผู้ดูแลระบบ (ชื่อผู้ใช้/รหัสผ่าน) ที่เปิดใช้งานอย่างน้อย 1 บัญชี ไว้เข้าระบบเมื่อ RVC-ONE มีปัญหา";
  return null;
}

/** สรุปผลการดึงข้อมูล RMS หนึ่ง resource เป็นข้อความ */
function rms_sync_line(string $res, array $r, bool $withLabel = true): string
{
  $label = $withLabel ? (RmsSync::LABELS[$res] ?? $res) . ": " : "";
  if ($r["status"] === "skipped") return "{$label}ข้าม — " . ($r["error"] ?? "");
  if ($r["status"] === "fail") return "{$label}ล้มเหลว — " . ($r["error"] ?? "");
  $parts = [];
  $names = ["received" => "รับ", "inserted" => "เพิ่ม", "updated" => "แก้ไข", "removed" => "ลบ", "exited" => "พ้นสภาพ", "exited_missing" => "ไม่อยู่ใน RMS แล้ว"];
  foreach ($names as $k => $n) if (isset($r[$k]) && ($r[$k] || $k === "received")) $parts[] = "$n " . number_format($r[$k]);
  return $label . implode(" · ", $parts) . (!empty($r["no_detail"]) ? " (ไม่ได้รับรายละเอียดการลา)" : "") . (!empty($r["warning"]) ? " ⚠ " . $r["warning"] : "");
}

/** URL ฐานของแอปบนเครื่องนี้ (เช่น https://t.rvc.ac.th/web/) */
function rvcone_app_base(): string
{
  $scheme = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https") ? "https" : "http";
  return $scheme . "://" . ($_SERVER["HTTP_HOST"] ?? "localhost") . rtrim(str_replace("\\", "/", dirname(dirname($_SERVER["SCRIPT_NAME"]))), "/") . "/";
}

function go(string $p, array $q = []): void
{
  header("Location: ?" . http_build_query(["p" => $p] + $q));
  exit;
}

function flash(string $type, string $message, string $detail = ""): void
{
  $_SESSION["sys_flash"] = ["type" => $type, "message" => $message, "detail" => $detail];
}

function take_flash(): ?array
{
  $f = $_SESSION["sys_flash"] ?? null;
  unset($_SESSION["sys_flash"]);
  return $f;
}

/**
 * เมนูด้านข้างชุดเดียวกับหน้าหลัก (เมนูของผู้ใช้ งานที่รับผิดชอบ และผู้ดูแลระบบ) เพื่อไม่ให้เมนูเปลี่ยนไปมา
 * ลิงก์หน้าของระบบหลักเปิดผ่าน ../?page=… ส่วนลิงก์ system/?p=… เป็นหน้าในโฟลเดอร์นี้
 */
function sidebar(string $active): string
{
  $cwd = getcwd();
  chdir(__DIR__ . "/.."); // ไฟล์เมนูใช้ path จากโฟลเดอร์หลัก
  ob_start();
  if (!isset($_SESSION["sess_edu_id"])) {
    try { require "bootstrap.php"; } catch (Throwable $e) {} // ภาคเรียน/ปีงบปัจจุบัน (เหมือน index.php)
  }
  include "pages/sidebar_top.php";
  if (!empty($_SESSION["logged_in"])) {
    if (isset($_SESSION["sess_boss"])) include "pages/menu_boss.php";
    if (isset($_SESSION["sess_teacher"])) include "pages/menu_teacher.php";
    if (isset($_SESSION["sess_employee"])) include "pages/menu_employee.php";
    if (isset($_SESSION["sess_admin"])) include "pages/menu_admin.php";
  }
  if (Security::isAppAdmin()) include "pages/menu_system.php";
  $h = (string)ob_get_clean();
  chdir($cwd);
  return preg_replace_callback('/<a class="([^"]*)" href="([^"]*)"/', function ($m) use ($active) {
    [$cls, $href] = [html_entity_decode($m[1]), html_entity_decode($m[2])];
    if (str_starts_with($href, "system/")) {
      $href = substr($href, 7);
      if ($href === "?p=" . $active) $cls = str_replace("hover:text-red-900", "menu-active text-red-900 font-bold", $cls);
    } elseif (str_starts_with($href, "pages/")) {
      $href = "../?page=" . rawurlencode($href);
    } elseif (!preg_match('~^([a-z]+:|/|#|\.\./)~i', $href)) {
      $href = "../" . $href; // ไฟล์อื่นในโฟลเดอร์หลัก เช่น install.php
    }
    $cls = trim(str_replace("link ", "", $cls . " "));
    return '<a class="' . e($cls) . '" href="' . e($href) . '"';
  }, $h);
}

/** แถบแท็บของหมวดที่หน้านี้อยู่ */
function tab_bar(string $active): string
{
  $sec = AdminNav::section($active);
  if (!$sec || count(AdminNav::SECTIONS[$sec]["tabs"]) < 2) return "";
  $h = '<nav class="admin-tabs flex flex-wrap gap-1 text-xs" role="tablist">';
  foreach (AdminNav::SECTIONS[$sec]["tabs"] as $key => $t) {
    $on = $key === $active;
    $href = $t["href"] ?? "?p=" . $key;
    $cls = $on ? "bg-white border-gray-300 text-cyan-800 font-bold -mb-px" : "border-transparent text-gray-600 hover:text-cyan-800 hover:bg-white/60";
    $h .= '<a role="tab" aria-selected="' . ($on ? "true" : "false") . '" href="' . e($href) . '"' . (isset($t["href"]) ? ' target="_blank"' : "")
      . ' class="px-3 py-2 rounded-t-md border border-b-0 ' . $cls . '"><i class="fa-solid ' . e($t["icon"]) . ' mr-1"></i>' . e($t["label"]) . '</a>';
  }
  return $h . '</nav>';
}

function page(string $title, string $active, callable $body, bool $app = false): void
{
  $sec = AdminNav::section($active);
  $heading = $sec ? AdminNav::SECTIONS[$sec]["label"] : $title;
  layout_head($heading, BASE, sidebar($sec ? AdminNav::firstTab($sec) : $active), $_SESSION["sess_name"] ?? "", "?p=logout", $app);
  $tabs = tab_bar($active);
  ob_start();
  alert_box(take_flash());
  $flash = ob_get_clean();
  ob_start();
  $body();
  $html = ob_get_clean();
  if ($tabs) {
    // มีแท็บ: ให้การ์ดแรกต่อกับแท็บตั้งแต่ HTML (ไม่ต้องรอ JS) และวางข้อความแจ้งผลไว้บนสุดของการ์ดนั้น
    $card = '<div class="bg-white rounded-lg shadow-lg p-4 mt-4">';
    $pos = strpos($html, $card);
    if ($pos !== false && trim(substr($html, 0, $pos)) === "") {
      $html = '<div class="bg-white rounded-lg rounded-tl-none shadow-lg p-4 tab-card">' . str_replace('mb-4', 'mb-3', $flash) . substr($html, $pos + strlen($card));
      $flash = "";
    }
    echo $tabs . '<div class="tab-panel">' . $flash . $html . '</div>';
  } else {
    echo $flash . $html;
  }
  layout_foot(BASE);
}

/** แท็บที่เป็นหน้าเดิมของระบบหลัก: โหลดเข้า #main (คำขอ AJAX ถูกเติม ../ ใน layout) */
function fragment_page(string $tab): void
{
  $t = AdminNav::tab($tab);
  page($t["label"], $tab, function () use ($t) {
    echo '<div class="relative"><div id="main"></div></div><script>window.ADMIN_FRAGMENT = ' . json_encode($t["frag"]) . ';</script>';
  }, true);
}

// ---------------------------------------------------------------- ตรวจ CSRF ทุก POST
if ($isPost && !Security::csrfValid()) {
  flash("error", "หน้าเว็บหมดอายุ กรุณาลองใหม่อีกครั้ง");
  go($p === "login" ? "login" : "home");
}

// ---------------------------------------------------------------- กำลังสวมสิทธิ์ผู้ใช้อื่น
if (Impersonate::active()) {
  if ($p === "impersonate_stop" && $isPost) {
    Impersonate::stop();
    flash("ok", "กลับเป็นผู้ดูแลระบบแล้ว");
    go("impersonate");
  }
  $imp = Impersonate::info();
  layout_head("กำลังสวมสิทธิ์ผู้ใช้", BASE);
  ?>
  <div class="bg-white shadow-md rounded px-8 py-8 my-4 w-full md:w-1/2 mx-auto text-center text-sm">
    <i class="fa-solid fa-user-secret fa-2x text-amber-600"></i>
    <p class="mt-3 font-semibold">ตอนนี้กำลังใช้งานในฐานะ <?= e($_SESSION["sess_name"] ?? "") ?></p>
    <p class="mt-1 text-xs text-gray-500">สวมสิทธิ์โดย <?= e($imp["actor_name"]) ?> — ต้องกลับเป็นผู้ดูแลก่อนจึงจะใช้หน้าผู้ดูแลระบบได้</p>
    <div class="mt-5 flex justify-center gap-3">
      <a href="../" class="<?= BTN_GRAY ?>"><i class="fa-solid fa-house"></i> ใช้งานต่อในฐานะผู้ใช้นี้</a>
      <form method="post" action="?p=impersonate_stop"><?= Security::csrfField() ?>
        <button class="<?= BTN_PRIMARY ?>"><i class="fa-solid fa-user-shield"></i> กลับเป็นผู้ดูแลระบบ</button></form>
    </div>
  </div>
  <?php
  layout_foot(BASE);
  exit;
}

// ---------------------------------------------------------------- login / logout
if ($p === "login") {
  if (Security::isAppAdmin()) go("home");
  $error = null;
  $username = trim((string)($_POST["username"] ?? ""));
  if ($isPost) {
    if (Security::loginBlocked("app_admin", $username)) {
      $error = "เข้าสู่ระบบผิดหลายครั้งเกินไป กรุณารอ 15 นาที";
    } else {
      $admin = new AppAdmin();
      $a = $admin->verify($username, (string)($_POST["password"] ?? ""));
      if ($a) {
        $admin->startSession($a);
        AppAdmin::audit("login", "ok");
        go((string)($_GET["next"] ?? "") === "install" ? "home" : "home");
      }
      Security::loginFailed("app_admin", $username);
      AppAdmin::audit("login", "fail", "username: " . $username);
      $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
    }
  }
  layout_head("เข้าสู่ระบบผู้ดูแล", BASE);
  ?>
  <div class="bg-white shadow-md rounded px-8 pt-8 pb-8 my-4 flex flex-col w-full md:w-1/2 mx-auto">
    <form method="post" class="mx-auto w-full md:w-2/3">
      <?= Security::csrfField() ?>
      <div class="text-center mb-6 text-cyan-800"><i class="fa-solid fa-user-shield fa-2x"></i>
        <p class="mt-2 font-semibold">ผู้ดูแลระบบ</p></div>
      <?php if ($error): ?><div class="mb-4 text-center text-red-600"><?= e($error) ?></div><?php endif ?>
      <div class="mb-4 text-center">
        <label class="block text-sm font-bold mb-2" for="username">ชื่อผู้ใช้</label>
        <input class="<?= INPUT ?> text-center" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
      </div>
      <div class="mb-6 text-center">
        <label class="block text-sm font-bold mb-2" for="password">รหัสผ่าน</label>
        <input class="<?= INPUT ?> text-center" id="password" name="password" type="password" autocomplete="current-password" required>
      </div>
      <div class="text-center"><button class="<?= BTN_GREEN ?>"><i class="fa-solid fa-right-to-bracket"></i> เข้าสู่ระบบ</button></div>
    </form>
  </div>
  <?php
  layout_foot(BASE);
  exit;
}

if (!Security::isAppAdmin()) {
  if ($isPost) http_response_code(403);
  go("login");
}

if ($p === "logout" && $isPost) {
  AppAdmin::audit("logout", "ok");
  $_SESSION = [];
  session_destroy();
  header("Location: ../");
  exit;
}

$actor = (string)$_SESSION["sess_app_admin"];

// ---------------------------------------------------------------- actions (POST → redirect)
if ($isPost) {
  switch ($p) {
    case "migrate_run":
      @set_time_limit(300);
      session_write_close();
      $r = (new Migrator())->migrate($actor);
      session_start();
      AppAdmin::audit("migrate", $r["ok"] ? "ok" : "fail", $r);
      if ($r["ok"]) flash("ok", $r["ran"] ? "รัน migration สำเร็จ " . count($r["ran"]) . " รายการ" : "ไม่มี migration ที่ค้าง", implode("\n", $r["ran"]));
      else flash("error", "รัน migration {$r["failed"]} ไม่สำเร็จ (รันสำเร็จก่อนหน้า " . count($r["ran"]) . " รายการ)", $r["error"]);
      go("migrations");

    case "migrate_rollback":
      @set_time_limit(300);
      $r = (new Migrator())->rollback();
      AppAdmin::audit("migrate_rollback", $r["ok"] ? "ok" : "fail", $r);
      if ($r["ok"]) flash("ok", $r["ran"] ? "ย้อนกลับสำเร็จ " . count($r["ran"]) . " รายการ" : "ไม่มีรายการให้ย้อนกลับ", implode("\n", $r["ran"]));
      else flash("error", "ย้อนกลับไม่สำเร็จ", $r["error"]);
      go("migrations");

    case "updatecheck":
      @set_time_limit(180);
      session_write_close();
      $u = new SelfUpdate();
      $why = $u->unavailable() ?? $u->permissionProblem();
      $r = $why ? ["ok" => false, "output" => "", "hint" => $why] : $u->check();
      session_start();
      $_SESSION["sys_update_check"] = $r + ["at" => date("Y-m-d H:i:s")];
      if ($r["ok"]) flash(count($r["commits"]) ? "info" : "ok", count($r["commits"]) ? "มีอัปเดตใหม่ " . count($r["commits"]) . " รายการ" : "ระบบเป็นรุ่นล่าสุดแล้ว");
      else flash("error", "ตรวจอัปเดตไม่สำเร็จ" . ($r["hint"] ? ": " . $r["hint"] : ""), $r["output"]);
      go("update");

    case "updaterun":
      @set_time_limit(300);
      session_write_close();
      $u = new SelfUpdate();
      $why = $u->unavailable() ?? $u->permissionProblem();
      $r = $why ? ["ok" => false, "output" => "", "hint" => $why] : $u->update();
      $mig = null;
      if ($r["ok"]) {
        $mig = (new Migrator())->migrate($actor);
      }
      session_start();
      unset($_SESSION["sys_update_check"]);
      AppAdmin::audit("self_update", $r["ok"] && (!$mig || $mig["ok"]) ? "ok" : "fail", ["update" => $r, "migrate" => $mig]);
      if (!$r["ok"]) flash("error", "อัปเดตไม่สำเร็จ" . ($r["hint"] ? ": " . $r["hint"] : ""), $r["output"]);
      elseif ($mig && !$mig["ok"]) flash("warn", "อัปเดตโค้ดเป็น {$r["after"]} แล้ว แต่ migration {$mig["failed"]} ไม่สำเร็จ", $mig["error"]);
      else flash("ok", "อัปเดตจาก {$r["before"]} เป็น {$r["after"]} สำเร็จ" . ($mig["ran"] ? " และรัน migration " . count($mig["ran"]) . " รายการ" : ""), $r["output"]);
      go("update");

    case "rvcone_fix_redirect":
      $cfg = Database::config() ?? [];
      $cb = rvcone_app_base() . "auth/callback.php";
      $cfg["oa"] = ($cfg["oa"] ?? []) + ["base" => RvcOne::DEFAULT_BASE, "client_id" => RvcOne::DEFAULT_CLIENT_ID, "client_secret" => "", "sso_enabled" => true, "sync_types" => "all"];
      $cfg["oa"]["redirect_uri"] = $cb;  // client_secret จาก env ไม่ถูกเขียนลงไฟล์
      if (!Database::writeConfig($cfg)) {
        flash("error", "บันทึกไม่สำเร็จ", "เขียนไฟล์ config.php ไม่ได้ ตรวจสิทธิ์การเขียนไฟล์ (เช่น sudo chown www-data config.php)");
        go("rvcone");
      }
      AppAdmin::audit("rvcone_save", "ok", ["redirect_uri" => $cb]);
      flash("ok", "บันทึก redirect_uri แล้ว", $cb . " — ต้องตรงกับที่ลงทะเบียนไว้ใน RVC-ONE ทุกตัวอักษร");
      go("rvcone");

    case "rvcone_login_mode":
      $mode = ($_POST["login_mode"] ?? "") === "sso_only" ? "sso_only" : "both";
      if ($mode === "sso_only") {
        $why = rvcone_sso_only_blocker();
        if ($why) {
          flash("error", "ยังเปิด “RVC-ONE เท่านั้น” ไม่ได้", $why);
          go("rvcone_login");
        }
      }
      $cfg = Database::config() ?? [];
      $cfg["oa"] = ($cfg["oa"] ?? []) + ["base" => RvcOne::DEFAULT_BASE, "client_id" => RvcOne::DEFAULT_CLIENT_ID, "client_secret" => "", "redirect_uri" => RvcOne::DEFAULT_REDIRECT, "sso_enabled" => true, "sync_types" => "all"];
      $cfg["oa"]["login_mode"] = $mode;
      if (!Database::writeConfig($cfg)) {
        flash("error", "บันทึกไม่สำเร็จ", "เขียนไฟล์ config.php ไม่ได้ ตรวจสิทธิ์การเขียนไฟล์");
        go("rvcone_login");
      }
      AppAdmin::audit("rvcone_login_mode", "ok", ["login_mode" => $mode]);
      flash("ok", $mode === "sso_only" ? "เปิดให้ครูและบุคลากรลงชื่อเข้าใช้ผ่าน RVC-ONE เท่านั้นแล้ว" : "เปิดให้ลงชื่อเข้าใช้ได้ทั้ง RVC-ONE และชื่อผู้ใช้/รหัสผ่านแล้ว");
      go("rvcone_login");

    case "rvcone_save":
      $cfg = Database::config() ?? [];
      $old = $cfg["oa"] ?? [];
      $base = rtrim(trim((string)($_POST["base"] ?? "")), "/");
      $redirect = trim((string)($_POST["redirect_uri"] ?? ""));
      $clientId = trim((string)($_POST["client_id"] ?? ""));
      if (!preg_match('#^https?://[^\s]+$#', $base) || !preg_match('#^https?://[^\s]+$#', $redirect) || !preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $clientId)) {
        flash("error", "ข้อมูลไม่ถูกต้อง", "ตรวจรูปแบบ URL และ client_id");
        go("rvcone_settings");
      }
      $secret = (string)($_POST["client_secret"] ?? "");
      $cfg["oa"] = [
        "base" => $base,
        "client_id" => $clientId,
        "client_secret" => $secret !== "" ? $secret : (string)($old["client_secret"] ?? ""),
        "redirect_uri" => $redirect,
        "sso_enabled" => !empty($_POST["sso_enabled"]),
        "login_mode" => ($old["login_mode"] ?? "both") === "sso_only" ? "sso_only" : "both",
        "sync_types" => in_array($_POST["sync_types"] ?? "", ["all", "staff", "student"], true) ? $_POST["sync_types"] : "all",
      ];
      if (!empty($_POST["clear_secret"])) $cfg["oa"]["client_secret"] = "";
      if (!Database::writeConfig($cfg)) {
        flash("error", "บันทึกไม่สำเร็จ", "เขียนไฟล์ config.php ไม่ได้ ตรวจสิทธิ์การเขียนไฟล์");
        go("rvcone_settings");
      }
      AppAdmin::audit("rvcone_save", "ok", ["base" => $base, "client_id" => $clientId, "secret_changed" => $secret !== "" || !empty($_POST["clear_secret"]),
        "sso_enabled" => $cfg["oa"]["sso_enabled"], "sync_types" => $cfg["oa"]["sync_types"]]);
      flash("ok", "บันทึกการตั้งค่า RVC-ONE แล้ว");
      go("rvcone_settings");

    case "rvcone_test":
      $r = RvcOne::request("GET", "/api/users.php", ["type" => RvcOne::settings()["sync_types"], "limit" => 1], 15);
      $j = $r["json"];
      if ($r["status"] === 200 && ($j["ok"] ?? false)) {
        flash("ok", "เชื่อมต่อ RVC-ONE สำเร็จ", "ประเภทที่ได้รับอนุญาต: " . implode(", ", (array)($j["types"] ?? [])) . " · เวลาเซิร์ฟเวอร์: " . ($j["server_time"] ?? "-"));
      } else {
        flash("error", "เชื่อมต่อ RVC-ONE ไม่สำเร็จ", "HTTP {$r["status"]} " . (is_array($j) ? trim(($j["error"] ?? "") . " " . ($j["message"] ?? "")) : ($r["error"] ?? "")));
      }
      AppAdmin::audit("rvcone_test", $r["status"] === 200 ? "ok" : "fail", "HTTP " . $r["status"]);
      go("rvcone");

    case "rvcone_sync":
      session_write_close();
      $full = !empty($_POST["full"]);
      $st = (new OaSync())->run($full, $actor);
      session_start();
      AppAdmin::audit("rvcone_sync", $st["ok"] ? "ok" : "fail", $st);
      $msg = ($st["mode"] === "full" ? "ซิงค์ทั้งหมด" : "ซิงค์เฉพาะที่เปลี่ยน") . ": รับ {$st["received"]} คน · เพิ่ม {$st["inserted"]} · อัปเดต {$st["updated"]} · ระงับ {$st["suspended"]} · เชื่อมกับบุคลากรใหม่ {$st["linked"]}";
      if ($st["ok"]) flash("ok", $msg, "since รอบถัดไป: " . $st["server_time"]);
      else flash("error", "ซิงค์ไม่สำเร็จ — ยังไม่ขยับ since", ($st["error"] ?? "") . "\n" . $msg);
      go("rvcone");

    case "rvcone_rms_sync":
      session_write_close();
      $st = (new RmsSync())->run(!empty($_POST["full"]), $actor);
      session_start();
      AppAdmin::audit("rms_sync", $st["ok"] ? "ok" : "fail", ["mode" => $st["mode"], "resources" => $st["resources"], "error" => $st["error"]]);
      $lines = [];
      foreach ($st["resources"] as $res => $r) $lines[] = rms_sync_line($res, $r);
      if ($st["ok"]) flash("ok", "ดึงข้อมูลจาก RMS สำเร็จ", implode("\n", $lines));
      else flash("error", "ดึงข้อมูลจาก RMS ไม่สำเร็จบางส่วน", trim(($st["error"] ?? "") . "\n" . implode("\n", $lines)));
      go("rvcone_rms");

    case "backup_export":
      @set_time_limit(0);
      try {
        [$path, $fname, $manifest] = (new Backup())->export(!empty($_POST["with_files"]), !empty($_POST["with_admins"]));
        Backup::prune(10);
        AppAdmin::audit("backup_export", "ok", ["file" => $fname, "tables" => count($manifest["tables"]), "files" => $manifest["files"]]);
      } catch (Throwable $e) {
        AppAdmin::audit("backup_export", "fail", $e->getMessage());
        flash("error", "ส่งออกไม่สำเร็จ", $e->getMessage());
        go("backup");
      }
      while (ob_get_level() > 0) ob_end_clean();
      header("Content-Type: application/octet-stream");
      header("Content-Disposition: attachment; filename=\"" . $fname . "\"");
      header("Content-Length: " . filesize($path));
      header("Cache-Control: no-store");
      readfile($path);
      exit;

    case "backup_import":
      @set_time_limit(0);
      $cfg = Database::config() ?? [];
      $dbName = (string)($cfg["db"]["name"] ?? "");
      if (trim((string)($_POST["confirm_name"] ?? "")) !== $dbName) {
        flash("error", "พิมพ์ชื่อฐานข้อมูลเพื่อยืนยันไม่ถูกต้อง");
        go("backup");
      }
      $prepared = null;
      try {
        $server = (string)($_POST["server_file"] ?? "");
        if ($server !== "") {
          $list = Backup::serverFiles();
          if (!isset($list[$server])) throw new RuntimeException("ไม่พบไฟล์ที่เลือกบนเซิร์ฟเวอร์");
          $src = $list[$server];
          $orig = $server;
        } else {
          $up = $_FILES["backup_file"] ?? null;
          if (!$up || ($up["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($up["tmp_name"])) {
            $err = $up["error"] ?? UPLOAD_ERR_NO_FILE;
            throw new RuntimeException($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE
              ? "ไฟล์ใหญ่เกินที่เซิร์ฟเวอร์รับได้ (" . Backup::humanSize(Backup::maxUpload()) . ") ให้วางไฟล์ไว้ที่ logs/import/ แล้วเลือกจากรายการแทน"
              : "กรุณาเลือกไฟล์สำรอง");
          }
          $src = $up["tmp_name"];
          $orig = (string)$up["name"];
        }
        session_write_close();
        $bk = new Backup();
        // สำรองข้อมูลปัจจุบันไว้ก่อนทุกครั้ง
        [$safety] = $bk->export(true, true);
        $prepared = Backup::prepare($src, $orig);
        $r = $bk->import($prepared);
        $mig = (new Migrator())->migrate($actor);
        session_start();
        AppAdmin::audit("backup_import", $mig["ok"] ? "ok" : "fail", ["file" => $orig, "result" => $r, "safety_backup" => basename($safety), "migrate" => $mig]);
        $msg = "นำเข้าสำเร็จ " . count($r["tables"]) . " ตาราง, ไฟล์แนบ " . $r["files"] . " ไฟล์";
        if ($mig["ran"]) $msg .= " และรัน migration " . count($mig["ran"]) . " รายการ";
        if ($mig["ok"]) flash("ok", $msg, "สำรองข้อมูลเดิมไว้ที่ logs/backups/" . basename($safety) . "\n" . implode(", ", $r["tables"]));
        else flash("warn", $msg . " แต่ migration {$mig["failed"]} ไม่สำเร็จ", $mig["error"]);
      } catch (Throwable $e) {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        AppAdmin::audit("backup_import", "fail", $e->getMessage());
        flash("error", "นำเข้าไม่สำเร็จ", $e->getMessage());
      } finally {
        if ($prepared) Backup::cleanup($prepared);
      }
      go("backup");

    case "backup_delete":
      $f = Security::safeFileName((string)($_POST["file"] ?? ""));
      $path = Backup::workDir() . "/" . $f;
      if ($f !== "" && str_starts_with($f, "teacher-") && is_file($path)) {
        unlink($path);
        AppAdmin::audit("backup_delete", "ok", $f);
        flash("ok", "ลบไฟล์ $f แล้ว");
      }
      go("backup");

    case "admin_save":
      $username = trim((string)($_POST["username"] ?? ""));
      $display = trim((string)($_POST["display_name"] ?? ""));
      $pwd = (string)($_POST["password"] ?? "");
      $problem = !AppAdmin::validUsername($username) ? "ชื่อผู้ใช้ใช้ได้เฉพาะ a-z 0-9 _ . - ยาว 3-50 ตัว" : AppAdmin::passwordProblem($pwd, (string)($_POST["password2"] ?? ""));
      if ($problem) { flash("error", $problem); go("admins"); }
      $admin = new AppAdmin();
      $exists = $admin->find($username);
      $admin->save($username, $display, $pwd);
      AppAdmin::audit($exists ? "admin_reset" : "admin_add", "ok", $username);
      flash("ok", ($exists ? "เปลี่ยนรหัสผ่านของ " : "เพิ่มผู้ดูแล ") . $username . " แล้ว");
      go("admins");

    case "staff_admin_grant":
      $pid = preg_replace('/\D/', "", (string)($_POST["people_id"] ?? ""));
      if ($pid === "" || !(new AppAdmin())->grantStaff($pid, $actor)) {
        flash("error", "แต่งตั้งไม่สำเร็จ", "ไม่พบบุคลากรที่เลือก หรือบุคลากรพ้นสภาพแล้ว");
        go("admins");
      }
      AppAdmin::audit("staff_admin_grant", "ok", $pid);
      flash("ok", "แต่งตั้งเป็นผู้ดูแลระบบแล้ว", "มีผลเมื่อบุคลากรคนนั้นเข้าสู่ระบบครั้งถัดไป");
      go("admins");

    case "staff_admin_revoke":
      $pid = preg_replace('/\D/', "", (string)($_POST["people_id"] ?? ""));
      if ($pid !== "" && (new AppAdmin())->revokeStaff($pid, $actor)) {
        AppAdmin::audit("staff_admin_revoke", "ok", $pid);
        flash("ok", "ถอดถอนสิทธิ์ผู้ดูแลระบบแล้ว", "มีผลทันที");
      }
      go("admins");

    case "impersonate_start":
      $err = Impersonate::start((string)($_POST["people_id"] ?? ""));
      if ($err) {
        AppAdmin::audit("impersonate_start", "fail", $err);
        flash("error", "สวมสิทธิ์ไม่สำเร็จ", $err);
        go("impersonate");
      }
      header("Location: ../");
      exit;

    case "admin_toggle":
      $id = (int)($_POST["id"] ?? 0);
      $active = ($_POST["active"] ?? "") === "1";
      $admin = new AppAdmin();
      if (!$active && $admin->count() <= 1) { flash("error", "ต้องมีผู้ดูแลที่ใช้งานได้อย่างน้อย 1 บัญชี"); go("admins"); }
      $admin->setActive($id, $active);
      AppAdmin::audit($active ? "admin_enable" : "admin_disable", "ok", "id " . $id);
      flash("ok", $active ? "เปิดใช้งานบัญชีแล้ว" : "ปิดใช้งานบัญชีแล้ว");
      go("admins");
  }
  go("home");
}

// ---------------------------------------------------------------- pages (GET)
if (!empty(AdminNav::tab($p)["frag"])) {
  fragment_page($p);
  exit;
}
switch ($p) {
  case "migrations":
    $m = new Migrator();
    $rows = $m->status();
    $pending = count(array_filter($rows, fn($r) => !$r["applied"]));
    $view = (string)($_GET["view"] ?? "");
    page("Migrations ฐานข้อมูล", "migrations", function () use ($m, $rows, $pending, $view) {
      if ($view !== "" && ($src = $m->source($view)) !== null) {
        card_open("fa-file-code", $view . ".sql", '<a href="?p=migrations" class="text-xs text-cyan-700 hover:underline">ปิด</a>');
        echo '<pre class="out text-xs bg-gray-50 border rounded p-3 max-h-96 overflow-auto">' . e($src) . '</pre>';
        card_close();
      }
      $lastBatch = max(array_map(fn($r) => (int)($r["batch"] ?? 0), $rows) ?: [0]);
      card_open("fa-database", "สถานะ migration",
        '<span class="text-xs ' . ($pending ? "text-amber-700" : "text-emerald-700") . '">' . ($pending ? "ค้าง $pending รายการ" : "เป็นปัจจุบัน") . '</span>');
      ?>
      <p class="text-xs text-gray-500 mb-3">ไฟล์ migration อยู่ในโฟลเดอร์ <code>migrations/</code> ตั้งชื่อ <code>YYYYMMDD_HHMMSS_คำอธิบาย.sql</code>
        แบ่งส่วนด้วย <code>-- @up</code> และ <code>-- @down</code> — นักพัฒนาเพิ่มไฟล์ผ่าน git แล้วผู้ดูแลกดรันที่หน้านี้</p>
      <div class="overflow-x-auto">
      <table class="w-full text-xs text-slate-600">
        <thead><tr class="border-b text-left text-slate-500"><th class="py-2">#</th><th>Migration</th><th>สถานะ</th><th>Batch</th><th>รันเมื่อ</th><th>โดย</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $i => $r): ?>
          <tr class="border-b border-gray-100">
            <td class="py-2"><?= $i + 1 ?></td>
            <td class="font-mono"><?= e($r["name"]) ?></td>
            <td>
              <?php if (!empty($r["missing"])): ?><span class="text-red-600"><i class="fa-solid fa-file-circle-xmark"></i> ไม่พบไฟล์</span>
              <?php elseif ($r["applied"]): ?><span class="text-emerald-700"><i class="fa-solid fa-check"></i> รันแล้ว</span>
                <?php if ($r["changed"]): ?><span class="text-amber-700 ml-1" title="ไฟล์ถูกแก้หลังรันแล้ว"><i class="fa-solid fa-triangle-exclamation"></i> ไฟล์เปลี่ยน</span><?php endif ?>
              <?php else: ?><span class="text-amber-700"><i class="fa-solid fa-hourglass-half"></i> รอรัน</span><?php endif ?>
            </td>
            <td><?= e($r["batch"] ?? "-") ?></td>
            <td><?= e($r["applied_at"] ?? "-") ?></td>
            <td><?= e($r["applied_by"] ?? "") ?></td>
            <td class="text-right"><?php if (empty($r["missing"])): ?><a class="text-cyan-700 hover:underline" href="?p=migrations&view=<?= urlencode($r["name"]) ?>">ดู SQL</a><?php endif ?></td>
          </tr>
        <?php endforeach ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="py-4 text-center text-gray-400">ยังไม่มีไฟล์ migration</td></tr><?php endif ?>
        </tbody>
      </table>
      </div>
      <div class="flex flex-wrap gap-2 mt-4">
        <form method="post" action="?p=migrate_run" data-busy-overlay="กำลังปรับโครงสร้างฐานข้อมูล"
              data-busy-steps="อ่านไฟล์ migration|รันคำสั่ง SQL|บันทึกประวัติ">
          <?= Security::csrfField() ?>
          <button class="<?= BTN_GREEN ?>" <?= $pending ? "" : "disabled" ?>
                  data-confirm-click="รัน migration ที่ค้าง <?= $pending ?> รายการ? ควรสำรองฐานข้อมูลก่อน">
            <i class="fa-solid fa-play"></i> รัน migration ที่ค้าง (<?= $pending ?>)</button>
        </form>
        <form method="post" action="?p=migrate_rollback" data-busy-overlay="กำลังย้อนกลับ migration" data-busy-steps="รันส่วน @down|ลบประวัติ">
          <?= Security::csrfField() ?>
          <button class="<?= BTN_RED ?>" <?= $lastBatch ? "" : "disabled" ?>
                  data-confirm-click="ย้อนกลับ migration batch ล่าสุด (<?= $lastBatch ?>)? ข้อมูลในตารางที่ถูกลบจะหายถาวร">
            <i class="fa-solid fa-rotate-left"></i> ย้อนกลับ batch ล่าสุด</button>
        </form>
      </div>
      <?php
      card_close();
    });
    break;

  case "update":
    $u = new SelfUpdate();
    $why = $u->unavailable();
    $perm = $why ? null : $u->permissionProblem();
    $st = $why ? null : $u->status();
    $check = $_SESSION["sys_update_check"] ?? null;
    $history = AppAdmin::auditLog(10, "self_update");
    page("อัปเดตระบบ", "update", function () use ($u, $why, $perm, $st, $check, $history) {
      card_open("fa-cloud-arrow-down", "อัปเดตระบบจาก git");
      if ($why): ?>
        <div class="text-amber-800 bg-amber-50 border border-amber-300 rounded p-3 mb-3"><i class="fa-solid fa-triangle-exclamation mr-1"></i><?= e($why) ?></div>
        <p class="text-xs text-gray-600">อัปเดตด้วยตนเองบนเซิร์ฟเวอร์ (ในนามบัญชีเว็บ):</p>
        <pre class="out text-xs bg-gray-50 border rounded p-3 mt-2">sudo -u www-data git -C <?= e($u->root()) ?> fetch --prune origin
sudo -u www-data git -C <?= e($u->root()) ?> reset --hard origin/main</pre>
        <p class="text-xs text-gray-600 mt-2">จากนั้นเปิดหน้า <a class="text-cyan-700 hover:underline" href="?p=migrations">Migrations</a> เพื่อรันการปรับโครงสร้างฐานข้อมูล</p>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
          <div><span class="text-gray-500">รุ่นปัจจุบัน:</span>
            <?php if ($st["has_commit"]): ?><span class="font-mono"><?= e($st["hash"]) ?></span> <?= e($st["subject"]) ?>
              <div class="text-gray-400"><?= e($st["author"]) ?> · <?= e($st["date"]) ?></div>
            <?php else: ?><span class="text-gray-400">ยังไม่มี commit</span><?php endif ?></div>
          <div><span class="text-gray-500">Branch:</span> <span class="font-mono"><?= e($st["branch"]) ?> → <?= e($st["upstream"]) ?></span></div>
        </div>
        <?php if ($perm): ?>
          <div class="text-red-800 bg-red-50 border border-red-300 rounded p-3 mt-3"><i class="fa-solid fa-lock mr-1"></i><pre class="out inline"><?= e($perm) ?></pre></div>
        <?php endif ?>
        <?php if ($st["dirty"]): ?>
          <div class="text-amber-800 bg-amber-50 border border-amber-300 rounded p-3 mt-3 text-xs">
            <i class="fa-solid fa-triangle-exclamation mr-1"></i>ไฟล์ที่ถูกแก้บนเซิร์ฟเวอร์และจะถูกทับเมื่ออัปเดต:
            <pre class="out mt-1"><?= e(implode("\n", $st["dirty"])) ?></pre></div>
        <?php endif ?>
        <?php if ($check && !empty($check["commits"])): ?>
          <div class="mt-3 text-xs"><span class="text-gray-500">รายการที่ยังไม่มี (ตรวจเมื่อ <?= e($check["at"]) ?>):</span>
            <ul class="mt-1 list-disc list-inside">
              <?php foreach ($check["commits"] as $c): ?><li><span class="font-mono"><?= e($c["hash"]) ?></span> <?= e($c["subject"]) ?> <span class="text-gray-400">— <?= e($c["author"]) ?>, <?= e($c["date"]) ?></span></li><?php endforeach ?>
            </ul></div>
        <?php endif ?>
        <div class="flex flex-wrap gap-2 mt-4">
          <form method="post" action="?p=updatecheck" data-busy-overlay="กำลังตรวจหาอัปเดต"
                data-busy-steps="เชื่อมต่อ remote|ดึงข้อมูล commit ล่าสุด (git fetch)|เปรียบเทียบกับรุ่นปัจจุบัน">
            <?= Security::csrfField() ?>
            <button class="<?= BTN_PRIMARY ?>" <?= $perm ? "disabled" : "" ?>><i class="fa-solid fa-magnifying-glass"></i> ตรวจอัปเดต</button>
          </form>
          <form method="post" action="?p=updaterun" data-busy-overlay="กำลังอัปเดตระบบ"
                data-busy-steps="ดึงโค้ดล่าสุด (git fetch)|อัปเดตไฟล์ (git reset --hard)|ล้างแคช OPcache|ปรับโครงสร้างฐานข้อมูล (migration)|บันทึกประวัติการอัปเดต">
            <?= Security::csrfField() ?>
            <button class="<?= BTN_GREEN ?>" <?= $perm ? "disabled" : "" ?>
                    data-confirm-click="อัปเดตระบบเป็นรุ่นล่าสุด? ไฟล์ที่แก้บนเซิร์ฟเวอร์จะถูกทับ และย้อนคืนไม่ได้">
              <i class="fa-solid fa-cloud-arrow-down"></i> อัปเดตตอนนี้</button>
          </form>
        </div>
      <?php endif;
      card_close();

      card_open("fa-clock-rotate-left", "ประวัติการอัปเดต");
      if (!$history) echo '<p class="text-xs text-gray-400">ยังไม่มีประวัติ</p>';
      foreach ($history as $h) {
        $d = json_decode((string)$h["detail"], true) ?: [];
        $upd = $d["update"] ?? [];
        echo '<details class="border-b border-gray-100 py-2 text-xs"><summary class="cursor-pointer">'
          . '<span class="' . ($h["result"] === "ok" ? "text-emerald-700" : "text-red-700") . '">' . ($h["result"] === "ok" ? "สำเร็จ" : "ไม่สำเร็จ") . '</span> · '
          . e($h["created_at"]) . ' · ' . e($h["actor"]) . (isset($upd["before"]) ? ' · <span class="font-mono">' . e($upd["before"]) . ' → ' . e($upd["after"]) . '</span>' : '')
          . '</summary><pre class="out mt-2 bg-gray-50 p-2 rounded">' . e(trim(($upd["output"] ?? "") . "\n" . ($upd["hint"] ?? ""))) . '</pre></details>';
      }
      card_close();
    });
    break;

  case "rvcone":
  case "rvcone_login":
  case "rvcone_rms":
  case "rvcone_settings":
    page("RVC-ONE / RMS", $p, function () use ($p) {
      $s = RvcOne::settings();
      $sync = new OaSync();
      $sum = $sync->summary();
      $since = $sync->getSetting(OaSync::sinceKey($s["sync_types"]));
      $appBase = rvcone_app_base();
      $startUrl = $appBase . "auth/login.php";
      $cbUrl = $appBase . "auth/callback.php";
      $ok = '<i class="fa-solid fa-circle-check text-emerald-600 mr-1"></i>';
      $no = '<i class="fa-solid fa-circle-xmark text-red-600 mr-1"></i>';

      if ($p === "rvcone") {
      card_open("fa-id-badge", "สถานะ");
      $ok = '<i class="fa-solid fa-circle-check text-emerald-600 mr-1"></i>';
      $no = '<i class="fa-solid fa-circle-xmark text-red-600 mr-1"></i>';
      echo '<table class="w-full text-xs text-slate-600"><tbody>';
      $rowf = fn($k, $v) => print('<tr class="border-b border-gray-100"><td class="py-2 w-56 text-gray-500">' . e($k) . '</td><td>' . $v . '</td></tr>');
      $rowf("client_secret", $s["client_secret"] !== "" ? $ok . "ตั้งค่าแล้ว (" . ($s["secret_source"] === "env" ? "จาก env OA_CLIENT_SECRET" : "ใน config.php") . ")" : $no . "ยังไม่ได้ตั้งค่า");
      $rowf("เข้าสู่ระบบผ่าน RVC-ONE", RvcOne::ssoAvailable() ? $ok . "เปิดใช้" : $no . "ปิดอยู่");
      $rowf("URL เริ่ม SSO ของแอป", '<code class="select-all">' . e($startUrl) . '</code> <span class="text-gray-400">— กรอกที่หน้าแก้ไขแอปใน RVC-ONE</span>');
      $rowf("redirect_uri ที่ตั้งไว้", '<code>' . e($s["redirect_uri"]) . '</code>' . ($s["redirect_uri"] !== $cbUrl ? ' <span class="text-amber-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i>ไม่ตรงกับ URL ของเครื่องนี้ (' . e($cbUrl) . ')</span> <form method="post" action="?p=rvcone_fix_redirect" class="inline">' . Security::csrfField() . '<button class="ml-1 px-2 py-0.5 rounded bg-cyan-700 text-white hover:bg-cyan-800" data-confirm-click="บันทึก redirect_uri เป็น ' . e($cbUrl) . ' ?\nต้องตรงกับที่ลงทะเบียนไว้ใน RVC-ONE ทุกตัวอักษร"><i class="fa-solid fa-floppy-disk mr-1"></i>ใช้ URL นี้และบันทึก</button></form>' : ""));
      $rowf("ซิงค์ล่าสุดถึง (since)", $since ? e($since) : '<span class="text-gray-400">ยังไม่เคยซิงค์ — รอบแรกจะดึงทั้งหมด</span>');
      $rowf("รายชื่อจาก RVC-ONE", "ครูและบุคลากร " . number_format($sum["staff"] ?? 0) . " · นักเรียนนักศึกษา " . number_format($sum["student"] ?? 0)
        . " · ระงับ " . number_format($sum["suspended"] ?? 0));
      $rowf("เชื่อมกับข้อมูลบุคลากร", number_format($sum["linked"] ?? 0) . " คน" . (($sum["unlinked"] ?? 0) ? ' · <span class="text-amber-700">ยังไม่พบในระบบ ' . number_format($sum["unlinked"]) . " คน</span>" : ""));
      echo '</tbody></table>';
      echo '<div class="mt-4 flex flex-wrap gap-2">';
      echo '<form method="post" action="?p=rvcone_sync" data-busy-overlay="กำลังซิงค์รายชื่อ">' . Security::csrfField() . '<button class="' . BTN_PRIMARY . '"' . (RvcOne::configured() ? "" : " disabled") . '><i class="fa-solid fa-rotate"></i> ซิงค์เฉพาะที่เปลี่ยน</button></form>';
      echo '<form method="post" action="?p=rvcone_sync" data-busy-overlay="กำลังซิงค์รายชื่อทั้งหมด">' . Security::csrfField() . '<input type="hidden" name="full" value="1"><button class="' . BTN_GRAY . '"' . (RvcOne::configured() ? "" : " disabled") . ' data-confirm-click="ดึงรายชื่อทั้งหมดจาก RVC-ONE ใหม่?"><i class="fa-solid fa-arrows-rotate"></i> ซิงค์ทั้งหมดใหม่</button></form>';
      echo '<form method="post" action="?p=rvcone_test">' . Security::csrfField() . '<button class="' . BTN_GRAY . '"' . (RvcOne::configured() ? "" : " disabled") . '><i class="fa-solid fa-plug"></i> ทดสอบการเชื่อมต่อ</button></form>';
      echo '</div>';
      card_close();

      }

      if ($p === "rvcone_login") {
      $blocker = rvcone_sso_only_blocker();
      card_open("fa-door-open", "รูปแบบการลงชื่อเข้าใช้ของครูและบุคลากร");
      ?>
      <form method="post" action="?p=rvcone_login_mode" class="text-xs space-y-2">
        <?= Security::csrfField() ?>
        <label class="flex items-start gap-2 p-2 rounded border <?= $s["login_mode"] === "both" ? "border-cyan-600 bg-cyan-50" : "border-gray-200" ?>">
          <input type="radio" name="login_mode" value="both" class="mt-0.5" <?= $s["login_mode"] === "both" ? "checked" : "" ?>>
          <span><b>RVC-ONE + ชื่อผู้ใช้/รหัสผ่าน</b><br><span class="text-gray-500">หน้าเข้าสู่ระบบแสดงทั้งช่องกรอกรหัสผ่าน (เหมือนเดิม) และปุ่ม RVC-ONE</span></span>
        </label>
        <label class="flex items-start gap-2 p-2 rounded border <?= $s["login_mode"] === "sso_only" ? "border-cyan-600 bg-cyan-50" : "border-gray-200" ?> <?= $blocker && $s["login_mode"] !== "sso_only" ? "opacity-60" : "" ?>">
          <input type="radio" name="login_mode" value="sso_only" class="mt-0.5" <?= $s["login_mode"] === "sso_only" ? "checked" : "" ?> <?= $blocker && $s["login_mode"] !== "sso_only" ? "disabled" : "" ?>>
          <span><b>RVC-ONE เท่านั้น</b><br><span class="text-gray-500">ครูและบุคลากรลงชื่อเข้าใช้ผ่าน RVC-ONE ได้ทางเดียว หน้าเข้าสู่ระบบมีลิงก์ “ผู้ดูแลระบบ” ให้ผู้ดูแลเข้าด้วยชื่อผู้ใช้/รหัสผ่าน (หน้านี้) กรณี RVC-ONE มีปัญหา
            · ผู้ประเมินภายนอกยังเข้าด้วยรหัสของตนได้ตามเดิม</span>
            <?php if ($blocker): ?><br><span class="text-amber-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i><?= e($blocker) ?></span><?php endif ?>
            <?php if ($s["login_mode"] === "sso_only" && !RvcOne::ssoAvailable()): ?><br><span class="text-amber-700">ตอนนี้ปิด SSO อยู่ ระบบจึงเปิดให้เข้าด้วยรหัสผ่านชั่วคราว</span><?php endif ?></span>
        </label>
        <button class="<?= BTN_GREEN ?>" data-confirm-click="เปลี่ยนรูปแบบการลงชื่อเข้าใช้?"><i class="fa-solid fa-floppy-disk"></i> บันทึกรูปแบบการลงชื่อเข้าใช้</button>
      </form>
      <?php
      card_close();

      }

      if ($p === "rvcone_settings") {
      card_open("fa-gear", "ตั้งค่าการเชื่อมต่อ");
      ?>
      <form method="post" action="?p=rvcone_save" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
        <?= Security::csrfField() ?>
        <label>RVC-ONE base URL<input name="base" class="<?= INPUT ?> mt-1" value="<?= e($s["base"]) ?>" required></label>
        <label>client_id<input name="client_id" class="<?= INPUT ?> mt-1" value="<?= e($s["client_id"]) ?>" required></label>
        <label>client_secret <span class="text-gray-400">(เว้นว่าง = ใช้ค่าเดิม<?= $s["secret_source"] === "env" ? " · ตอนนี้ใช้ค่าจาก env ซึ่งมีผลก่อน" : "" ?>)</span>
          <input name="client_secret" type="password" autocomplete="new-password" class="<?= INPUT ?> mt-1" placeholder="<?= $s["client_secret"] !== "" ? "••••••••" : "" ?>"></label>
        <label>redirect_uri <span class="text-gray-400">(ต้องตรงกับที่ลงทะเบียนไว้ทุกตัวอักษร)</span><input name="redirect_uri" class="<?= INPUT ?> mt-1" value="<?= e($s["redirect_uri"]) ?>" required></label>
        <label>ประเภทผู้ใช้ที่ซิงค์
          <select name="sync_types" class="<?= INPUT ?> mt-1 bg-white">
            <?php foreach (["all" => "ทุกประเภทที่ได้รับอนุญาต", "staff" => "ครูและบุคลากร", "student" => "นักเรียนนักศึกษา"] as $k => $l): ?>
              <option value="<?= $k ?>" <?= $s["sync_types"] === $k ? "selected" : "" ?>><?= e($l) ?></option>
            <?php endforeach ?>
          </select></label>
        <div class="flex flex-col justify-end gap-2">
          <label class="flex items-center gap-2"><input type="checkbox" name="sso_enabled" value="1" <?= $s["sso_enabled"] ? "checked" : "" ?>> เปิดปุ่ม “ลงชื่อเข้าใช้ผ่านระบบ RVC-ONE”</label>
          <?php if ($s["secret_source"] === "config"): ?><label class="flex items-center gap-2 text-red-700"><input type="checkbox" name="clear_secret" value="1"> ลบ client_secret ที่บันทึกไว้</label><?php endif ?>
        </div>
        <div class="md:col-span-2"><button class="<?= BTN_GREEN ?>"><i class="fa-solid fa-floppy-disk"></i> บันทึก</button></div>
      </form>
      <p class="text-xs text-gray-500 mt-3">ซิงค์อัตโนมัติด้วย cron (ทุก 30 นาที) — ไฟล์ cli ใช้จากบรรทัดคำสั่งเท่านั้น:</p>
      <pre class="bg-gray-800 text-gray-100 rounded p-2 text-xs overflow-x-auto select-all">*/30 * * * * www-data php <?= e(dirname(__DIR__)) ?>/cli/oa_sync.php; php <?= e(dirname(__DIR__)) ?>/cli/rms_sync.php</pre>
      <p class="text-xs text-gray-500 mt-1">ซิงค์ทั้งหมดใหม่ด้วยมือ: <code>sudo -u www-data php <?= e(dirname(__DIR__)) ?>/cli/oa_sync.php --full</code></p>
      <?php
      card_close();

      }

      if ($p === "rvcone") {
      $unl = $sync->unlinkedStaff(200);
      if ($unl) {
        card_open("fa-user-slash", "ครูและบุคลากรใน RVC-ONE ที่เข้าสู่ระบบผ่าน RVC-ONE ไม่ได้ (" . count($unl) . " คน)");
        echo '<p class="text-xs text-gray-500 mb-2">จับคู่ด้วยเลขประจำตัวประชาชน หรือชื่อ-นามสกุลที่ตรงกันเพียงคนเดียว — ถ้า RVC-ONE ไม่ได้เปิดสิทธิ์ส่ง national_id ให้แอปนี้ ให้ขอผู้ดูแล RVC-ONE เปิดเพิ่ม</p>';
        echo '<table class="w-full text-xs text-slate-600"><thead><tr class="text-left border-b"><th class="py-1">id</th><th>ชื่อ</th><th>แผนก</th><th>เลขประชาชน</th><th>สิ่งที่ขาด / วิธีแก้</th></tr></thead><tbody>';
        foreach ($unl as $u) {
          echo '<tr class="border-b border-gray-100"><td class="py-1">' . (int)$u["oa_user_id"] . '</td><td>' . e($u["first_name"] . " " . $u["last_name"]) . '</td><td>' . e($u["department"]) . '</td><td>' . ($u["national_id"] ? e(substr($u["national_id"], 0, 4) . "•••••••" . substr($u["national_id"], -2)) : '<span class="text-gray-400">ไม่ได้รับ</span>') . '</td><td class="py-1"><span class="text-amber-700">' . e($u["diagnosis"]["missing"] ?? "") . '</span><br><span class="text-gray-500">' . e($u["diagnosis"]["admin"] ?? "") . '</span></td></tr>';
        }
        echo '</tbody></table>';
        card_close();
      }

      }

      if ($p === "rvcone_rms") {
      $rms = new RmsSync();
      $rmsRuns = $rms->runs(10);
      $rmsSince = $rms->lastSince();
      card_open("fa-database", "ข้อมูลบุคลากรจาก RMS (ผ่าน RVC-ONE)");
      echo '<p class="text-xs text-gray-500 mb-2">ดึงบุคลากร ตำแหน่ง/สังกัด ตารางอ้างอิง และประวัติการลา/มาสาย จาก RMS ผ่าน RVC-ONE ลงฐานข้อมูลของระบบนี้ — ผู้ดูแล RVC-ONE ต้องเปิดสิทธิ์ «ข้อมูลจาก RMS» ให้แอปนี้ก่อน (resource ที่ยังไม่ได้รับสิทธิ์จะถูกข้าม)</p>';
      echo '<table class="w-full text-xs text-slate-600 mb-3"><tbody>';
      $last = $rmsRuns[0] ?? null;
      $lastRes = $last ? (json_decode((string)$last["summary"], true) ?: []) : [];
      foreach (RmsSync::RESOURCES as $res) {
        $r = $lastRes[$res] ?? null;
        $icon = !$r ? '<span class="text-gray-400">ยังไม่เคยดึง</span>' : ($r["status"] === "ok" ? $ok . e(rms_sync_line($res, $r, false)) : ($r["status"] === "skipped" ? '<span class="text-gray-500"><i class="fa-solid fa-lock mr-1"></i>' . e(rms_sync_line($res, $r, false)) . '</span>' : $no . '<span class="text-red-700">' . e(rms_sync_line($res, $r, false)) . '</span>'));
        $since = $rmsSince[$res] ?? null;
        echo '<tr class="border-b border-gray-100"><td class="py-2 w-56 text-gray-500">' . e(RmsSync::LABELS[$res]) . '</td><td>' . $icon . ($since ? ' <span class="text-gray-400">· ล่าสุดถึง ' . e($since) . '</span>' : '') . '</td></tr>';
      }
      echo '</tbody></table>';
      echo '<div class="flex flex-wrap gap-2">';
      echo '<form method="post" action="?p=rvcone_rms_sync" data-busy-overlay="กำลังดึงข้อมูลจาก RMS">' . Security::csrfField() . '<button class="' . BTN_PRIMARY . '"' . (RvcOne::configured() ? "" : " disabled") . '><i class="fa-solid fa-rotate"></i> ดึงเฉพาะที่เปลี่ยน</button></form>';
      echo '<form method="post" action="?p=rvcone_rms_sync" data-busy-overlay="กำลังดึงข้อมูลทั้งหมดจาก RMS">' . Security::csrfField() . '<input type="hidden" name="full" value="1"><button class="' . BTN_GRAY . '"' . (RvcOne::configured() ? "" : " disabled") . ' data-confirm-click="ดึงข้อมูลทั้งหมดจาก RMS ใหม่?\nบุคลากรที่ไม่อยู่ในรายชื่อของ RMS แล้วจะถูกตั้งเป็นพ้นสภาพ"><i class="fa-solid fa-arrows-rotate"></i> ดึงทั้งหมดใหม่</button></form>';
      echo '</div>';
      if ($rmsRuns) {
        echo '<details class="mt-3 text-xs"><summary class="cursor-pointer text-gray-500">ประวัติการดึง ' . count($rmsRuns) . ' รอบล่าสุด</summary><table class="w-full text-slate-600 mt-1"><tbody>';
        foreach ($rmsRuns as $r) {
          $sum = json_decode((string)$r["summary"], true) ?: [];
          $txt = implode(" | ", array_map(fn($k) => rms_sync_line($k, $sum[$k]), array_keys($sum)));
          $stt = $r["status"] === "ok" ? '<span class="text-emerald-700">สำเร็จ</span>' : ($r["status"] === "running" ? '<span class="text-amber-700">กำลังทำ</span>' : '<span class="text-red-700">ไม่สำเร็จ</span>');
          echo '<tr class="border-b border-gray-100 align-top"><td class="py-1 whitespace-nowrap pr-2">' . e($r["started_at"]) . '</td><td class="pr-2">' . ($r["mode"] === "full" ? "ทั้งหมด" : "ที่เปลี่ยน") . '</td><td class="pr-2">' . $stt . '</td><td>' . e($txt) . ($r["error"] ? '<br><span class="text-red-700">' . e($r["error"]) . '</span>' : '') . '</td><td class="pl-2">' . e($r["actor"]) . '</td></tr>';
        }
        echo '</tbody></table></details>';
      }
      card_close();

      }

      if ($p === "rvcone") {
      $runs = $sync->runs(15);
      card_open("fa-clock-rotate-left", "ประวัติการซิงค์รายชื่อ RVC-ONE");
      if (!$runs) echo '<p class="text-xs text-gray-400">ยังไม่เคยซิงค์</p>';
      else {
        echo '<table class="w-full text-xs text-slate-600"><thead><tr class="text-left border-b"><th class="py-1">เริ่ม</th><th>แบบ</th><th>ผล</th><th>หน้า</th><th>รับ</th><th>เพิ่ม</th><th>อัปเดต</th><th>ระงับ</th><th>เชื่อม</th><th>โดย</th></tr></thead><tbody>';
        foreach ($runs as $r) {
          $st = $r["status"] === "ok" ? '<span class="text-emerald-700">สำเร็จ</span>' : ($r["status"] === "running" ? '<span class="text-amber-700">กำลังทำ</span>' : '<span class="text-red-700" title="' . e($r["error"]) . '">ล้มเหลว</span>');
          echo '<tr class="border-b border-gray-100"><td class="py-1 whitespace-nowrap">' . e($r["started_at"]) . '</td><td>' . ($r["mode"] === "full" ? "ทั้งหมด" : "ที่เปลี่ยน") . '</td><td>' . $st . '</td><td>' . (int)$r["pages"] . '</td><td>' . (int)$r["received"]
            . '</td><td>' . (int)$r["inserted"] . '</td><td>' . (int)$r["updated"] . '</td><td>' . (int)$r["suspended"] . '</td><td>' . (int)$r["linked"] . '</td><td>' . e($r["actor"]) . '</td></tr>';
          if ($r["status"] === "fail" && $r["error"]) echo '<tr><td></td><td colspan="9" class="text-red-700 pb-1">' . e($r["error"]) . '</td></tr>';
        }
        echo '</tbody></table>';
      }
      card_close();
      }
    });
    break;

  case "backup_download":
    $f = Security::safeFileName((string)($_GET["f"] ?? ""));
    $path = Backup::workDir() . "/" . $f;
    if ($f === "" || !str_starts_with($f, "teacher-") || !is_file($path)) go("backup");
    AppAdmin::audit("backup_download", "ok", $f);
    while (ob_get_level() > 0) ob_end_clean();
    header("Content-Type: application/octet-stream");
    header("Content-Disposition: attachment; filename=\"" . $f . "\"");
    header("Content-Length: " . filesize($path));
    readfile($path);
    exit;

  case "backup":
    $bk = new Backup();
    $tables = $bk->tables();
    $files = $bk->uploadedFiles();
    $local = glob(Backup::workDir() . "/teacher-*") ?: [];
    usort($local, fn($a, $b) => filemtime($b) <=> filemtime($a));
    $serverFiles = Backup::serverFiles();
    page("สำรอง / ย้ายข้อมูล", "backup", function () use ($tables, $files, $local, $serverFiles) {
      $cfg = Database::config() ?? [];
      $dbName = $cfg["db"]["name"] ?? "";
      $rows = array_sum(array_map(fn($t) => (int)$t["r"], $tables));
      $size = array_sum(array_map(fn($t) => (int)$t["s"], $tables));
      card_open("fa-file-export", "ส่งออกข้อมูล (สำหรับย้ายไปเซิร์ฟเวอร์ใหม่)");
      ?>
      <p class="text-xs text-gray-600 mb-3">ฐานข้อมูล <b><?= e($dbName) ?></b> มี <?= count($tables) ?> ตาราง ประมาณ <?= number_format($rows) ?> แถว
        (<?= e(Backup::humanSize($size)) ?>) และไฟล์แนบ <?= count($files) ?> ไฟล์ — ได้ไฟล์ <?= class_exists("ZipArchive") ? ".zip" : ".sql.gz" ?>
        ที่นำไปใช้กับ install.php บนเซิร์ฟเวอร์ใหม่ หรือเมนูนำเข้าด้านล่างได้</p>
      <form method="post" action="?p=backup_export" class="flex flex-wrap items-center gap-4 text-xs">
        <?= Security::csrfField() ?>
        <label class="flex items-center gap-2"><input type="checkbox" name="with_files" value="1" checked> รวมไฟล์แนบ (public/files)</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="with_admins" value="1" checked> รวมบัญชีผู้ดูแลระบบ</label>
        <button class="<?= BTN_PRIMARY ?>" id="btnExport"><i class="fa-solid fa-download"></i> ส่งออกและดาวน์โหลด</button>
      </form>
      <p class="text-xs text-amber-700 mt-3"><i class="fa-solid fa-triangle-exclamation mr-1"></i>ไฟล์สำรองมีข้อมูลส่วนบุคคลของบุคลากร เก็บในที่ปลอดภัยและลบเมื่อย้ายเสร็จ</p>
      <script>
        document.getElementById('btnExport').closest('form').addEventListener('submit', function () {
          const b = document.getElementById('btnExport');
          setTimeout(function () { b.disabled = true; b.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> กำลังสร้างไฟล์…'; }, 0);
          setTimeout(function () { b.disabled = false; b.innerHTML = '<i class="fa-solid fa-download"></i> ส่งออกและดาวน์โหลด'; }, 8000);
        });
      </script>
      <?php
      card_close();

      card_open("fa-file-import", "นำเข้าข้อมูล");
      ?>
      <p class="text-xs text-gray-600 mb-3">รับไฟล์ .zip ที่ส่งออกจากหน้านี้ หรือ .sql / .sql.gz ที่ส่งออกจาก Adminer / phpMyAdmin
        — ตารางที่อยู่ในไฟล์จะถูก<b class="text-red-700">แทนที่ทั้งหมด</b> ระบบจะสำรองข้อมูลปัจจุบันไว้ให้อัตโนมัติก่อนนำเข้า แล้วรัน migration ที่ค้างต่อ</p>
      <form method="post" action="?p=backup_import" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs"
            data-busy-overlay="กำลังนำเข้าข้อมูล" data-busy-steps="สำรองข้อมูลปัจจุบัน|อ่านไฟล์สำรอง|สร้างตารางและนำเข้าข้อมูล|คัดลอกไฟล์แนบ|รัน migration">
        <?= Security::csrfField() ?>
        <label>ไฟล์สำรอง (ไม่เกิน <?= e(Backup::humanSize(Backup::maxUpload())) ?>)
          <input type="file" name="backup_file" accept=".zip,.sql,.gz" class="<?= INPUT ?> mt-1 bg-white"></label>
        <label>หรือเลือกไฟล์ที่วางไว้ใน <code>logs/import/</code> บนเซิร์ฟเวอร์
          <select name="server_file" class="<?= INPUT ?> mt-1 bg-white">
            <option value="">— ใช้ไฟล์ที่อัปโหลด —</option>
            <?php foreach ($serverFiles as $n => $pth): ?><option value="<?= e($n) ?>"><?= e($n) ?> (<?= e(Backup::humanSize(filesize($pth))) ?>)</option><?php endforeach ?>
          </select></label>
        <label class="md:col-span-2">พิมพ์ชื่อฐานข้อมูล <b><?= e($dbName) ?></b> เพื่อยืนยัน
          <input name="confirm_name" class="<?= INPUT ?> mt-1 max-w-xs" autocomplete="off" required></label>
        <div class="md:col-span-2"><button class="<?= BTN_RED ?>" data-confirm-click="ข้อมูลในตารางที่อยู่ในไฟล์จะถูกแทนที่ทั้งหมด ยืนยันนำเข้า?">
          <i class="fa-solid fa-upload"></i> นำเข้าข้อมูล</button></div>
      </form>
      <?php
      card_close();

      card_open("fa-box-archive", "ไฟล์สำรองบนเซิร์ฟเวอร์ (logs/backups — เก็บ 10 ไฟล์ล่าสุด)");
      if (!$local) echo '<p class="text-xs text-gray-400">ยังไม่มีไฟล์สำรอง</p>';
      else {
        echo '<table class="w-full text-xs text-slate-600"><tbody>';
        foreach ($local as $f) {
          $b = basename($f);
          echo '<tr class="border-b border-gray-100"><td class="py-2 font-mono">' . e($b) . '</td><td>' . e(Backup::humanSize(filesize($f))) . '</td><td>' . e(date("Y-m-d H:i:s", filemtime($f))) . '</td>'
            . '<td class="text-right whitespace-nowrap"><a class="text-cyan-700 hover:underline mr-3" href="?p=backup_download&f=' . urlencode($b) . '">ดาวน์โหลด</a>'
            . '<form method="post" action="?p=backup_delete" class="inline">' . Security::csrfField() . '<input type="hidden" name="file" value="' . e($b) . '">'
            . '<button class="text-red-700 hover:underline" data-confirm-click="ลบไฟล์ ' . e($b) . '?">ลบ</button></form></td></tr>';
        }
        echo '</tbody></table>';
      }
      card_close();
    });
    break;

  case "admins":
    $aa = new AppAdmin();
    $list = $aa->all();
    $staff = $aa->staffAdmins();
    $cands = $aa->staffCandidates();
    page("บัญชีผู้ดูแลระบบ", "admins", function () use ($list, $staff, $cands) {
      card_open("fa-user-tie", "บุคลากรที่เป็นผู้ดูแลระบบ");
      ?>
      <p class="text-xs text-gray-500 mb-3">บุคลากรที่ได้รับแต่งตั้งจะเห็นเมนู “ผู้ดูแลระบบ” และ Administrator หลังเข้าสู่ระบบด้วยบัญชีบุคลากรของตัวเอง (รหัสผ่าน RMS หรือ RVC-ONE) — ถอดถอนแล้วมีผลทันที</p>
      <?php $active = array_filter($staff, fn($s) => (int)$s["active"] === 1); ?>
      <?php if (!$active): ?>
        <p class="text-xs text-gray-400 mb-3">ยังไม่มีบุคลากรที่ได้รับแต่งตั้ง</p>
      <?php else: ?>
        <table class="w-full text-xs text-slate-600 mb-4">
          <thead><tr class="border-b text-left text-slate-500"><th class="py-2">ชื่อ-นามสกุล</th><th>แต่งตั้งโดย</th><th>เมื่อ</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($active as $s): ?>
            <tr class="border-b border-gray-100">
              <td class="py-2"><?= e(trim($s["people_name"] . " " . $s["people_surname"]) ?: $s["people_id"]) ?><?= (int)$s["people_exit"] ? ' <span class="text-amber-700">(พ้นสภาพ — ไม่มีผล)</span>' : "" ?></td>
              <td><?= e($s["granted_by"]) ?></td>
              <td><?= e($s["granted_at"]) ?></td>
              <td class="text-right">
                <form method="post" action="?p=staff_admin_revoke" class="inline">
                  <?= Security::csrfField() ?>
                  <input type="hidden" name="people_id" value="<?= e($s["people_id"]) ?>">
                  <button class="text-red-700 hover:underline" data-confirm-click="ถอดถอนสิทธิ์ผู้ดูแลระบบของ <?= e(trim($s["people_name"] . " " . $s["people_surname"])) ?>?">ถอดถอน</button>
                </form>
              </td>
            </tr>
          <?php endforeach ?>
          </tbody>
        </table>
      <?php endif ?>
      <form method="post" action="?p=staff_admin_grant" class="flex flex-wrap items-end gap-3 text-xs">
        <?= Security::csrfField() ?>
        <label class="flex-1 min-w-64">ค้นหาบุคลากร
          <input id="staffFilter" class="<?= INPUT ?> mt-1" placeholder="พิมพ์ชื่อหรือนามสกุล" autocomplete="off"></label>
        <label class="flex-1 min-w-64">เลือกบุคลากร
          <select id="staffSelect" name="people_id" class="<?= INPUT ?> mt-1 bg-white" required>
            <option value="">— เลือก (<?= count($cands) ?> คน) —</option>
            <?php foreach ($cands as $c): ?>
              <option value="<?= e($c["people_id"]) ?>"><?= e($c["people_name"] . " " . $c["people_surname"]) ?></option>
            <?php endforeach ?>
          </select></label>
        <button class="<?= BTN_GREEN ?>" data-confirm-click="แต่งตั้งบุคลากรที่เลือกเป็นผู้ดูแลระบบ?"><i class="fa-solid fa-user-plus"></i> แต่งตั้ง</button>
      </form>
      <script>
        (function () {
          const f = document.getElementById('staffFilter'), sel = document.getElementById('staffSelect');
          f.addEventListener('input', function () {
            const q = f.value.trim().toLowerCase();
            let first = null;
            Array.from(sel.options).forEach(function (o, i) {
              if (i === 0) return;
              const show = q === '' || o.text.toLowerCase().includes(q);
              o.hidden = !show;
              if (show && !first) first = o;
            });
            if (q !== '' && first) sel.value = first.value;
          });
        })();
      </script>
      <?php
      card_close();

      card_open("fa-user-shield", "บัญชีผู้ดูแลระบบ (ชื่อผู้ใช้ / รหัสผ่าน)");
      ?>
      <table class="w-full text-xs text-slate-600">
        <thead><tr class="border-b text-left text-slate-500"><th class="py-2">ชื่อผู้ใช้</th><th>ชื่อที่แสดง</th><th>สถานะ</th><th>เข้าระบบล่าสุด</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($list as $a): ?>
          <tr class="border-b border-gray-100">
            <td class="py-2 font-mono"><?= e($a["username"]) ?></td>
            <td><?= e($a["display_name"]) ?></td>
            <td><?= (int)$a["is_active"] ? '<span class="text-emerald-700">ใช้งาน</span>' : '<span class="text-gray-400">ปิดใช้งาน</span>' ?></td>
            <td><?= e($a["last_login_at"] ?? "-") ?></td>
            <td class="text-right">
              <form method="post" action="?p=admin_toggle" class="inline">
                <?= Security::csrfField() ?>
                <input type="hidden" name="id" value="<?= (int)$a["id"] ?>">
                <input type="hidden" name="active" value="<?= (int)$a["is_active"] ? "0" : "1" ?>">
                <button class="text-cyan-700 hover:underline" <?= (int)$a["is_active"] ? 'data-confirm-click="ปิดใช้งานบัญชี ' . e($a["username"]) . '?"' : "" ?>>
                  <?= (int)$a["is_active"] ? "ปิดใช้งาน" : "เปิดใช้งาน" ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
      <?php
      card_close();
      card_open("fa-user-plus", "เพิ่มผู้ดูแล / เปลี่ยนรหัสผ่าน");
      ?>
      <form method="post" action="?p=admin_save" class="grid grid-cols-1 md:grid-cols-2 gap-3 max-w-2xl" autocomplete="off">
        <?= Security::csrfField() ?>
        <label class="text-xs">ชื่อผู้ใช้ <span class="text-gray-400">(ถ้ามีอยู่แล้วจะเป็นการเปลี่ยนรหัสผ่าน)</span>
          <input name="username" class="<?= INPUT ?> mt-1" required pattern="[A-Za-z0-9_.\-]{3,50}"></label>
        <label class="text-xs">ชื่อที่แสดง<input name="display_name" class="<?= INPUT ?> mt-1"></label>
        <label class="text-xs">รหัสผ่าน (อย่างน้อย 8 ตัว)<input name="password" type="password" class="<?= INPUT ?> mt-1" required minlength="8" autocomplete="new-password"></label>
        <label class="text-xs">ยืนยันรหัสผ่าน<input name="password2" type="password" class="<?= INPUT ?> mt-1" required minlength="8" autocomplete="new-password"></label>
        <div><button class="<?= BTN_GREEN ?>"><i class="fa-solid fa-floppy-disk"></i> บันทึก</button></div>
      </form>
      <?php
      card_close();
    });
    break;

  case "impersonate":
    $cands = Impersonate::candidates();
    $recent = AppAdmin::auditLog(20, "impersonate_start");
    page("สวมสิทธิ์ผู้ใช้", "impersonate", function () use ($cands, $recent) {
      card_open("fa-user-secret", "สวมสิทธิ์ผู้ใช้");
      ?>
      <p class="text-xs text-gray-500 mb-1">ใช้ระบบในฐานะบุคลากรที่เลือก เพื่อดูสิ่งที่ผู้ใช้เห็นหรือช่วยแก้ปัญหา — เมนูและข้อมูลเป็นของผู้ใช้คนนั้นทั้งหมด</p>
      <ul class="text-xs text-gray-500 mb-4 list-disc ml-5">
        <li>สิ่งที่บันทึกหรือแก้ไขระหว่างนี้จะเป็นข้อมูลของผู้ใช้คนนั้น ประวัติการดำเนินการระบุว่าเป็นคุณทำแทน</li>
        <li>ระหว่างสวมสิทธิ์จะไม่มีสิทธิ์ผู้ดูแลระบบ กด “กลับเป็นผู้ดูแลระบบ” ที่แถบด้านบน หรือออกจากระบบ เพื่อกลับมา</li>
        <li>กลับเป็นผู้ดูแลอัตโนมัติเมื่อครบ <?= Impersonate::MAX_SECONDS / 3600 ?> ชั่วโมง</li>
      </ul>
      <form method="post" action="?p=impersonate_start" class="flex flex-wrap items-end gap-3 text-xs">
        <?= Security::csrfField() ?>
        <label class="flex-1 min-w-64">ค้นหาบุคลากร
          <input id="impFilter" class="<?= INPUT ?> mt-1" placeholder="พิมพ์ชื่อ นามสกุล หรือตำแหน่ง" autocomplete="off"></label>
        <label class="flex-1 min-w-64">เลือกบุคลากร
          <select id="impSelect" name="people_id" class="<?= INPUT ?> mt-1 bg-white" required>
            <option value="">— เลือก (<?= count($cands) ?> คน) —</option>
            <?php foreach ($cands as $c): ?>
              <option value="<?= e($c["people_id"]) ?>"><?= e($c["people_name"] . " " . $c["people_surname"] . ($c["positions"] ? " — " . $c["positions"] : "")) ?></option>
            <?php endforeach ?>
          </select></label>
        <button class="<?= BTN_PRIMARY ?>" data-confirm-click="สวมสิทธิ์เป็นบุคลากรที่เลือก?"><i class="fa-solid fa-user-secret"></i> สวมสิทธิ์</button>
      </form>
      <script>
        (function () {
          const f = document.getElementById('impFilter'), sel = document.getElementById('impSelect');
          f.addEventListener('input', function () {
            const q = f.value.trim().toLowerCase();
            let first = null;
            Array.from(sel.options).forEach(function (o, i) {
              if (i === 0) return;
              const show = q === '' || o.text.toLowerCase().includes(q);
              o.hidden = !show;
              if (show && !first) first = o;
            });
            if (q !== '' && first) sel.value = first.value;
          });
        })();
      </script>
      <?php
      card_close();
      if ($recent) {
        card_open("fa-clock-rotate-left", "การสวมสิทธิ์ล่าสุด");
        ?>
        <table class="w-full text-xs text-slate-600">
          <thead><tr class="border-b text-left text-slate-500"><th class="py-2">เวลา</th><th>ผู้ดูแล</th><th>ผล</th><th>ผู้ใช้</th></tr></thead>
          <tbody>
          <?php foreach ($recent as $r): $d = json_decode((string)$r["detail"], true); ?>
            <tr class="border-b border-gray-100">
              <td class="py-2 whitespace-nowrap"><?= e($r["created_at"]) ?></td><td><?= e($r["actor"]) ?></td>
              <td class="<?= $r["result"] === "ok" ? "text-emerald-700" : "text-red-700" ?>"><?= e($r["result"]) ?></td>
              <td><?= e(is_array($d) ? ($d["name"] ?? "") : $r["detail"]) ?></td>
            </tr>
          <?php endforeach ?>
          </tbody>
        </table>
        <?php
        card_close();
      }
    });
    break;

  case "log":
    $rows = AppAdmin::auditLog(200);
    page("ประวัติการดำเนินการ", "log", function () use ($rows) {
      card_open("fa-clock-rotate-left", "ประวัติการดำเนินการล่าสุด 200 รายการ");
      ?>
      <div class="overflow-x-auto"><table class="w-full text-xs text-slate-600">
        <thead><tr class="border-b text-left text-slate-500"><th class="py-2">เวลา</th><th>ผู้ดำเนินการ</th><th>การกระทำ</th><th>ผล</th><th>IP</th><th>รายละเอียด</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr class="border-b border-gray-100 align-top">
            <td class="py-2 whitespace-nowrap"><?= e($r["created_at"]) ?></td><td><?= e($r["actor"]) ?></td><td><?= e($r["action"]) ?></td>
            <td class="<?= $r["result"] === "ok" ? "text-emerald-700" : "text-red-700" ?>"><?= e($r["result"]) ?></td><td><?= e($r["ip"]) ?></td>
            <td><?php if ($r["detail"] !== null && $r["detail"] !== ""): ?><details><summary class="cursor-pointer text-cyan-700">ดู</summary><pre class="out mt-1 bg-gray-50 p-2 rounded max-w-xl"><?= e($r["detail"]) ?></pre></details><?php endif ?></td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table></div>
      <?php
      card_close();
    });
    break;

  default:
    $m = new Migrator();
    $pending = count($m->pending());
    $u = new SelfUpdate();
    $why = $u->unavailable();
    page("ภาพรวม", "home", function () use ($pending, $why) {
      $cfg = Database::config() ?? [];
      card_open("fa-gauge", "ภาพรวมระบบ");
      ?>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <a href="?p=migrations" class="block border rounded-lg p-4 hover:border-cyan-600">
          <i class="fa-solid fa-database text-cyan-700 mr-1"></i> Migrations
          <div class="mt-2 text-lg <?= $pending ? "text-amber-700" : "text-emerald-700" ?>"><?= $pending ? "ค้าง $pending รายการ" : "เป็นปัจจุบัน" ?></div></a>
        <a href="?p=update" class="block border rounded-lg p-4 hover:border-cyan-600">
          <i class="fa-solid fa-cloud-arrow-down text-cyan-700 mr-1"></i> อัปเดตระบบ
          <div class="mt-2 <?= $why ? "text-gray-500" : "text-emerald-700 text-lg" ?>"><?= $why ? e($why) : "พร้อมใช้งาน" ?></div></a>
        <div class="border rounded-lg p-4">
          <i class="fa-solid fa-server text-cyan-700 mr-1"></i> สภาพแวดล้อม
          <div class="mt-2 text-gray-600">PHP <?= e(PHP_VERSION) ?> · <?= e(Database::connect()->server_info) ?></div>
          <div class="text-gray-600">ฐานข้อมูล: <?= e($cfg["db"]["name"] ?? "") ?> · RMS: <?= !empty($cfg["rms"]["host"]) ? "ตั้งค่าแล้ว" : '<span class="text-amber-700">ยังไม่ตั้งค่า</span>' ?></div>
        </div>
      </div>
      <?php
      card_close();
    });
}
