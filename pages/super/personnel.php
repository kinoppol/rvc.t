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
          <?php if (RvcOne::configured()):
            // ข้อมูลบุคลากรดึงจาก RMS ผ่าน RVC-ONE (หน้า ผู้ดูแลระบบ › RVC-ONE / RMS › ข้อมูลจาก RMS)
            $rmsLast = (new RmsSync())->runs(1)[0] ?? null;
            $rmsOk = $rmsLast && $rmsLast["status"] === "ok";
          ?>
            <div class="border w-full p-3 mb-3 rounded-md shadow-md text-xs text-slate-600">
              <i class="fa-solid fa-database fa-2x text-blue-800"></i>
              <p class="mt-2 font-semibold">ข้อมูลจาก RMS ผ่าน RVC-ONE</p>
              <?php if ($rmsLast): ?>
                <p class="mt-1 <?php echo $rmsOk ? "text-emerald-700" : "text-red-700" ?>">
                  <i class="fa-solid <?php echo $rmsOk ? "fa-circle-check" : "fa-circle-xmark" ?> mr-1"></i>ดึงล่าสุด <?php $rmsAt = $rmsLast["finished_at"] ?? $rmsLast["started_at"]; echo htmlspecialchars(Util::DateThai($rmsAt) . " " . date("H:i", strtotime($rmsAt)) . " น.") ?>
                  <?php echo $rmsOk ? "" : "(ไม่สำเร็จ)" ?></p>
              <?php else: ?>
                <p class="mt-1 text-amber-700">ยังไม่เคยดึงข้อมูล</p>
              <?php endif ?>
              <p class="mt-1 text-gray-400">ดึงอัตโนมัติทุก 30 นาที</p>
              <a data-app-href="system/?p=rvcone_rms" class="inline-block mt-2 text-blue-600 hover:text-red-800 cursor-pointer"><i class="fa-solid fa-rotate mr-1"></i>ดึงข้อมูล / ดูสถานะ</a>
            </div>
          <?php elseif (Util::isRMSAvailible()): ?>
            <button id="btnPersonnelImport" class="border w-3/4 p-4 mb-3 rounded-md shadow-md">
              <i class="fa-solid fa-person fa-2x text-blue-800"></i>
              <p class="text-xs text-slate-500 hover:text-red-900">นำเข้าบุคลากร RMS</p>
            </button>
            <button id="btnPersonnelProImport" class="border w-3/4 p-4 mb-3 rounded-md shadow-md">
              <i class="fa-solid fa-person fa-2x text-blue-800"></i>
              <p class="text-xs text-slate-500 hover:text-red-900">นำเข้าตำแหน่ง RMS</p>
            </button>
          <?php else: ?>
            <div class="border w-full p-3 mb-3 rounded-md shadow-md text-xs text-slate-600">
              <i class="fa-solid fa-database fa-2x text-slate-400"></i>
              <p class="mt-2 font-semibold">ข้อมูลจาก RMS</p>
              <p class="mt-1 text-amber-700">ยังไม่ได้เชื่อมต่อ RVC-ONE</p>
              <a data-app-href="system/?p=rvcone_settings" class="inline-block mt-2 text-blue-600 hover:text-red-800 cursor-pointer"><i class="fa-solid fa-gear mr-1"></i>ตั้งค่าการเชื่อมต่อ</a>
            </div>
          <?php endif ?>
          <ul class="text-left text-xs my-3">
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="1" data-group_col="2">ฝ่ายบริหาร</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="2" data-group_col="2">หัวหน้างาน/แผนก</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="3" data-group_col="3">ครูประจำ</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="4" data-group_col="2">พนักงานราชการ/ลูกจ้างประจำ</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="5" data-group_col="3">ครูอัตราจ้าง</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="6" data-group_col="3">ลูกจ้างอัตราจ้าง</span></li>
          </ul>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
  $().ready(async () => {
    $.ajaxSetup({
      cache: false
    })

    let datas = null // data from DB
    let groupColumn = 2
    let people_stagov_id = null
    let people_dep_name = null
    let i = 0
    let type = 1

    let cols = [{
        title: '#',
        width: '5%',
        render: function(data, type, row, meta) {
          if (groupColumn == 2) {
            if (row.people_stagov_id === people_stagov_id) {
              i++
            } else {
              people_stagov_id = row.people_stagov_id
              i = 1
            }
          } else {
            if (row.people_dep_name === people_dep_name) {
              i++
            } else {
              people_dep_name = row.people_dep_name
              i = 1
            }
          }
          return `${i}`
        }
      },
      {
        title: 'ชื่อ-สกุล',
        width: '25%',
        render: function(data, type, row, meta) {
          return `${row.people_name} ${row.people_surname}`
        }
      },
      {
        data: 'people_stagov_name',
        title: 'ตำแหน่ง',
        width: '30%'
      },
      {
        data: 'people_dep_name',
        title: 'ฝ่าย/งาน/แผนก',
        width: '40%'
      }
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
      columnDefs: [{
        visible: true,
        targets: groupColumn
      }],
      order: [
        [groupColumn, 'asc']
      ],
      drawCallback: function(settings) {
        var api = this.api();
        var rows = api.rows({
          page: 'current'
        }).nodes();
        var last = null;
        api.column(groupColumn, {
            page: 'current'
          })
          .data()
          .each(function(group, i) {
            if (last !== group) {
              $(rows)
                .eq(i)
                .before(
                  `<tr class="text-blue-600"><td colspan="4">${group}</td></tr>`
                );
              last = group;
            }
          });
      },
    }) //$("#iTable")

    $.getJSON(`controllers/people_controller.php?flag=get_prople_pro&type=${type}`, await
      function(res) {
        if (res.success) {
          datas = res["data"]
          people_stagov_id = datas[0].people_stagov_id
          tbl.rows().remove().draw()
          tbl.rows.add(datas).draw();
        }
      })

    $('.typelink').click(async function() {
      type = $(this).data("id")
      groupColumn = $(this).data("group_col")
      $.getJSON(`controllers/people_controller.php?flag=get_prople_pro&type=${type}`,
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

    // ลิงก์ไปหน้าผู้ดูแลระบบ ใช้ได้ทั้งในหน้าหลักและในแท็บของหน้าผู้ดูแล
    $("[data-app-href]").each(function() { $(this).attr("href", (window.APP_BASE || "") + $(this).data("app-href")) })

    $("#btnPersonnelImport").click(async function() {
      $.ajax({
        cache: false,
        method: "get",
        dataType: "json",
        url: `controllers/rms_controller.php?flag=importPeople`,
        beforeSend: function() {
          $("#nodata").removeClass("hidden")
          $("#nodata").prepend('<img id="theImg" src="' + (window.APP_BASE || '') + 'images/loading.gif" style="width: 64px; margin: auto" />')
        }
      }).done(function(res) {
        if (res.success) {
          $("#main").load("pages/super/personnel.php")
        } else {
          $("#nodata").removeClass("hidden")
          $("#nodata").text("Error")
        }
      })

    }) //#btnPersonnelImport

    $("#btnPersonnelProImport").click(async function() {
      $.ajax({
        cache: false,
        method: "get",
        dataType: "json",
        url: `controllers/rms_controller.php?flag=importPeoplePro`,
        beforeSend: function() {
          $("#nodata").removeClass("hidden")
          $("#nodata").prepend('<img id="theImg" src="' + (window.APP_BASE || '') + 'images/loading.gif" style="width: 64px; margin: auto" />')
        }
      }).done(async function(res) {
        if (res.success) {
          $("#main").load("pages/super/personnel.php")
        } else {
          $("#nodata").removeClass("hidden")
          $("#nodata").text("Error")
        }
      })

    }) //#btnPersonnelProImport

  }) // ready()
</script>