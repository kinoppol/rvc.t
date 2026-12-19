<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-500">บุคลากร</h2>

      <div id="nodata" class="text-center text-slate-500 hidden mb-3">--- หมดข้อมูล ---</div>

      <div class="flex flex-row my-4">
        <div class="basis-4/5">
          <table id="iTable" class="stripe row-border mx-auto w-full text-slate-500 mb-3 text-xs"></table>
        </div>
        <div class="basis-1/5 px-4 my-3 text-center">
          <?php if (Util::isRMSAvailible()): ?>
              <button id="btnImportStudentGroup" class="border w-3/4 p-4 rounded-md shadow-md">
                <i class="fa-solid fa-person fa-2x text-blue-800"></i> <p class="text-xs text-slate-500 hover:text-red-900">นำเข้ากลุ่มนักเรียน RMS</p>
              </button>
              <button id="btnImportStudent" class="border w-3/4 p-4 rounded-md shadow-md">
                <i class="fa-solid fa-person fa-2x text-blue-800"></i> <p class="text-xs text-slate-500 hover:text-red-900">นำเข้านักเรียน RMS</p>
              </button>
          <?php else: ?>
              <button class="border w-3/4 p-4 rounded-md shadow-md opacity-50 cursor-not-allowed">
                <i class="fa-solid fa-person fa-2x text-blue-800"></i> <p class="text-xs text-slate-500">ติดต่อระบบ RMS ไม่ได้</p>
              </button>
          <?php endif ?>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
$().ready(async () => {
  $.ajaxSetup({ cache: false })

  let datas = null // data from DB
  
  let cols = [
    {
      title: '#รหัสกลุ่ม',
      width: '10%',
      data: 'student_group_id'
    },
    {
      title: 'ระดับ',
      width: '10%',
      data: 'grade_name'
    },
    {
      title: 'ชื่อกลุ่ม',
      width: '10%',
      data: 'student_group_short_name'
    },
    {
      title: 'สาขา',
      width: '20%',
      data: 'major_name'
    },
  ]

  let tbl = $("#iTable").DataTable({
    autoWidth: false,
    data: datas,
    columns: cols,
    pageLength: 50,
    paging: true,
    info: true,
    filter: true,
    sort: true,
    language: {
      search: "ค้นข้อมูล",
      lengthMenu: "แสดง _MENU_ รายการ",
      info: "ทั้งหมด _TOTAL_ รายการ",
      infoFiltered: " (กรองจาก _MAX_ รายการ)",
      infoEmpty: "",
      emptyTable: "## หมดรายการข้อมูล ##"
    },
  }) //$("#iTable")
  
  $.getJSON(`controllers/student_group_controller.php?flag=get`, await function(res) {
    if (res.success) {
      datas = res["data"]
      tbl.rows().remove().draw()
      tbl.rows.add(datas).draw();
    }
  })

  $('.typelink').click(async function () {
    type = $(this).data("id")
    groupColumn = $(this).data("group_col")
    $.getJSON(`controllers/personnel_controller.php?flag=get_prople_pro&type=${type}`, 
    function(res) {
      if (res.success) {
        i = 0
        if (groupColumn == 2)
          people_stagov_id = datas[0].people_stagov_id
        else
          people_dep = datas[0].people_dep_name

        datas = res["data"]
        tbl.rows().remove().draw()
        tbl.rows.add(datas).draw();
      }
    })
  })

  $("#btnPersonnelImport").click(async function() {
    $.ajax({
      cache: false,
      method: "get",
      dataType: "json",
      url: `controllers/rms_controller.php?flag=importPersonnel`,
      beforeSend: function() {
        $("#nodata").removeClass("hidden")
        $("#nodata").prepend('<img id="theImg" src="images/loading.gif" style="width: 64px; margin: auto" />')
      }
    }).done(function(res)  {
      if (res.success) {
        $("#main").load("pages/super/personnel.php")
      } else {
        $("#nodata").removeClass("hidden")
        $("#nodata").text("Error")
      }
    })

  }) //#btnPersonnelImport

  $("#btnImportStudentGroup").click(async function() {
    $.ajax({
      cache: false,
      method: "get",
      dataType: "json",
      url: `controllers/rms_controller.php?flag=importStudentGroup`,
      beforeSend: function() {
        $("#nodata").removeClass("hidden")
        $("#nodata").prepend('<img id="theImg" src="images/loading.gif" style="width: 64px; margin: auto" />')
      }
    }).done(async function(res) {
      console.log(res)
      // if (res.success) {
      //   $("#main").load("pages/super/student.php")
      // } else {
      //   $("#nodata").removeClass("hidden")
      //   $("#nodata").text("Error")
      // }
    })

  }) //#btnPersonnelProImport

}) // ready()
</script>