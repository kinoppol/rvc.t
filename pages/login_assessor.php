<?php require_once('../auto_load.php'); ?>

<div class="bg-white shadow-md rounded px-8 pt-8 pb-8 my-4 flex flex-col w-full md:w-1/2 mx-auto">
  <div class="mt-3 text-center">
    <h3>สำหรับผู้ประเมิน</h3>
    <form id="assessorLogin" class="mx-auto w-full md:w-1/2">
      <div class="mb-2 text-center">
        <label class="block text-grey-darker text-sm font-bold mb-2" for="pwd2">
          Password
        </label>
        <input class="shadow appearance-none border border-red rounded w-full py-2 px-3 text-grey-darker mb-3 text-center"
          id="pwd2" type="text" maxlength="6" placeholder="######" autofocus>
      </div>
      <div class="flex flex-col items-center mx-auto">
        <div id="message2" class="text-red-900 text-center my-3 invisible"></div>
        <button type="submit" class="bg-blue-400 hover:bg-blue-500 text-white hover:text-yellow-400 py-2 px-4 rounded">เข้าใช้งานระบบ</button>
      </div>
    </form>
  </div>
</div>

<script>
  $().ready(function() {
    $("#assessorLogin").on("submit", async function(e) {
      e.preventDefault()
      let pwd2 = $("#pwd2").val()
      if (!pwd2) {
        $("#message2").removeClass("invisible")
        $("#message2").text("กรุณาป้อนข้อมูลให้ครบถ้วน").fadeIn(2000).fadeOut(2000)
      } else {
        let formData = {
          pwd2: pwd2
        }
        await $.post("./controllers/assessor_controller.php?flag=login", formData, async function(res) {
          if (res.success) {
            window.location = "."
          } else {
            $("#message2").removeClass("invisible")
            $("#message2").text("โปรดตรวจสอบการเข้าใช้งาน !!!").fadeIn(4000).fadeOut(2000)
          }
        }, "json")
      }
    })
  })
</script>