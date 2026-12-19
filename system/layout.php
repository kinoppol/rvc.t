<?php
/**
 * โครงหน้าสำหรับ install.php และหน้าผู้ดูแลระบบ (system/) — ใช้สี ฟอนต์ ไอคอน ชุดเดียวกับระบบหลัก
 */
function e($v): string
{
  return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

/**
 * $app = true: โหลด CSS/JS ของระบบหลัก (jQuery, DataTables, select2 ...) สำหรับแท็บที่แสดงหน้าเดิมของระบบหลัก
 */
function layout_head(string $title, string $base, string $sidebar = "", ?string $user = null, string $logoutAction = "", bool $app = false): void
{
  $GLOBALS["__layout_app"] = $app; ?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/x-icon" href="<?= e($base) ?>images/t.png">
  <title><?= e($title) ?> - teacher@RVC</title>
  <script>/* view transition ที่ถูกยกเลิก (เช่น แท็บไม่ได้แสดงอยู่) ไม่ใช่ error — หน้าเปลี่ยนตามปกติ */['pagereveal','pageswap'].forEach(function(n){addEventListener(n,function(e){var v=e.viewTransition;if(v)[v.ready,v.finished,v.updateCallbackDone].forEach(function(p){p&&p.catch(function(){})})})})</script>
  <link rel="preload" href="<?= e($base) ?>assets/fonts/Sarabun-Regular.ttf" as="font" type="font/ttf" crossorigin>
  <link rel="preload" href="<?= e($base) ?>assets/webfonts/fa-solid-900.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= e($base) ?>assets/css/shell.css?v=<?= @filemtime(__DIR__ . "/../assets/css/shell.css") ?>">
  <link rel="stylesheet" href="<?= e($base) ?>assets/css/output.css?v=<?= @filemtime(__DIR__ . "/../assets/css/output.css") ?>">
  <link rel="stylesheet" href="<?= e($base) ?>assets/css/fontawesome.min.css">
  <link rel="stylesheet" href="<?= e($base) ?>assets/css/solid.min.css">
  <link rel="stylesheet" href="<?= e($base) ?>assets/css/sarabun.css?v=<?= @filemtime(__DIR__ . "/../assets/css/sarabun.css") ?>">
  <?php if ($app): ?>
  <meta name="csrf-token" content="<?= e(Security::csrfToken()) ?>">
  <?php foreach (["jquery-confirm", "datatables.min", "jquery-ui.min", "select2.min"] as $css): ?>
  <link rel="stylesheet" href="<?= e($base) ?>assets/css/<?= $css ?>.css">
  <?php endforeach ?>
  <?php endif ?>
  <style>
    .busy-overlay{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);animation:busyIn .2s ease-out}
    .busy-overlay[hidden]{display:none}
    .busy-box{background:#fff;color:#0f172a;border-radius:12px;padding:28px 32px;width:min(420px,90vw);text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.3)}
    .busy-spin{width:56px;height:56px;margin:0 auto 16px;border-radius:50%;border:5px solid #e2e8f0;border-top-color:#0e7490;animation:busySpin .9s linear infinite}
    .busy-title{font-size:1.1rem;font-weight:700;margin:0 0 6px}
    .busy-step{min-height:1.5em;color:#475569;transition:opacity .3s}
    .busy-step.is-fading{opacity:0}
    .busy-bar{height:6px;border-radius:99px;background:#e2e8f0;overflow:hidden;margin:16px 0 10px}
    .busy-bar::before{content:"";display:block;height:100%;width:40%;border-radius:inherit;background:linear-gradient(90deg,#374151,#0e7490);animation:busyBar 1.4s ease-in-out infinite}
    .busy-meta{font-size:.85rem;color:#64748b}
    .busy-warn{font-size:.85rem;color:#b45309;margin-top:8px}
    @keyframes busySpin{to{transform:rotate(360deg)}}
    @keyframes busyBar{0%{transform:translateX(-100%)}100%{transform:translateX(250%)}}
    @keyframes busyIn{from{opacity:0}}
    @media (prefers-reduced-motion:reduce){.busy-spin,.busy-bar::before{animation-duration:3s}.busy-overlay{animation:none}}
    pre.out{white-space:pre-wrap;word-break:break-all}
  </style>
</head>
<body class="bg-gray">
  <main class="text-sm">
    <!-- หัวหน้าเว็บและเมนูด้านข้างแบบเดียวกับหน้าหลัก (index.php) -->
    <header class="w-full sticky top-0 z-30 shadow">
      <nav class="flex text-white bg-gradient-to-r from-gray-700 to-cyan-700">
        <div class="flex items-center p-3">
          <?php if ($sidebar !== ""): ?>
            <button id="btnHamburger" type="button" aria-label="เปิด/ปิดเมนู" aria-controls="sidebar" aria-expanded="true"
              class="inline-flex items-center justify-center rounded-md text-base text-white h-9 w-9 hover:bg-white/15 active:bg-white/25 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70 transition-colors">
              <i class="fa-solid fa-bars"></i>
            </button>
          <?php else: ?>
            <a href="<?= e($base) ?>" class="inline-flex items-center justify-center rounded-md text-base text-white h-9 w-9 hover:bg-white/15" title="กลับหน้าหลัก">
              <i class="fa-solid fa-house"></i>
            </a>
          <?php endif ?>
        </div>
        <div class="text-base flex items-center"><a href="<?= e($base) ?>" class="hover:text-yellow-200">Teacher@RVC</a><span class="hidden sm:inline"><span class="mx-2 opacity-60">›</span><?= e($title) ?></span></div>
        <div class="flex flex-1 items-center justify-end px-4">
          <?php if ($user !== null): ?>
            <div class="flex items-center h-full ml-4 text-xs">
              <i class="fas fa-user mr-2"></i><?= e($user) ?>
              <?php if ($logoutAction): ?>
                <form method="post" action="<?= e($logoutAction) ?>" class="inline ml-4">
                  <?= Security::csrfField() ?>
                  <button class="hover:text-yellow-200" title="ออกจากระบบ"><i class="fa-solid fa-2x fa-right-from-bracket"></i></button>
                </form>
              <?php endif ?>
            </div>
          <?php endif ?>
        </div>
      </nav>
    </header>
    <div class="flex">
      <?php if ($sidebar !== ""): ?>
        <aside id="sidebar"
          class="min-h-full w-72 shrink-0 h-[calc(100vh-58px)] overflow-y-auto sticky top-[58px] bg-gray-200 px-1 py-3 border-r border-gray-300 text-xs">
          <?= $sidebar ?>
        </aside>
        <div id="sidebarBackdrop"></div>
        <script src="<?= e($base) ?>assets/js/sidebar.js?v=<?= @filemtime(__DIR__ . "/../assets/js/sidebar.js") ?>"></script>
        <script src="<?= e($base) ?>assets/js/menu-groups.js?v=<?= @filemtime(__DIR__ . "/../assets/js/menu-groups.js") ?>"></script>
      <?php endif ?>
      <div class="w-full min-h-[calc(100vh-58px)] flex flex-col bg-gray-100">
        <div class="flex flex-col m-5">
<?php }

function layout_foot(string $base): void
{ ?>
        </div>
      </div>
    </div>
  </main>
  <script src="<?= e($base) ?>assets/js/admin-tabs.js?v=<?= @filemtime(__DIR__ . "/../assets/js/admin-tabs.js") ?>"></script>
  <script src="<?= e($base) ?>system/busy.js?v=<?= @filemtime(__DIR__ . "/busy.js") ?>"></script>
  <?php if (!empty($GLOBALS["__layout_app"])): ?>
  <?php foreach (["jquery-3.7.1", "jquery-confirm", "jquery-ui.min", "dataTables", "moment.min", "dataTables.dateTime.min", "select2.min"] as $js): ?>
  <script src="<?= e($base) ?>assets/js/<?= $js ?>.js"></script>
  <?php endforeach ?>
  <script>
    // หน้าเดิมของระบบหลักใช้ path จากโฟลเดอร์หลัก (controllers/…, pages/…) — เติม ../ ให้คำขอ AJAX
    window.APP_BASE = <?= json_encode($base) ?>;
    $.ajaxPrefilter(function (o) {
      if (o.url && !/^([a-z]+:|\/|\.\.\/|\?|#)/i.test(o.url)) o.url = window.APP_BASE + o.url;
    });
  </script>
  <script src="<?= e($base) ?>assets/js/script.js?v=<?= @filemtime(__DIR__ . "/../assets/js/script.js") ?>"></script>
  <script>if (window.ADMIN_FRAGMENT) getPage(window.ADMIN_FRAGMENT);</script>
  <?php endif ?>
</body>
</html>
<?php }

/** กล่องข้อความแจ้งผล */
function alert_box(?array $flash): void
{
  if (!$flash) return;
  $styles = [
    "ok" => "bg-emerald-50 border-emerald-300 text-emerald-800",
    "error" => "bg-red-50 border-red-300 text-red-800",
    "warn" => "bg-amber-50 border-amber-300 text-amber-800",
    "info" => "bg-cyan-50 border-cyan-300 text-cyan-800",
  ];
  $icons = ["ok" => "fa-circle-check", "error" => "fa-circle-xmark", "warn" => "fa-triangle-exclamation", "info" => "fa-circle-info"];
  $t = $flash["type"] ?? "info";
  echo '<div role="status" class="flash-box border rounded-lg p-3 mb-4 ' . $styles[$t] . '"><i class="fa-solid ' . $icons[$t] . ' mr-2"></i>' . e($flash["message"] ?? "");
  if (!empty($flash["detail"])) {
    echo '<details class="mt-2"><summary class="cursor-pointer text-xs">รายละเอียด</summary><pre class="out text-xs mt-2 bg-white/60 p-2 rounded">' . e($flash["detail"]) . '</pre></details>';
  }
  echo '</div>';
}

function card_open(string $icon, string $title, string $extra = ""): void
{
  echo '<div class="bg-white rounded-lg shadow-lg p-4 mt-4">';
  echo '<div class="flex items-center mb-3"><i class="fas ' . e($icon) . ' text-cyan-700 mr-2"></i><span class="text-sm text-gray-700 font-semibold">' . e($title) . '</span>';
  if ($extra) echo '<div class="ml-auto">' . $extra . '</div>';
  echo '</div>';
}

function card_close(): void
{
  echo '</div>';
}

const BTN = "inline-flex items-center gap-2 rounded py-2 px-4 text-white text-xs disabled:opacity-50";
const BTN_PRIMARY = BTN . " bg-cyan-700 hover:bg-cyan-800";
const BTN_GREEN = BTN . " bg-emerald-600 hover:bg-emerald-700";
const BTN_RED = BTN . " bg-red-700 hover:bg-red-800";
const BTN_GRAY = BTN . " bg-gray-500 hover:bg-gray-600";
const INPUT = "shadow-sm appearance-none border border-gray-300 rounded w-full py-2 px-3 text-gray-700 focus:outline-none focus:border-cyan-600";
