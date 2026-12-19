<?php
/**
 * หน้า "ภาพรวมระบบ" — ตัวเลขสรุป แผนภูมิ และสถานะระบบ
 * แผนภูมิวาดด้วย HTML/CSS (ไม่ใช้ไลบรารีภายนอก) · ชี้เมาส์ดูค่า · ทุกแผนภูมิมี "ดูเป็นตาราง"
 * สีชุด (categorical) ตามลำดับคงที่: ฟ้า ส้ม เขียวน้ำทะเล และเทาสำหรับ "อื่น ๆ"
 */

const DASH_SERIES = ["ลาป่วย" => "#257de0", "ลากิจส่วนตัว" => "#f47230", "ไปราชการ" => "#00b894", "อื่น ๆ" => "#9ca3af"];
const DASH_ONE = "#257de0";

function dash_num($n): string
{
  return number_format((float)$n, fmod((float)$n, 1) ? 1 : 0);
}

/** สเกลแกน: ค่าสูงสุดที่ปัดขึ้นเป็นตัวเลขกลม ๆ และเส้นกริด 4 ช่วง */
function dash_scale(float $max): array
{
  if ($max <= 0) return [4, [0, 1, 2, 3, 4]];
  $raw = $max / 4;
  $mag = pow(10, floor(log10($raw)));
  foreach ([1, 2, 2.5, 5, 10] as $m) {
    if ($m * $mag >= $raw) { $step = $m * $mag; break; }
  }
  $step = max(1, $step);
  return [$step * 4, array_map(fn($i) => $i * $step, range(0, 4))];
}

function dash_table(array $head, array $rows): string
{
  $h = '<details class="dash-table mt-2"><summary>ดูเป็นตาราง</summary><table><thead><tr>';
  foreach ($head as $i => $c) $h .= '<th' . ($i ? ' class="num"' : '') . '>' . e($c) . '</th>';
  $h .= '</tr></thead><tbody>';
  foreach ($rows as $r) {
    $h .= '<tr>';
    foreach ($r as $i => $c) $h .= '<td' . ($i ? ' class="num"' : '') . '>' . e(is_numeric($c) ? dash_num($c) : (string)$c) . '</td>';
    $h .= '</tr>';
  }
  return $h . '</tbody></table></details>';
}

function dash_empty(string $msg = "ยังไม่มีข้อมูลในช่วงนี้"): string
{
  return '<div class="dash-empty">' . e($msg) . '</div>';
}

/** แท่งแนวนอน (ชุดเดียว) — ใช้กับหมวดหมู่ที่ชื่อยาว */
function dash_hbar(array $items, string $unit, ?callable $tip = null): string
{
  if (!$items || !array_sum(array_column($items, "value"))) return dash_empty();
  $max = max(array_column($items, "value"));
  $h = '<div class="dash-hbar">';
  foreach ($items as $it) {
    $w = $max ? max(0.5, $it["value"] / $max * 100) : 0;
    $t = $tip ? $tip($it) : $it["label"] . ": " . dash_num($it["value"]) . " $unit";
    $h .= '<div class="row" data-tip="' . e($t) . '"><div class="lbl" title="' . e($it["label"]) . '">' . e($it["label"]) . '</div>'
      . '<div class="track"><div class="bar" style="width:' . round($w, 2) . '%;background:' . DASH_ONE . '"></div></div>'
      . '<div class="val">' . dash_num($it["value"]) . '</div></div>';
  }
  return $h . '</div>';
}

/** แท่งแนวตั้ง — $series = [ชื่อ => สี] · $cols = [["label"=>, "by"=>[ชื่อ=>ค่า], "tip"=>หัวข้อ]] (ซ้อนกันเมื่อมีหลายชุด) */
function dash_columns(array $cols, array $series, string $unit): string
{
  $totals = array_map(fn($c) => array_sum($c["by"]), $cols);
  if (!array_sum($totals)) return dash_empty();
  [$top, $ticks] = dash_scale(max($totals));
  $h = '<div class="dash-col"><div class="plot">';
  foreach (array_reverse($ticks) as $t) {
    $h .= '<div class="grid" style="bottom:' . ($t / $top * 100) . '%"><span>' . dash_num($t) . '</span></div>';
  }
  $h .= '<div class="cols">';
  $last = count($cols) - 1;
  foreach ($cols as $i => $c) {
    $sum = array_sum($c["by"]);
    $lines = [($c["tip"] ?? $c["label"]) . " · รวม " . dash_num($sum) . " $unit"];
    if (count($series) > 1) foreach ($c["by"] as $k => $v) if ($v) $lines[] = "$k: " . dash_num($v);
    // ป้ายค่ารวมเฉพาะแท่งล่าสุด (ค่าอื่นดูได้จาก tooltip/ตาราง)
    $cap = ($i === $last && $sum) ? '<div class="cap" style="bottom:' . ($sum / $top * 100) . '%">' . dash_num($sum) . '</div>' : '';
    $h .= '<div class="col" data-tip="' . e(implode("\n", $lines)) . '">' . $cap . '<div class="stack" style="height:' . ($sum / $top * 100) . '%">';
    foreach (array_reverse(array_keys($series)) as $k) { // ชุดแรกอยู่ล่างสุด
      $v = $c["by"][$k] ?? 0;
      if ($v > 0) $h .= '<div class="seg" style="flex:' . $v . ' 0 0;background:' . $series[$k] . '"></div>';
    }
    $h .= '</div></div>';
  }
  $h .= '</div></div><div class="xlabels">';
  $every = count($cols) > 8 ? 2 : 1;
  foreach ($cols as $i => $c) {
    $h .= '<div>' . (($i % $every === ($last % $every)) ? e($c["label"]) : '') . '</div>';
  }
  $h .= '</div></div>';
  if (count($series) > 1) {
    $h .= '<div class="dash-legend">';
    foreach ($series as $k => $color) $h .= '<span><i style="background:' . $color . '"></i>' . e($k) . '</span>';
    $h .= '</div>';
  }
  return $h;
}

function dash_tile(string $icon, string $label, string $value, string $sub = "", string $href = ""): string
{
  $tag = $href ? 'a href="' . e($href) . '"' : 'div';
  return '<' . $tag . ' class="dash-tile' . ($href ? ' is-link' : '') . '"><div class="lbl"><i class="fa-solid ' . e($icon) . '"></i>' . e($label) . '</div>'
    . '<div class="num">' . $value . '</div>' . ($sub ? '<div class="sub">' . $sub . '</div>' : '') . '</' . ($href ? 'a' : 'div') . '>';
}

function dash_chart_card(string $icon, string $title, string $sub, string $body): string
{
  return '<section class="dash-card"><div class="dash-head"><i class="fa-solid ' . e($icon) . '"></i><span>' . e($title) . '</span>'
    . ($sub ? '<small>' . e($sub) . '</small>' : '') . '</div>' . $body . '</section>';
}

function dashboard_render(int $pending, ?string $why): void
{
  $d = new Dashboard();
  $sem = Edu::current();
  $edu = $_SESSION["sess_edu"] ?? "";
  $semText = Util::DateThai($sem[0]) . " – " . Util::DateThai($sem[1]);
  $t = $d->tiles($sem);
  $months = $d->leaveByMonth();
  $byType = $d->leaveByType($sem);
  $logins = $d->loginsByDay();
  $docs = $d->docsByItem();
  ?>
  <style>
    .dash { --ink: #1f2937; --ink-2: #6b7280; --line: #eef0f3; font-size: .75rem; color: var(--ink); }
    .dash-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: .75rem; }
    .dash-tile { display: block; border: 1px solid #e5e7eb; border-radius: .5rem; padding: .75rem .9rem; background: #fff; }
    .dash-tile.is-link:hover { border-color: #0e7490; }
    .dash-tile .lbl { color: var(--ink-2); display: flex; gap: .4rem; align-items: center; }
    .dash-tile .lbl i { color: #0e7490; }
    .dash-tile .num { font-size: 1.5rem; line-height: 1.2; font-weight: 600; margin-top: .25rem; font-variant-numeric: tabular-nums; }
    .dash-tile .num small { font-size: .75rem; font-weight: 400; color: var(--ink-2); margin-left: .25rem; }
    .dash-tile .sub { color: var(--ink-2); margin-top: .15rem; }
    .dash-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: .75rem; margin-top: .75rem; }
    .dash-card { border: 1px solid #e5e7eb; border-radius: .5rem; padding: .75rem .9rem; background: #fff; min-width: 0; }
    .dash-head { display: flex; align-items: baseline; gap: .4rem; flex-wrap: wrap; margin-bottom: .6rem; font-weight: 600; font-size: .8rem; }
    .dash-head i { color: #0e7490; }
    .dash-head small { font-weight: 400; color: var(--ink-2); }
    .dash-empty { color: var(--ink-2); text-align: center; padding: 2.5rem 0; }
    /* แท่งแนวนอน */
    .dash-hbar .row { display: grid; grid-template-columns: minmax(6rem, 38%) 1fr 2.5rem; align-items: center; gap: .5rem; padding: .2rem 0; border-radius: .25rem; }
    .dash-hbar .row:hover { background: #f8fafc; }
    .dash-hbar .lbl { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--ink); }
    .dash-hbar .track { height: .75rem; }
    .dash-hbar .bar { height: 100%; border-radius: 0 4px 4px 0; }
    .dash-hbar .val { text-align: right; font-variant-numeric: tabular-nums; color: var(--ink); }
    /* แท่งแนวตั้ง */
    .dash-col .plot { position: relative; height: 170px; margin-left: 2rem; border-bottom: 1px solid #d1d5db; }
    .dash-col .grid { position: absolute; left: 0; right: 0; border-top: 1px solid var(--line); }
    .dash-col .grid span { position: absolute; right: 100%; margin-right: .4rem; transform: translateY(-50%); color: var(--ink-2); font-size: .65rem; font-variant-numeric: tabular-nums; }
    .dash-col .cols { position: absolute; inset: 0; display: flex; align-items: flex-end; gap: 4px; padding: 0 2px; }
    .dash-col .col { position: relative; flex: 1; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; cursor: default; }
    .dash-col .col:hover { background: rgba(14, 116, 144, .06); }
    .dash-col .stack { width: 70%; max-width: 28px; display: flex; flex-direction: column; gap: 2px; }
    .dash-col .seg { min-height: 2px; }
    .dash-col .seg:first-child { border-radius: 4px 4px 0 0; }
    .dash-col .cap { position: absolute; left: 0; right: 0; text-align: center; margin-bottom: 3px; font-variant-numeric: tabular-nums; color: var(--ink); font-size: .65rem; line-height: 1; }
    .dash-col .xlabels { display: flex; gap: 4px; margin-left: 2rem; padding: .3rem 2px 0; color: var(--ink-2); font-size: .65rem; }
    .dash-col .xlabels div { flex: 1; text-align: center; white-space: nowrap; overflow: visible; }
    .dash-legend { display: flex; flex-wrap: wrap; gap: .4rem .9rem; margin-top: .5rem; color: var(--ink); }
    .dash-legend i { display: inline-block; width: .65rem; height: .65rem; border-radius: 2px; margin-right: .3rem; vertical-align: -1px; }
    .dash-table summary { cursor: pointer; color: #0e7490; width: fit-content; }
    .dash-table table { width: 100%; margin-top: .4rem; border-collapse: collapse; }
    .dash-table th, .dash-table td { border-bottom: 1px solid var(--line); padding: .2rem .4rem; text-align: left; }
    .dash-table .num { text-align: right; font-variant-numeric: tabular-nums; }
    #dashTip { position: fixed; z-index: 60; pointer-events: none; background: #111827; color: #fff; font-size: .72rem; line-height: 1.35;
      padding: .35rem .55rem; border-radius: .35rem; white-space: pre-line; box-shadow: 0 4px 12px rgba(0,0,0,.18); display: none; max-width: 260px; }
    .dash-status { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: .75rem; }
  </style>

  <div class="dash">
    <?php
    $acting = $t["acting_now"];
    $actingText = $acting ? e(trim(($acting[0]["people_name"] ?? "") . " " . ($acting[0]["people_surname"] ?? "")) ?: "ไม่พบชื่อ") . " ถึง " . e(Util::DateThai($acting[0]["enddate"])) . (count($acting) > 1 ? " และอีก " . (count($acting) - 1) . " คน" : "") : "ไม่มีผู้รักษาการวันนี้";
    echo '<div class="dash-tiles">'
      . dash_tile("fa-users", "บุคลากรปฏิบัติงาน", dash_num($t["people"]) . "<small>คน</small>", "", "?p=people_list")
      . dash_tile("fa-right-to-bracket", "เข้าใช้งาน 7 วันล่าสุด", dash_num($t["users7"]) . "<small>คน</small>", dash_num($t["logins7"]) . " ครั้ง", "?p=log")
      . dash_tile("fa-calendar-xmark", "ขาด ลา ไปราชการ ภาคเรียน " . $edu, dash_num($t["leave_n"]) . "<small>รายการ</small>", "รวม " . dash_num($t["leave_days"]) . " วัน")
      . dash_tile("fa-file-arrow-up", "ส่งเอกสาร ภาคเรียน " . $edu, dash_num($t["docs_n"]) . "<small>ไฟล์</small>", "จาก " . dash_num($t["docs_people"]) . " คน")
      . dash_tile("fa-user-tie", "รักษาการในตำแหน่ง", $acting ? dash_num(count($acting)) . "<small>คน</small>" : "–", $actingText)
      . '</div>';

    $leaveCols = array_map(fn($m) => ["label" => $m["label"], "tip" => $m["label"], "by" => $m["by"]], $months);
    $leaveRows = array_map(fn($m) => array_merge([$m["label"]], array_values($m["by"]), [array_sum($m["by"])]), $months);
    $loginCols = array_map(fn($x) => ["label" => $x["label"], "tip" => Util::DateThai($x["date"]), "by" => ["เข้าใช้งาน" => $x["value"]]], $logins);

    echo '<div class="dash-grid">';
    echo dash_chart_card("fa-chart-column", "การขาด ลา ไปราชการ รายเดือน", "12 เดือนล่าสุด · จำนวนรายการ",
      dash_columns($leaveCols, DASH_SERIES, "รายการ")
      . dash_table(array_merge(["เดือน"], array_keys(DASH_SERIES), ["รวม"]), $leaveRows));
    echo dash_chart_card("fa-chart-simple", "ผู้เข้าใช้งานรายวัน", "14 วันล่าสุด · จำนวนคน (ไม่นับซ้ำในวันเดียวกัน)",
      dash_columns($loginCols, ["เข้าใช้งาน" => DASH_ONE], "คน")
      . dash_table(["วันที่", "คน"], array_map(fn($x) => [Util::DateThai($x["date"]), $x["value"]], $logins)));
    echo dash_chart_card("fa-chart-bar", "การขาด ลา ไปราชการ ตามประเภท", "ภาคเรียน $edu ($semText) · จำนวนรายการ",
      dash_hbar($byType, "รายการ", fn($it) => $it["label"] . ": " . dash_num($it["value"]) . " รายการ · " . dash_num($it["days"]) . " วัน")
      . ($byType ? dash_table(["ประเภท", "รายการ", "วัน"], array_map(fn($x) => [$x["label"], $x["value"], $x["days"]], $byType)) : ""));
    echo dash_chart_card("fa-file-circle-check", "การส่งเอกสาร ตามรายการ", "ภาคเรียน $edu · จำนวนผู้ส่ง (สูงสุด 8 รายการ)",
      dash_hbar($docs, "คน")
      . ($docs ? dash_table(["รายการเอกสาร", "ผู้ส่ง (คน)"], array_map(fn($x) => [$x["label"], $x["value"]], $docs)) : ""));
    echo '</div>';
    ?>
  </div>
  <div id="dashTip" role="tooltip"></div>
  <script>
    (function () {
      const tip = document.getElementById('dashTip')
      document.querySelectorAll('.dash [data-tip]').forEach(function (el) {
        el.addEventListener('mousemove', function (e) {
          tip.textContent = el.getAttribute('data-tip')
          tip.style.display = 'block'
          const w = tip.offsetWidth, h = tip.offsetHeight
          let x = e.clientX + 12, y = e.clientY - h - 10
          if (x + w > innerWidth - 8) x = e.clientX - w - 12
          if (y < 8) y = e.clientY + 16
          tip.style.left = x + 'px'; tip.style.top = y + 'px'
        })
        el.addEventListener('mouseleave', function () { tip.style.display = 'none' })
      })
      document.addEventListener('scroll', function () { tip.style.display = 'none' }, true)
    })()
  </script>
  <?php
  card_close();

  // ---------------- สถานะระบบ
  card_open("fa-server", "สถานะระบบ");
  $cfg = Database::config() ?? [];
  $run = null;
  try { $run = RvcOne::configured() ? ((new RmsSync())->runs(1)[0] ?? null) : null; } catch (Throwable $e) {}
  $backup = $d->lastBackup();
  $rvcText = !RvcOne::configured() ? '<span class="text-amber-700">ยังไม่ได้เชื่อมต่อ</span>'
    : ($run ? (($run["status"] ?? "") === "ok" ? '<span class="text-emerald-700">ดึงข้อมูลล่าสุดสำเร็จ</span>' : '<span class="text-red-700">ดึงข้อมูลล่าสุดไม่สำเร็จ</span>')
      . '<div class="text-gray-500 mt-1">' . e(Util::DateThai($run["started_at"])) . ' ' . e(date("H:i", strtotime($run["started_at"]))) . ' น.</div>'
      : '<span class="text-gray-500">เชื่อมต่อแล้ว · ยังไม่เคยดึงข้อมูล</span>');
  ?>
  <div class="dash dash-status">
    <a href="?p=migrations" class="dash-tile is-link"><div class="lbl"><i class="fa-solid fa-database"></i>Migrations</div>
      <div class="mt-1 text-base <?= $pending ? "text-amber-700" : "text-emerald-700" ?>"><?= $pending ? "ค้าง $pending รายการ" : "เป็นปัจจุบัน" ?></div></a>
    <a href="?p=update" class="dash-tile is-link"><div class="lbl"><i class="fa-solid fa-cloud-arrow-down"></i>อัปเดตระบบ</div>
      <div class="mt-1 <?= $why ? "text-gray-500" : "text-emerald-700 text-base" ?>"><?= $why ? e($why) : "พร้อมใช้งาน" ?></div></a>
    <a href="?p=rvcone" class="dash-tile is-link"><div class="lbl"><i class="fa-solid fa-arrows-rotate"></i>RVC-ONE / RMS</div>
      <div class="mt-1"><?= $rvcText ?></div></a>
    <a href="?p=backup" class="dash-tile is-link"><div class="lbl"><i class="fa-solid fa-box-archive"></i>สำรองข้อมูลล่าสุด</div>
      <div class="mt-1"><?= $backup ? e(Util::DateThai($backup["created_at"])) . ' <span class="text-gray-500">' . e(date("H:i", strtotime($backup["created_at"]))) . ' น. · ' . e($backup["actor"]) . '</span>' : '<span class="text-amber-700">ยังไม่เคยสำรอง</span>' ?></div></a>
    <div class="dash-tile"><div class="lbl"><i class="fa-solid fa-server"></i>สภาพแวดล้อม</div>
      <div class="mt-1 text-gray-600">PHP <?= e(PHP_VERSION) ?></div>
      <div class="text-gray-600"><?= e(Database::connect()->server_info) ?></div>
      <div class="text-gray-600">ฐานข้อมูล: <?= e($cfg["db"]["name"] ?? "") ?></div></div>
  </div>
  <?php
}
