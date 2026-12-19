<?php require_once('../auto_load.php'); ?>

<?php
//$rmsOnline = Util::isRMSAvailible();
$passwordLogin = RvcOne::passwordLoginAllowed();
$rmsOnline = $passwordLogin ? Util::isRMSAvailible() : false;
$rmsOnlineText = $rmsOnline ? "[ <span class='text-green-500'>RMS Online</span> ]" : "[ <span class='text-red-600'>RMS Offline</span> ]";
?>

<div class="bg-white shadow-md rounded px-8 pt-8 pb-8 my-4 flex flex-col w-full md:w-1/2 mx-auto">
  <?php if (!$passwordLogin): ?>
    <div class="mx-auto w-full max-w-xs text-center">
      <i class="fa-solid fa-circle-user fa-3x text-cyan-800"></i>
      <p class="mt-3 mb-5 text-sm text-gray-600">ลงชื่อเข้าใช้ด้วยบัญชี RVC-ONE ของวิทยาลัย</p>
      <a href="auth/login.php" class="flex items-center justify-center gap-2 w-full whitespace-nowrap bg-cyan-700 hover:bg-cyan-800 text-white rounded py-2 px-3">
        <i class="fa-solid fa-right-to-bracket"></i> ลงชื่อเข้าใช้ผ่านระบบ RVC-ONE
      </a>
      <a href="system/?p=login" class="inline-block mt-6 text-xs text-gray-500 hover:text-cyan-800 hover:underline">
        <i class="fa-solid fa-user-shield mr-1"></i>ผู้ดูแลระบบ: ลงชื่อเข้าใช้ด้วยชื่อผู้ใช้และรหัสผ่าน
      </a>
    </div>
  </div>
  <?php return; endif ?>
  <form id="fLogin" class="mx-auto w-full md:w-1/2">
    <div class="mb-4 text-center">
      <label class="block text-grey-darker text-sm font-bold mb-2" for="username">
        Username
      </label>
      <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker text-center" id="username" type="text" placeholder="Username" autofocus>
    </div>
    <div class="mb-1 text-center">
      <label class="block text-grey-darker text-sm font-bold mb-2" for="password">
        Password <span id="eye" class="ml-3"><i class="fa-solid fa-eye-slash text-red-900 cursor-pointer"></i></span>
      </label>
      <input class="shadow appearance-none border border-red rounded w-full py-2 px-3 text-grey-darker mb-3 text-center"
        id="password" type="password" placeholder="*****">
    </div>
    <div class="flex flex-col items-center mx-auto">
      <div id="message" class="text-red-900 text-center my-3 invisible"></div>
      <button type="submit" class="bg-blue-400 hover:bg-blue-500 text-white hover:text-yellow-400 py-2 px-4 rounded">เข้าใช้งานระบบ</button>

      <div class="text-xs my-3 gap-3">
        <span class="my-2 align-middle"><input id="isAdmin" type="checkbox" class="w-4 h-4"></span>
        <span class="align-middle ml-2">ผู้ช่วยงาน</span>
      </div>
    </div>
  </form>
  <?php if (RvcOne::ssoAvailable()): ?>
    <div class="mx-auto w-full max-w-xs mt-4">
      <div class="flex items-center gap-3 text-xs text-gray-400 mb-3"><span class="flex-1 border-t"></span>หรือ<span class="flex-1 border-t"></span></div>
      <a href="auth/login.php" class="flex items-center justify-center gap-2 w-full whitespace-nowrap border border-cyan-700 text-cyan-800 hover:bg-cyan-50 rounded py-2 px-3">
        <i class="fa-solid fa-right-to-bracket"></i> ลงชื่อเข้าใช้ผ่านระบบ RVC-ONE
      </a>
    </div>
  <?php endif ?>
  <div class="mt-3 text-center">
    Username (เลขประชาชน) และ Password (เหมือนเข้าระบบ RMS)
  </div>
</div>

<script>
  $().ready(function() {
    let rmsOnline = <?php echo $rmsOnline ? 1 : 0; ?>;
    $("#eye").hover(function() {
      if ($("#password").attr("type") == "password")
        $("#password").attr("type", "text")
      else
        $("#password").attr("type", "password")
    })
    $("#fLogin").on("submit", async function(e) {
      e.preventDefault()
      let url = ''
      let isAdmin = $("#isAdmin").is(":checked")
      let username = $("#username").val()
      let password = $("#password").val()
      if (!username || !password) {
        $("#message").removeClass("invisible")
        $("#message").text("กรุณาป้อนข้อมูลให้ครบถ้วน").fadeIn(2000).fadeOut(2000)
      } else {
        let formData = {
          user: username,
          pass: password,
          isAdmin: isAdmin
        }
        if (rmsOnline) {
          url = "controllers/rms_controller.php?flag=login"
        } else {
          url = "controllers/people_controller.php?flag=login"
        }
        await $.post(url, formData, async function(res) {
          if (res.success) {
            if (isAdmin) {
              await $.post("./controllers/people_system_controller.php?flag=get_people_system_admin", formData, function(res2) {
                if (res2.success) {
                  window.location = "."
                } else {
                  $("#message").removeClass("invisible")
                  $("#message").text("โปรดตรวจสอบการเข้าใช้งาน !!!").fadeIn(4000).fadeOut(2000)
                }
              }, "json")
            } else {
              window.location = "."
            }
          } else {
            $("#message").removeClass("invisible")
            $("#message").text("โปรดตรวจสอบการเข้าใช้งาน !!!").fadeIn(4000).fadeOut(2000)
          }
        }, "json")
      }
    })
  })
</script>
