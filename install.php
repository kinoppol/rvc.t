<?php
/**
 * ตัวติดตั้ง teacher@RVC (ติดตั้งซ้ำได้)
 * 1) ตรวจความพร้อม  2) ตั้งค่าฐานข้อมูล  3) ตั้งค่าผู้ดูแลระบบ  4) เสร็จสิ้น
 * เมื่อติดตั้งแล้ว (มี config.php และ install.lock) จะเปิดได้เฉพาะผู้ดูแลระบบที่เข้าสู่ระบบแล้ว
 * หากลืมรหัสผ่านผู้ดูแล ให้ลบไฟล์ install.lock บนเซิร์ฟเวอร์แล้วเปิดหน้านี้ใหม่
 */
require_once __DIR__ . "/auto_load.php";
require_once __DIR__ . "/system/layout.php";

const ROOT = __DIR__;
const CONFIG_FILE = __DIR__ . "/config.php";
const LOCK_FILE = __DIR__ . "/install.lock";
const MIN_PHP = "8.2.0";

$installed = is_file(CONFIG_FILE) && is_file(LOCK_FILE);
$justFinished = ($_GET["step"] ?? "") === "done" && !empty($_SESSION["install"]["finished"]);
if ($installed && !Security::isAppAdmin() && !$justFinished) {
  layout_head("ตัวติดตั้ง", "");
  echo '<div class="w-full max-w-3xl mx-auto">';
  card_open("fa-lock", "ระบบติดตั้งแล้ว");
  echo '<p class="text-xs text-gray-600">การติดตั้งซ้ำทำได้เฉพาะผู้ดูแลระบบ กรุณา <a class="text-cyan-700 hover:underline" href="system/?p=login">เข้าสู่ระบบผู้ดูแล</a> ก่อน</p>';
  echo '<p class="text-xs text-gray-500 mt-2">หากลืมรหัสผ่านผู้ดูแลทุกบัญชี ให้ลบไฟล์ <code>install.lock</code> ในโฟลเดอร์ของระบบบนเซิร์ฟเวอร์ แล้วเปิดหน้านี้ใหม่</p>';
  card_close();
  echo '</div>';
  layout_foot("");
  exit;
}

$S = &$_SESSION["install"];
if (!is_array($S)) $S = [];
$step = (string)($_GET["step"] ?? "check");
$isPost = $_SERVER["REQUEST_METHOD"] === "POST";
$error = null;

if ($isPost && !Security::csrfValid()) {
  $error = "หน้าเว็บหมดอายุ กรุณาลองใหม่อีกครั้ง";
  $isPost = false;
}

// ---------------------------------------------------------------- helpers
function requirements(): array
{
  $writable = function (string $path): bool {
    if (!file_exists($path)) @mkdir($path, 0775, true);
    return is_dir($path) && is_writable($path);
  };
  $configOk = is_file(CONFIG_FILE) ? is_writable(CONFIG_FILE) && is_writable(ROOT) : is_writable(ROOT);
  $git = false;
  if (Env::canRun()) {
    $r = Env::run(["git", "--version"], 10, ROOT);
    $git = $r["code"] === 0 ? trim($r["out"]) : false;
  }
  $v = PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;
  // [ชื่อ, ผ่าน, คำอธิบาย, จำเป็น, แพ็กเกจ apt ที่ต้องติดตั้งถ้าไม่ผ่าน]
  $ext = fn(string $name, bool $ok, string $why, bool $req, ?string $pkg) =>
    ["ส่วนขยาย $name", $ok, $why, $req, $pkg !== null ? "php$v-$pkg" : null];
  return [
    ["PHP " . MIN_PHP . " ขึ้นไป", version_compare(PHP_VERSION, MIN_PHP, ">="), "พบ PHP " . PHP_VERSION, true, null],
    $ext("mysqli", extension_loaded("mysqli"), "เชื่อมต่อ MariaDB", true, "mysql"),
    $ext("mbstring", extension_loaded("mbstring"), "จัดการข้อความภาษาไทย", true, "mbstring"),
    $ext("iconv", extension_loaded("iconv"), "แปลงภาษาไทยในไฟล์ PDF (FPDF)", true, "common"),
    $ext("json", extension_loaded("json"), "รับ-ส่งข้อมูลระหว่างหน้าเว็บกับเซิร์ฟเวอร์", true, "common"),
    $ext("session", extension_loaded("session"), "การเข้าสู่ระบบ", true, "common"),
    $ext("filter", extension_loaded("filter"), "ตรวจรูปแบบข้อมูล เช่น URL", true, "common"),
    $ext("zip", class_exists("ZipArchive"), "นำเข้า/ส่งออกไฟล์สำรอง .zip", true, "zip"),
    $ext("zlib", extension_loaded("zlib"), "ไฟล์สำรอง .sql.gz และบีบอัด PDF", true, "common"),
    $ext("curl", extension_loaded("curl"), "ตรวจว่าเชื่อมต่อระบบ RMS ได้หรือไม่", false, "curl"),
    $ext("gd", extension_loaded("gd"), "ใส่รูป GIF ในไฟล์ PDF", false, "gd"),
    $ext("posix", function_exists("posix_geteuid"), "ตรวจเจ้าของไฟล์ก่อนอัปเดตระบบ", false, "common"),
    ["OPcache", function_exists("opcache_reset"), "แนะนำเพื่อความเร็ว", false, "php$v-opcache"],
    ["proc_open และ git", (bool)$git, $git ?: "ต้องมีเพื่อใช้ปุ่มอัปเดตระบบ (ติดตั้ง git และเปิดใช้ proc_open)", false, (bool)$git ? null : "git"],
    ["เขียนไฟล์ config.php ได้", $configOk, "โฟลเดอร์ระบบต้องเขียนได้เพื่อสร้าง config.php และ install.lock", true, null],
    ["เขียนโฟลเดอร์ logs/ ได้", $writable(ROOT . "/logs"), "เก็บบันทึกการจำกัดการเข้าสู่ระบบและไฟล์สำรอง", true, null],
    ["เขียนโฟลเดอร์ public/files/ ได้", $writable(ROOT . "/public/files"), "เก็บไฟล์แนบที่อัปโหลด", true, null],
    ["ขนาดไฟล์อัปโหลดสูงสุด", Backup::maxUpload() >= 32 * 1024 * 1024, "รับได้ " . Backup::humanSize(Backup::maxUpload())
      . " (upload_max_filesize / post_max_size) — ไฟล์สำรองที่ใหญ่กว่านี้ให้วางไว้ที่ logs/import/ แทนการอัปโหลด", false, null],
  ];
}

function requirements_ok(): bool
{
  foreach (requirements() as $r) if ($r[3] && !$r[1]) return false;
  return true;
}

function db_connect(array $c, bool $withDb): mysqli
{
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  $link = new mysqli($c["host"], $c["user"], $c["pwd"], $withDb ? $c["name"] : null, (int)$c["port"]);
  $link->set_charset("utf8mb4");
  return $link;
}

function server_ok(mysqli $link): array
{
  $info = $link->server_info;
  $isMaria = stripos($info, "mariadb") !== false;
  preg_match('/(\d+)\.(\d+)/', $info, $m);
  $major = (int)($m[1] ?? 0);
  // บางรุ่นของ MariaDB รายงาน 5.5.5-10.x
  if (preg_match('/5\.5\.5-(\d+)/', $info, $mm)) $major = (int)$mm[1];
  $ok = $isMaria ? $major >= 10 : $major >= 8;
  return [$ok, ($isMaria ? "MariaDB " : "MySQL ") . $info];
}

function table_count(mysqli $link, string $db): int
{
  return (int)Database::run($link, "SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema = ?", [$db])->fetch_assoc()["c"];
}

function write_config(array $cfg): bool
{
  $php = "<?php\n// สร้างโดย install.php เมื่อ " . date("Y-m-d H:i:s") . "\n// ห้ามเผยแพร่หรือ commit ไฟล์นี้ (อยู่ใน .gitignore)\nreturn " . var_export($cfg, true) . ";\n";
  $tmp = CONFIG_FILE . ".tmp";
  if (@file_put_contents($tmp, $php, LOCK_EX) === false) return false;
  @chmod($tmp, 0640);
  return @rename($tmp, CONFIG_FILE);
}

function steps_bar(string $current): void
{
  $steps = ["check" => "ตรวจความพร้อม", "database" => "ฐานข้อมูล", "admin" => "ผู้ดูแลระบบ", "done" => "เสร็จสิ้น"];
  $keys = array_keys($steps);
  $idx = array_search($current, $keys, true);
  echo '<div class="flex flex-wrap gap-2 text-xs mb-2">';
  foreach ($keys as $i => $k) {
    $cls = $i < $idx ? "bg-emerald-600 text-white" : ($i === $idx ? "bg-cyan-700 text-white" : "bg-gray-200 text-gray-500");
    echo '<span class="rounded-full px-3 py-1 ' . $cls . '">' . ($i + 1) . '. ' . e($steps[$k]) . '</span>';
  }
  echo '</div>';
}

// ขั้นถัดไปเข้าได้เมื่อผ่านรายการที่จำเป็นครบเท่านั้น
if (in_array($step, ["database", "admin"], true) && !requirements_ok()) {
  header("Location: install.php?step=check");
  exit;
}

// ---------------------------------------------------------------- POST handlers
if ($isPost && $step === "database") {
  @set_time_limit(600);
  $old = Database::config() ?? [];
  $c = [
    "host" => trim((string)($_POST["host"] ?? "localhost")),
    "port" => (int)($_POST["port"] ?? 3306) ?: 3306,
    "name" => trim((string)($_POST["name"] ?? "")),
    "user" => trim((string)($_POST["user"] ?? "")),
    "pwd" => (string)($_POST["pwd"] ?? ""),
  ];
  // เว้นว่างรหัสผ่าน = ใช้รหัสเดิมจาก config.php (กรณีติดตั้งซ้ำ)
  if ($c["pwd"] === "" && !empty($_POST["keep_pwd"]) && isset($old["db"]["pwd"])) $c["pwd"] = $old["db"]["pwd"];
  $rms = [
    "host" => trim((string)($_POST["rms_host"] ?? "")),
    "port" => (int)($_POST["rms_port"] ?? 3306) ?: 3306,
    "name" => trim((string)($_POST["rms_name"] ?? "")),
    "user" => trim((string)($_POST["rms_user"] ?? "")),
    "pwd" => (string)($_POST["rms_pwd"] ?? ""),
  ];
  if ($rms["pwd"] === "" && isset($old["rms"]["pwd"]) && ($old["rms"]["host"] ?? "") === $rms["host"]) $rms["pwd"] = $old["rms"]["pwd"];
  $mode = (string)($_POST["mode"] ?? "");
  $source = ($_POST["source"] ?? "new") === "import" ? "import" : "new";
  $S["source"] = $source;
  $S["form"] = array_merge($c, ["pwd" => ""], ["rms" => array_merge($rms, ["pwd" => ""])]);

  if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $c["name"])) {
    $error = "ชื่อฐานข้อมูลใช้ได้เฉพาะ A-Z a-z 0-9 _";
  } else {
    try {
      $link = db_connect($c, false);
      [$verOk, $verText] = server_ok($link);
      if (!$verOk) throw new RuntimeException("ต้องใช้ MariaDB 10 ขึ้นไป (พบ $verText)");
      $link->query("CREATE DATABASE IF NOT EXISTS `{$c["name"]}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
      $link->select_db($c["name"]);
      $tables = table_count($link, $c["name"]);

      if ($source === "import") {
        if ($tables > 0 && trim((string)($_POST["confirm_name"] ?? "")) !== $c["name"]) {
          $S["need_mode"] = ["tables" => $tables, "name" => $c["name"], "import" => true];
          throw new RuntimeException("ฐานข้อมูล {$c["name"]} มีข้อมูลอยู่แล้ว $tables ตาราง ตารางที่อยู่ในไฟล์สำรองจะถูกแทนที่ — พิมพ์ชื่อฐานข้อมูลเพื่อยืนยัน แล้วเลือกไฟล์อีกครั้ง");
        }
        $server = (string)($_POST["server_file"] ?? "");
        if ($server !== "") {
          $list = Backup::serverFiles();
          if (!isset($list[$server])) throw new RuntimeException("ไม่พบไฟล์ที่เลือกใน logs/import/");
          [$src, $orig] = [$list[$server], $server];
        } else {
          $up = $_FILES["backup_file"] ?? null;
          if (!$up || ($up["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($up["tmp_name"])) {
            $err = $up["error"] ?? UPLOAD_ERR_NO_FILE;
            throw new RuntimeException(in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
              ? "ไฟล์ใหญ่เกินที่เซิร์ฟเวอร์รับได้ (" . Backup::humanSize(Backup::maxUpload()) . ") ให้วางไฟล์ไว้ที่ logs/import/ แล้วเลือกจากรายการ"
              : "กรุณาเลือกไฟล์สำรองที่จะนำเข้า");
          }
          [$src, $orig] = [$up["tmp_name"], (string)$up["name"]];
        }
        $prepared = Backup::prepare($src, $orig);
        try {
          $imp = (new Backup($link))->import($prepared);
        } finally {
          Backup::cleanup($prepared);
        }
        $r = (new Migrator($link))->migrate("installer");
        if (!$r["ok"]) throw new RuntimeException("นำเข้าข้อมูลแล้ว แต่รัน migration {$r["failed"]} ไม่สำเร็จ: {$r["error"]}");
        $cfg = [
          "db" => $c,
          "rms" => $rms["host"] !== "" ? $rms : null,
          "app" => [
            "self_update" => !empty($_POST["self_update"]),
            "installed_at" => $old["app"]["installed_at"] ?? date("Y-m-d H:i:s"),
            "updated_at" => date("Y-m-d H:i:s"),
          ],
        ];
        if (!write_config($cfg)) throw new RuntimeException("เขียนไฟล์ config.php ไม่ได้ ตรวจสิทธิ์การเขียนโฟลเดอร์ระบบ");
        $S["db_done"] = true;
        $S["db_summary"] = ["mode" => "import", "migrations" => $r["ran"], "server" => $verText,
          "import" => ["file" => $orig, "tables" => count($imp["tables"]), "files" => $imp["files"]]];
        unset($S["need_mode"]);
        header("Location: install.php?step=admin");
        exit;
      } elseif ($tables > 0 && $mode === "") {
        $S["need_mode"] = ["tables" => $tables, "name" => $c["name"]];
        $error = null;
      } else {
        if ($mode === "fresh" && $tables > 0) {
          if (trim((string)($_POST["confirm_name"] ?? "")) !== $c["name"]) {
            throw new RuntimeException("พิมพ์ชื่อฐานข้อมูลเพื่อยืนยันการล้างข้อมูลไม่ถูกต้อง");
          }
          $link->query("SET FOREIGN_KEY_CHECKS=0");
          $res = Database::run($link, "SELECT table_name t, table_type tt FROM information_schema.tables WHERE table_schema = ?", [$c["name"]]);
          foreach ($res->fetch_all(MYSQLI_ASSOC) as $t) {
            $link->query(($t["tt"] === "VIEW" ? "DROP VIEW" : "DROP TABLE") . " IF EXISTS `" . str_replace("`", "``", $t["t"]) . "`");
          }
          $link->query("SET FOREIGN_KEY_CHECKS=1");
          $tables = 0;
        }
        $m = new Migrator($link);
        if ($tables === 0) {
          $m->execute((string)file_get_contents(ROOT . "/install/schema.sql"));
          $m->execute((string)file_get_contents(ROOT . "/install/seed.sql"));
        }
        $r = $m->migrate("installer");
        if (!$r["ok"]) throw new RuntimeException("รัน migration {$r["failed"]} ไม่สำเร็จ: {$r["error"]}");

        $cfg = [
          "db" => $c,
          "rms" => $rms["host"] !== "" ? $rms : null,
          "app" => [
            "self_update" => !empty($_POST["self_update"]),
            "installed_at" => $old["app"]["installed_at"] ?? date("Y-m-d H:i:s"),
            "updated_at" => date("Y-m-d H:i:s"),
          ],
        ];
        if (!write_config($cfg)) throw new RuntimeException("เขียนไฟล์ config.php ไม่ได้ ตรวจสิทธิ์การเขียนโฟลเดอร์ระบบ");
        $S["db_done"] = true;
        $S["db_summary"] = ["mode" => $tables === 0 ? "fresh" : "keep", "migrations" => $r["ran"], "server" => $verText];
        unset($S["need_mode"]);
        header("Location: install.php?step=admin");
        exit;
      }
    } catch (Throwable $e) {
      $error = $e->getMessage();
    }
  }
}

if ($isPost && $step === "admin") {
  if (empty($S["db_done"]) && !$installed) {
    header("Location: install.php?step=database");
    exit;
  }
  try {
    $admin = new AppAdmin(Database::connect());
    if (!empty($_POST["skip"]) && $admin->count() > 0) {
      // ใช้บัญชีเดิม
    } else {
      $u = trim((string)($_POST["username"] ?? ""));
      $problem = !AppAdmin::validUsername($u) ? "ชื่อผู้ใช้ใช้ได้เฉพาะ a-z 0-9 _ . - ยาว 3-50 ตัว"
        : AppAdmin::passwordProblem((string)($_POST["password"] ?? ""), (string)($_POST["password2"] ?? ""));
      if ($problem) throw new RuntimeException($problem);
      $admin->save($u, trim((string)($_POST["display_name"] ?? "")), (string)$_POST["password"]);
      $S["admin_user"] = $u;
    }
    if (@file_put_contents(LOCK_FILE, "installed " . date("c") . "\n") === false) {
      throw new RuntimeException("สร้างไฟล์ install.lock ไม่ได้");
    }
    $S["finished"] = true;
    AppAdmin::audit("install", "ok", ["admin" => $S["admin_user"] ?? "(เดิม)", "db" => $S["db_summary"] ?? null]);
    header("Location: install.php?step=done");
    exit;
  } catch (Throwable $e) {
    $error = $e->getMessage();
  }
}

// ---------------------------------------------------------------- views
layout_head($installed ? "ติดตั้งซ้ำ" : "ติดตั้งระบบ", "", "", Security::isAppAdmin() ? ($_SESSION["sess_name"] ?? "") : null);
echo '<div class="w-full max-w-3xl mx-auto">';
steps_bar(in_array($step, ["check", "database", "admin", "done"], true) ? $step : "check");
if ($error) alert_box(["type" => "error", "message" => $error]);

if ($step === "check") {
  $reqs = requirements();
  $allOk = !in_array(false, array_map(fn($r) => !$r[3] || $r[1], $reqs), true);
  card_open("fa-list-check", "ตรวจความพร้อมของเซิร์ฟเวอร์");
  if ($installed) echo '<p class="text-xs text-amber-700 mb-3"><i class="fa-solid fa-circle-info mr-1"></i>ระบบติดตั้งแล้ว การติดตั้งซ้ำจะเขียน config.php ใหม่ เลือกได้ว่าจะคงข้อมูลเดิมหรือล้างฐานข้อมูล</p>';
  echo '<table class="w-full text-xs text-slate-600"><tbody>';
  $missReq = $missOpt = [];
  foreach ($reqs as [$label, $ok, $note, $required, $pkg]) {
    $icon = $ok ? '<i class="fa-solid fa-circle-check text-emerald-600"></i>' : ($required ? '<i class="fa-solid fa-circle-xmark text-red-600"></i>' : '<i class="fa-solid fa-triangle-exclamation text-amber-600"></i>');
    $hint = (!$ok && $pkg) ? '<div class="text-[11px] mt-0.5"><code class="bg-gray-100 px-1 rounded">' . e($pkg) . '</code></div>' : "";
    if (!$ok && $pkg) { if ($required) $missReq[$pkg] = $pkg; else $missOpt[$pkg] = $pkg; }
    echo '<tr class="border-b border-gray-100"><td class="py-2 w-6">' . $icon . '</td><td>' . e($label) . ($required ? "" : ' <span class="text-gray-400">(ไม่บังคับ)</span>') . '</td><td class="text-gray-500">' . e($note) . $hint . '</td></tr>';
  }
  echo '</tbody></table>';
  $aptBox = function (array $pkgs, string $title, string $cls) {
    if (!$pkgs) return;
    echo '<div class="mt-3 text-xs ' . $cls . '"><p class="mb-1">' . e($title) . '</p>'
      . '<pre class="bg-gray-800 text-gray-100 rounded p-2 overflow-x-auto select-all">sudo apt update' . "\n"
      . 'sudo apt install ' . e(implode(" ", $pkgs)) . "\n"
      . 'sudo systemctl reload apache2</pre>'
      . '<p class="text-gray-400 mt-1">ถ้าใช้ PHP-FPM ให้รีสตาร์ต php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '-fpm ด้วย — ถ้าติดตั้งแพ็กเกจแล้วยังไม่ผ่าน ให้เปิดใช้ด้วย phpenmod ชื่อส่วนขยาย</p></div>';
  };
  $aptBox($missReq, "ติดตั้งส่วนที่จำเป็นด้วยคำสั่ง (Debian/Ubuntu):", "text-red-700");
  $aptBox($missOpt, "ส่วนที่ไม่บังคับ แต่แนะนำให้ติดตั้ง:", "text-amber-700");
  if (!$allOk) echo '<p class="text-xs text-red-700 mt-3">แก้ไขรายการที่ไม่ผ่านแล้วกดตรวจอีกครั้ง (สิทธิ์โฟลเดอร์บน Linux: <code>chown -R www-data:www-data ' . e(ROOT) . '</code>)</p>';
  echo '<div class="mt-4 flex gap-2"><a href="install.php?step=check" class="' . BTN_GRAY . '"><i class="fa-solid fa-rotate"></i> ตรวจอีกครั้ง</a>';
  if ($allOk) echo '<a href="install.php?step=database" class="' . BTN_PRIMARY . '">ถัดไป <i class="fa-solid fa-angle-right"></i></a>';
  echo '</div>';
  card_close();
}

if ($step === "database") {
  $old = Database::config() ?? [];
  $f = $S["form"] ?? array_merge($old["db"] ?? ["host" => "localhost", "port" => 3306, "name" => "teacher", "user" => ""], ["rms" => $old["rms"] ?? []]);
  $need = $S["need_mode"] ?? null;
  card_open("fa-database", "ตั้งค่าฐานข้อมูล");
  ?>
  <form method="post" action="install.php?step=database" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-3"
        data-busy-overlay="กำลังติดตั้งฐานข้อมูล" data-busy-steps="เชื่อมต่อฐานข้อมูล|สร้างตาราง|นำเข้าข้อมูลอ้างอิง|รัน migration|บันทึก config.php">
    <?= Security::csrfField() ?>
    <label class="text-xs">โฮสต์<input name="host" class="<?= INPUT ?> mt-1" value="<?= e($f["host"] ?? "localhost") ?>" required></label>
    <label class="text-xs">พอร์ต<input name="port" type="number" class="<?= INPUT ?> mt-1" value="<?= e($f["port"] ?? 3306) ?>"></label>
    <label class="text-xs">ชื่อฐานข้อมูล<input name="name" class="<?= INPUT ?> mt-1" value="<?= e($f["name"] ?? "teacher") ?>" required pattern="[A-Za-z0-9_]+"></label>
    <label class="text-xs">ชื่อผู้ใช้<input name="user" class="<?= INPUT ?> mt-1" value="<?= e($f["user"] ?? "") ?>" required autocomplete="off"></label>
    <label class="text-xs md:col-span-2">รหัสผ่าน<input name="pwd" type="password" class="<?= INPUT ?> mt-1" autocomplete="new-password"
      <?= isset($old["db"]["pwd"]) ? 'placeholder="เว้นว่างเพื่อใช้รหัสผ่านเดิม"' : "" ?>></label>
    <?php if (isset($old["db"]["pwd"])): ?><input type="hidden" name="keep_pwd" value="1"><?php endif ?>

    <details class="md:col-span-2 text-xs border rounded p-3" <?= !empty($f["rms"]["host"]) ? "open" : "" ?>>
      <summary class="cursor-pointer text-gray-600">ฐานข้อมูล RMS (ไม่บังคับ — เว้นว่างถ้ายังไม่มีวิธีเชื่อมต่อ)</summary>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3">
        <label>โฮสต์ RMS<input name="rms_host" class="<?= INPUT ?> mt-1" value="<?= e($f["rms"]["host"] ?? "") ?>"></label>
        <label>พอร์ต<input name="rms_port" type="number" class="<?= INPUT ?> mt-1" value="<?= e($f["rms"]["port"] ?? 3306) ?>"></label>
        <label>ชื่อฐานข้อมูล<input name="rms_name" class="<?= INPUT ?> mt-1" value="<?= e($f["rms"]["name"] ?? "rms2012") ?>"></label>
        <label>ชื่อผู้ใช้<input name="rms_user" class="<?= INPUT ?> mt-1" value="<?= e($f["rms"]["user"] ?? "") ?>" autocomplete="off"></label>
        <label class="md:col-span-2">รหัสผ่าน<input name="rms_pwd" type="password" class="<?= INPUT ?> mt-1" autocomplete="new-password"
          <?= isset($old["rms"]["pwd"]) ? 'placeholder="เว้นว่างเพื่อใช้รหัสผ่านเดิม"' : "" ?>></label>
      </div>
    </details>

    <label class="md:col-span-2 text-xs flex items-center gap-2">
      <input type="checkbox" name="self_update" value="1" <?= ($old["app"]["self_update"] ?? true) ? "checked" : "" ?>>
      เปิดใช้ปุ่ม “อัปเดตระบบ” จาก git ในหน้าผู้ดูแล
    </label>

    <?php $src = $S["source"] ?? "new"; $serverFiles = Backup::serverFiles(); ?>
    <div class="md:col-span-2 border rounded p-3 text-xs">
      <p class="text-gray-600 mb-2">ข้อมูลเริ่มต้น</p>
      <label class="flex items-start gap-2 mb-2"><input type="radio" name="source" value="new" <?= $src === "new" ? "checked" : "" ?> onclick="document.getElementById('importBox').hidden=true">
        <span><b>ติดตั้งโครงสร้างใหม่</b> — ฐานข้อมูลว่างจะได้ตารางและข้อมูลอ้างอิงเริ่มต้น (ถ้ามีข้อมูลอยู่แล้วจะถามต่อ)</span></label>
      <label class="flex items-start gap-2"><input type="radio" name="source" value="import" <?= $src === "import" ? "checked" : "" ?> onclick="document.getElementById('importBox').hidden=false">
        <span><b>นำเข้าจากไฟล์สำรอง</b> — ย้ายข้อมูลจากเซิร์ฟเวอร์เดิม (.zip ที่ส่งออกจากเมนู “สำรอง / ย้ายข้อมูล” หรือ .sql / .sql.gz จาก Adminer)</span></label>
      <div id="importBox" class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3" <?= $src === "import" ? "" : "hidden" ?>>
        <label>ไฟล์สำรอง (ไม่เกิน <?= e(Backup::humanSize(Backup::maxUpload())) ?>)
          <input type="file" name="backup_file" accept=".zip,.sql,.gz" class="<?= INPUT ?> mt-1 bg-white"></label>
        <label>หรือไฟล์ที่วางไว้ใน <code>logs/import/</code>
          <select name="server_file" class="<?= INPUT ?> mt-1 bg-white">
            <option value="">— ใช้ไฟล์ที่อัปโหลด —</option>
            <?php foreach ($serverFiles as $n => $pth): ?><option value="<?= e($n) ?>"><?= e($n) ?> (<?= e(Backup::humanSize(filesize($pth))) ?>)</option><?php endforeach ?>
          </select></label>
        <?php if (!empty($need["import"])): ?>
          <label class="md:col-span-2 text-red-700">พิมพ์ชื่อฐานข้อมูล <b><?= e($need["name"]) ?></b> เพื่อยืนยันการแทนที่ข้อมูล
            <input name="confirm_name" class="<?= INPUT ?> mt-1 max-w-xs" autocomplete="off"></label>
        <?php endif ?>
      </div>
    </div>

    <?php if ($need && empty($need["import"])): ?>
      <div class="md:col-span-2 border border-amber-300 bg-amber-50 rounded p-3 text-xs">
        <p class="text-amber-800 mb-2"><i class="fa-solid fa-triangle-exclamation mr-1"></i>ฐานข้อมูล <b><?= e($need["name"]) ?></b> มีอยู่แล้ว <?= (int)$need["tables"] ?> ตาราง เลือกวิธีติดตั้ง:</p>
        <label class="flex items-start gap-2 mb-2"><input type="radio" name="mode" value="keep" checked>
          <span><b>คงข้อมูลเดิม</b> — รันเฉพาะ migration ที่ค้าง (แนะนำ)</span></label>
        <label class="flex items-start gap-2"><input type="radio" name="mode" value="fresh">
          <span><b class="text-red-700">ล้างฐานข้อมูลและติดตั้งใหม่</b> — ลบทุกตารางแล้วสร้างโครงสร้างใหม่ ข้อมูลเดิมหายถาวร<br>
          พิมพ์ชื่อฐานข้อมูลเพื่อยืนยัน: <input name="confirm_name" class="<?= INPUT ?> mt-1 max-w-xs" autocomplete="off"></span></label>
      </div>
    <?php endif ?>

    <div class="md:col-span-2 flex gap-2">
      <a href="install.php?step=check" class="<?= BTN_GRAY ?>"><i class="fa-solid fa-angle-left"></i> ย้อนกลับ</a>
      <button class="<?= BTN_PRIMARY ?>"><?= $need ? "ยืนยันและติดตั้ง" : "ทดสอบการเชื่อมต่อและติดตั้ง" ?> <i class="fa-solid fa-angle-right"></i></button>
    </div>
  </form>
  <?php
  card_close();
}

if ($step === "admin") {
  if (empty($S["db_done"]) && !$installed) {
    echo '<p class="text-xs">กรุณาตั้งค่าฐานข้อมูลก่อน <a class="text-cyan-700 hover:underline" href="install.php?step=database">ไปขั้นตอนฐานข้อมูล</a></p>';
  } else {
    $sum = $S["db_summary"] ?? null;
    if ($sum) {
      alert_box(["type" => "ok", "message" => ($sum["mode"] === "import" ? "นำเข้าจากไฟล์ " . $sum["import"]["file"] . " (" . $sum["import"]["tables"] . " ตาราง, ไฟล์แนบ " . $sum["import"]["files"] . " ไฟล์)"
        : ($sum["mode"] === "fresh" ? "สร้างฐานข้อมูลใหม่" : "ใช้ฐานข้อมูลเดิม")) . " บน " . $sum["server"]
        . " และรัน migration " . count($sum["migrations"]) . " รายการ", "detail" => implode("\n", $sum["migrations"])]);
    }
    $admins = (new AppAdmin(Database::connect()))->all();
    card_open("fa-user-shield", "ตั้งค่าผู้ดูแลระบบ");
    if ($admins) {
      echo '<p class="text-xs text-gray-600 mb-2">มีบัญชีผู้ดูแลอยู่แล้ว: ' . e(implode(", ", array_column($admins, "username"))) . '</p>';
      echo '<form method="post" action="install.php?step=admin" class="mb-4">' . Security::csrfField()
        . '<input type="hidden" name="skip" value="1"><button class="' . BTN_GRAY . '">ใช้บัญชีเดิม ไม่เพิ่ม <i class="fa-solid fa-angle-right"></i></button></form>'
        . '<p class="text-xs text-gray-500 mb-2">หรือเพิ่มบัญชีใหม่ / ตั้งรหัสผ่านใหม่ให้บัญชีเดิม:</p>';
    }
    ?>
    <form method="post" action="install.php?step=admin" class="grid grid-cols-1 md:grid-cols-2 gap-3" autocomplete="off">
      <?= Security::csrfField() ?>
      <label class="text-xs">ชื่อผู้ใช้<input name="username" class="<?= INPUT ?> mt-1" value="admin" required pattern="[A-Za-z0-9_.\-]{3,50}"></label>
      <label class="text-xs">ชื่อที่แสดง<input name="display_name" class="<?= INPUT ?> mt-1" value="ผู้ดูแลระบบ"></label>
      <label class="text-xs">รหัสผ่าน (อย่างน้อย 8 ตัว)<input name="password" type="password" class="<?= INPUT ?> mt-1" required minlength="8" autocomplete="new-password"></label>
      <label class="text-xs">ยืนยันรหัสผ่าน<input name="password2" type="password" class="<?= INPUT ?> mt-1" required minlength="8" autocomplete="new-password"></label>
      <div class="md:col-span-2"><button class="<?= BTN_GREEN ?>"><i class="fa-solid fa-floppy-disk"></i> บันทึกและเสร็จสิ้น</button></div>
    </form>
    <?php
    card_close();
  }
}

if ($step === "done") {
  $S = [];
  card_open("fa-circle-check", "ติดตั้งเสร็จสิ้น");
  ?>
  <p class="text-xs text-gray-600">สร้าง <code>config.php</code> และ <code>install.lock</code> แล้ว การเปิดหน้านี้อีกครั้งต้องเข้าสู่ระบบผู้ดูแลก่อน</p>
  <div class="mt-4 flex flex-wrap gap-2">
    <a href="./" class="<?= BTN_PRIMARY ?>"><i class="fa-solid fa-house"></i> ไปหน้าหลัก</a>
    <a href="system/?p=login" class="<?= BTN_GREEN ?>"><i class="fa-solid fa-user-shield"></i> เข้าสู่ระบบผู้ดูแล</a>
  </div>
  <?php
  card_close();
}
echo '</div>';
layout_foot("");
