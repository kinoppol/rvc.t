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
  </style>
</head>

<body class="bg-gray">

  <main class="text-sm">
    <header class="w-full">
      <nav class="flex text-white bg-gradient-to-r from-gray-700 to-cyan-700">
        <div class="flex items-center p-3">
          <button id="btnHamburger" class="inline-block rounded bg-primary text-sm text-white h-8 w-8">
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
    </header>

    <!-- <div class="flex h-[calc(100vh-58px)]"> -->
    <div class="flex top-64">
      <aside id="sidebar"
        class="min-h-full w-72 bg-gray-200 px-1 py-3 border-r border-gray-300 text-xs">
        <div class="mb-2 text-center text-gray-800 border-gray-900">
          <p><i class="fa-solid fa-calendar-days mr-2 text-red-900"></i>ภาคเรียน <?php echo $_SESSION['sess_edu'] ?></p>
          <p><i class="fa-solid fa-coins mr-2 text-red-900"></i>งปม. <?php echo $_SESSION['sess_budget'] ?></p>
          <!-- <p class="my-2"><a class="link ml-4 hover:text-red-900 cursor-pointer" href="pages/session.php"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> SESSION</a></p> -->
        </div>

        <?php if (!isset($_SESSION["logged_in"])): ?>
          <hr class="my-3 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
          <div class="mt-1 text-gray-600">
            <p class="my-2"><a class="link ml-4 hover:text-red-900 cursor-pointer" href="pages/manual.php"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> คู่มือใช้งานสำหรับครู</a></p>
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

  let stateToggle = undefined
  let vs = viewSize()
  let sm_device = (vs === "none" || vs === "sm") ? true : false
  // console.log(vs + ", " + sm_device)

  if (sm_device) {
    $('#sidebar').addClass('hidden')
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
      if (sm_device) {
        $('#sidebar').addClass('hidden')
      }
      getPage(url)
    })

    let title = "Teacher@RVC"
    $("#title").text(title)

    $('.btnRole').on('click', function() {
      let role = $(this).data('role')
      if ($(this).hasClass('bg-white')) return
      $.post('controllers/people_system_controller.php?flag=switch_role', { role: role }, function(res) {
        if (res.success) window.location.reload()
      }, 'json')
    })

    $('#btnHamburger').on('click', function() {
      stateToggle = $('#sidebar').hasClass('hidden')
      if (sm_device) {
        $('#sidebar').removeClass('hidden')
      } else {
        if (stateToggle)
          $('#sidebar').removeClass('hidden')
        else
          $('#sidebar').addClass('hidden')
      }
    })
  })
</script>
