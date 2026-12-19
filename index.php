<?php
require_once("auto_load.php");
// require_once("./bootstrap.php");
if (!isset($_SESSION["sess_edu_id"])):
  require_once("./bootstrap.php");
endif;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/x-icon" href="images/t.png">
  <meta name="csrf-token" content="<?php echo htmlspecialchars(Security::csrfToken()) ?>">
  <title>teacher@RVC</title>
  <!-- <link rel="stylesheet" href="assets/css/output.css"> -->
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <link rel="stylesheet" href="assets/css/fontawesome.min.css">
  <link rel="stylesheet" href="assets/css/solid.min.css">
  <link rel="stylesheet" href="assets/css/jquery-confirm.css">
  <link rel="stylesheet" href="assets/css/datatables.min.css">
  <link rel="stylesheet" href="assets/css/jquery-ui.min.css">
  <link rel="stylesheet" href="assets/css/select2.min.css">
  <link rel="stylesheet" href="assets/css/sarabun.css">
  <style>
    table.sk-loading td.dt-empty, table.sk-loading td.dataTables_empty { display: none; }
    /* เมนูด้านข้าง: จอใหญ่ = แถบด้านซ้ายพับเก็บได้, จอเล็ก = ลิ้นชักเลื่อนทับเนื้อหา */
    #sidebarBackdrop { display: none; }
    body.sidebar-collapsed #sidebar { display: none; }
    @media (max-width: 767.98px) {
      #sidebar { position: fixed; left: 0; top: 58px; z-index: 40; transform: translateX(-100%); transition: transform .2s ease; }
      body.sidebar-open #sidebar { transform: none; box-shadow: 0 10px 25px rgba(0, 0, 0, .25); }
      body.sidebar-collapsed #sidebar { display: block; }
      body.sidebar-open #sidebarBackdrop { display: block; position: fixed; inset: 58px 0 0 0; z-index: 35; background: rgba(0, 0, 0, .35); }
    }
  </style>
</head>

<body class="bg-gray">

  <main class="text-sm">
    <header class="w-full sticky top-0 z-30 shadow">
      <nav class="flex text-white bg-gradient-to-r from-gray-700 to-cyan-700">
        <div class="flex items-center p-3">
          <button id="btnHamburger" type="button" aria-label="เปิด/ปิดเมนู" aria-controls="sidebar" aria-expanded="true"
            class="inline-flex items-center justify-center rounded-md text-base text-white h-9 w-9 hover:bg-white/15 active:bg-white/25 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70 transition-colors">
            <i class="fa-solid fa-bars"></i>
          </button>
        </div>
        <div class="text-base flex items-center">
          <span id="title" href="pages/home.php" class="link cursor-pointer"></span>
        </div>
        <div class="flex flex-1 items-center justify-end px-4">
          <?php if (isset($_SESSION["logged_in"])): ?>
            <?php if (Role::canSwitch()): $role = Role::current(); ?>
              <div class="flex items-center h-full ml-2 text-xs" title="สลับบทบาท">
                <div class="inline-flex rounded-full bg-white/20 p-0.5">
                  <button type="button" data-role="main" class="btnRole rounded-full px-3 py-1 <?php echo $role === Role::MAIN ? 'bg-white text-cyan-800 font-bold' : 'text-white hover:text-yellow-200' ?>">
                    <i class="fa-solid fa-chalkboard-user mr-1"></i><?php echo htmlspecialchars(Role::label(Role::MAIN)) ?></button>
                  <button type="button" data-role="helper" class="btnRole rounded-full px-3 py-1 <?php echo $role === Role::HELPER ? 'bg-white text-cyan-800 font-bold' : 'text-white hover:text-yellow-200' ?>">
                    <i class="fa-solid fa-user-gear mr-1"></i><?php echo htmlspecialchars(Role::label(Role::HELPER)) ?></button>
                </div>
              </div>
            <?php endif ?>
            <div class="flex items-center h-full ml-4 text-xs">
              <i class="fas fa-user mr-2"></i>
              <?php echo htmlspecialchars($_SESSION["sess_name"] ?? ""); ?>
              <a href="logout.php" class="ml-4 hover:text-bold hover:text-yellow-200">
                <i class="fa-solid fa-2x fa-right-from-bracket"></i>
              </a>
            </div>
          <?php else: ?>
            <div class="flex items-center h-full ml-2 hover:text-yellow-200"><a href="pages/login.php"
                class="link bg-emerald-600 hover:bg-emerald-700 text-white py-2 px-4 rounded">สำหรับบุคลากร</a></div>
            <div class="flex items-center h-full ml-4 hover:text-yellow-200"><a href="pages/login_assessor.php"
                class="link bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded">สำหรับผู้ประเมิน</a></div>
          <?php endif ?>
        </div>
      </nav>
      <?php if (Impersonate::active()): $imp = Impersonate::info(); ?>
        <div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 bg-amber-100 text-amber-900 border-b border-amber-300 px-4 py-1.5 text-xs">
          <span><i class="fa-solid fa-user-secret mr-1"></i>กำลังใช้งานในฐานะ <b><?php echo htmlspecialchars($_SESSION["sess_name"] ?? "") ?></b>
            (สวมสิทธิ์โดย <?php echo htmlspecialchars($imp["actor_name"]) ?>)</span>
          <form method="post" action="system/?p=impersonate_stop" class="inline">
            <?php echo Security::csrfField() ?>
            <button class="rounded bg-amber-600 hover:bg-amber-700 text-white px-3 py-0.5"><i class="fa-solid fa-user-shield mr-1"></i>กลับเป็นผู้ดูแลระบบ</button>
          </form>
        </div>
      <?php endif ?>
    </header>

    <!-- <div class="flex h-[calc(100vh-58px)]"> -->
    <div class="flex top-64">
      <aside id="sidebar"
        class="min-h-full w-72 shrink-0 h-[calc(100vh-58px)] overflow-y-auto sticky top-[58px] bg-gray-200 px-1 py-3 border-r border-gray-300 text-xs">
        <div class="mb-2 text-center text-gray-800 border-gray-900">
          <p><i class="fa-solid fa-calendar-days mr-2 text-red-900"></i>ภาคเรียน <?php echo $_SESSION['sess_edu'] ?></p>
          <p><i class="fa-solid fa-coins mr-2 text-red-900"></i>งปม. <?php echo $_SESSION['sess_budget'] ?></p>
          <!-- <p class="my-2"><a class="link ml-4 hover:text-red-900 cursor-pointer" href="pages/session.php"><i class="fa-solid fa-bug fa-fw mr-1 text-slate-500"></i> SESSION</a></p> -->
        </div>

        <?php if (!isset($_SESSION["logged_in"])): ?>
          <hr class="my-3 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
          <div class="mt-1 text-gray-600">
            <p class="my-2"><a class="link ml-4 hover:text-red-900 cursor-pointer" href="pages/manual.php"><i class="fa-solid fa-book fa-fw mr-1 text-slate-500"></i> คู่มือใช้งานสำหรับครู</a></p>
          </div>
        <?php endif ?>

        <?php if (isset($_SESSION["logged_in"]) && isset($_SESSION["sess_boss"])): ?>
          <?php require_once("pages/menu_boss.php") ?>
        <?php endif ?>

        <?php if (isset($_SESSION["logged_in"]) && isset($_SESSION["sess_admin"])): ?>
          <?php require_once("pages/menu_admin.php") ?>
        <?php endif ?>

        <?php if (isset($_SESSION["logged_in"]) && isset($_SESSION["sess_teacher"])): ?>
          <?php require_once("pages/menu_teacher.php") ?>
        <?php endif ?>

        <?php if (isset($_SESSION["logged_in"]) && isset($_SESSION["sess_employee"])): ?>
          <?php require_once("pages/menu_employee.php") ?>
        <?php endif ?>

        <?php if (isset($_SESSION["logged_in"]) && isset($_SESSION["sess_assessor_type"])): ?>
          <?php require_once("pages/menu_assessor.php") ?>
        <?php endif ?>

        <?php if (Security::isAppAdmin()): ?>
          <?php require_once("pages/menu_system.php") ?>
        <?php endif ?>

        <?php if (!isset($_SESSION["logged_in"])): ?>
          <div class="mt-6 text-center">
            <a href="system/?p=login" class="text-gray-400 hover:text-red-900"><i class="fa-solid fa-gear mr-1"></i>ผู้ดูแลระบบ</a>
          </div>
        <?php endif ?>

      </aside>

      <div id="sidebarBackdrop"></div>
      <div id="content" class="w-full h-[calc(100vh-58px)] flex flex-col bg-gray-100 overflow-auto top-64">
        <div id="main" class="flex flex-col m-5"></div>
      </div>
    </div>
  </main>

  <!-- Sizer -->
  <div id="sizer">
    <div class="block sm:hidden md:hidden lg:hidden xl:hidden" data-size="none"></div>
    <div class="hidden sm:block  md:hidden lg:hidden xl:hidden" data-size="sm"></div>
    <div class="hidden sm:hidden md:block  lg:hidden xl:hidden" data-size="md"></div>
    <div class="hidden sm:hidden md:hidden lg:block  xl:hidden" data-size="lg"></div>
    <div class="hidden sm:hidden md:hidden lg:hidden xl:block" data-size="xl"></div>
    <div class="hidden sm:hidden md:hidden lg:hidden xl:hidden 2xl:block" data-size="2xl"></div>
  </div>

  <script src="assets/js/jquery-3.7.1.js"></script>
  <script src="assets/js/jquery-confirm.js"></script>
  <script src="assets/js/jquery-ui.min.js"></script>
  <script src="assets/js/dataTables.js"></script>
  <script src="assets/js/moment.min.js"></script>
  <script src="assets/js/dataTables.dateTime.min.js"></script>
  <script src="assets/js/select2.min.js"></script>
  <script src="assets/js/script.js?v=<?php echo filemtime(__DIR__ . "/assets/js/script.js") ?>"></script>
</body>

</html>

<script>
  function viewSize() {
    return $('#sizer').find('div:visible').data('size')
  }

  // เมนูด้านข้าง
  const mqMobile = window.matchMedia('(max-width: 767.98px)')
  function isMobile() { return mqMobile.matches }
  function sidebarShown() {
    return isMobile() ? document.body.classList.contains('sidebar-open') : !document.body.classList.contains('sidebar-collapsed')
  }
  function syncHamburger() {
    const b = document.getElementById('btnHamburger')
    if (b) b.setAttribute('aria-expanded', sidebarShown() ? 'true' : 'false')
  }
  function setSidebar(show) {
    if (isMobile()) {
      document.body.classList.toggle('sidebar-open', show)
    } else {
      document.body.classList.toggle('sidebar-collapsed', !show)
      try { localStorage.setItem('sidebarCollapsed', show ? '0' : '1') } catch (e) {}
    }
    syncHamburger()
    if (show) setTimeout(initMenuGroups, 0)
  }
  try { if (localStorage.getItem('sidebarCollapsed') === '1') document.body.classList.add('sidebar-collapsed') } catch (e) {}
  mqMobile.addEventListener('change', function() { document.body.classList.remove('sidebar-open'); syncHamburger() })
  document.addEventListener('keydown', function(e) { if (e.key === 'Escape' && isMobile() && sidebarShown()) setSidebar(false) })


  // กลุ่มเมนูด้านข้าง: คลิกหัวข้อเพื่อยุบ/กาง — ถ้าเมนูยาวเกินหน้าจอจะยุบไว้ตั้งแต่แรก
  let menuGroupsReady = false
  function initMenuGroups() {
    const sidebar = document.getElementById('sidebar')
    if (menuGroupsReady || !sidebar || getComputedStyle(sidebar).display === 'none') return
    menuGroupsReady = true
    const groups = []
    sidebar.querySelectorAll('.text-red-900.mt-5').forEach(function(head) {
      const body = head.nextElementSibling
      if (!body || !body.classList.contains('bg-gray-100')) return
      // หัวข้อว่าง (ระบบที่ไม่มีชื่อ) ให้รวมเข้ากับกลุ่มก่อนหน้า
      if (head.textContent.trim() === '' && groups.length) {
        head.style.display = 'none'
        body.classList.add('mt-3')
        groups[groups.length - 1].body.push(body)
        return
      }
      head.classList.add('menu-group-head', 'cursor-pointer', 'select-none', 'flex', 'items-center', 'justify-between', 'pr-2')
      head.setAttribute('role', 'button')
      head.setAttribute('tabindex', '0')
      const label = document.createElement('span')
      while (head.firstChild) label.appendChild(head.firstChild)
      head.appendChild(label)
      head.insertAdjacentHTML('beforeend', '<i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform"></i>')
      groups.push({ head: head, body: [body] })
    })
    if (!groups.length) return

    function setOpen(g, open, animate) {
      g.head.setAttribute('aria-expanded', open ? 'true' : 'false')
      g.head.querySelector('.fa-chevron-down').style.transform = open ? '' : 'rotate(-90deg)'
      if (animate) $(g.body).stop(true, true)[open ? 'slideDown' : 'slideUp'](150)
      else $(g.body).toggle(open)
    }
    groups.forEach(function(g) {
      setOpen(g, true, false)
      const toggle = function() { setOpen(g, g.head.getAttribute('aria-expanded') !== 'true', true) }
      g.head.addEventListener('click', toggle)
      g.head.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle() }
      })
    })

    // ความสูงของเมนูทั้งหมดเทียบกับพื้นที่ที่มองเห็นได้
    const top = sidebar.getBoundingClientRect().top + window.scrollY
    const last = Math.max.apply(null, Array.from(sidebar.children).map(function(c) { return c.getBoundingClientRect().bottom })) + window.scrollY
    const available = window.innerHeight - Math.max(top - window.scrollY, 0)
    if (last - top + 16 > available) groups.forEach(function(g) { setOpen(g, false, false) })
  }

  $().ready(function() {
    <?php if (isset($_SESSION["logged_in"]) && !empty($_SESSION["sess_assessor_type"])): ?>
      getPage("pages/assessor/home.php")
    <?php else: ?>
      getPage("pages/home.php")
    <?php endif; ?>

    $(".link").click(function(e) {
      e.preventDefault();
      let url = $(this).attr("href")
      if (isMobile()) setSidebar(false)
      getPage(url)
    })

    initMenuGroups()

    let title = "Teacher@RVC"
    $("#title").text(title)

    $('.btnRole').on('click', function() {
      let role = $(this).data('role')
      if ($(this).hasClass('bg-white')) return
      $.post('controllers/people_system_controller.php?flag=switch_role', { role: role }, function(res) {
        if (res.success) window.location.reload()
      }, 'json')
    })

    $('#btnHamburger').on('click', function() { setSidebar(!sidebarShown()) })
    $('#sidebarBackdrop').on('click', function() { setSidebar(false) })
    syncHamburger()
  })
</script>
