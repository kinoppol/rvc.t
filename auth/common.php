<?php
// ส่วนกลางของเส้นทางเข้าสู่ระบบผ่าน RVC-ONE
require_once dirname(__DIR__) . "/auto_load.php";
require_once dirname(__DIR__) . "/system/layout.php";

const OA_STATE_COOKIE = "oa_state";

function oa_https(): bool
{
  return (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https");
}

/** URL ของโฟลเดอร์หลักของระบบ (รองรับการติดตั้งในโฟลเดอร์ย่อย) */
function oa_base(): string
{
  $dir = rtrim(str_replace("\\", "/", dirname(dirname($_SERVER["SCRIPT_NAME"] ?? "/auth/x.php"))), "/");
  return $dir . "/";
}

/**
 * state ต้องอยู่รอดตอน IdP POST กลับมาข้ามโดเมน ซึ่ง session cookie (SameSite=Lax) จะไม่ถูกส่งมา
 * จึงเก็บคู่ไว้ใน cookie แยก SameSite=None; Secure (บน https) อายุ 10 นาที
 */
function oa_set_state_cookie(string $state): void
{
  $https = oa_https();
  setcookie(OA_STATE_COOKIE, $state, [
    "expires" => $state === "" ? time() - 3600 : time() + 600,
    "path" => oa_base() . "auth/",
    "secure" => $https,
    "httponly" => true,
    "samesite" => $https ? "None" : "Lax",
  ]);
}

function oa_page(int $code, string $title, string $message, string $icon = "fa-circle-exclamation", string $tone = "red"): void
{
  http_response_code($code);
  $base = oa_base();
  layout_head($title, $base);
  ?>
  <div class="max-w-lg mx-auto mt-12 bg-white rounded-lg shadow-lg p-8 text-center">
    <i class="fa-solid <?= e($icon) ?> text-4xl text-<?= e($tone) ?>-700"></i>
    <h1 class="mt-3 text-lg text-gray-800"><?= e($title) ?></h1>
    <p class="mt-2 text-sm text-gray-600"><?= nl2br(e($message)) ?></p>
    <div class="mt-6 flex flex-wrap justify-center gap-2">
      <a href="<?= e($base) ?>auth/login.php" class="<?= BTN_PRIMARY ?>"><i class="fa-solid fa-right-to-bracket"></i> ลองเข้าสู่ระบบอีกครั้ง</a>
      <a href="<?= e($base) ?>" class="<?= BTN_GRAY ?>"><i class="fa-solid fa-house"></i> หน้าหลัก</a>
    </div>
  </div>
  <?php
  layout_foot($base);
  exit;
}
