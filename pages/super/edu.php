<?php 
  require_once("./auth.php");
?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-500">ภาคปีการศึกษา</h2>
      <hr
        class="my-6 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
      <div class="text-right mr-10">
        <button id="btnAdd">
          <i class="fa-solid fa-circle-plus fa-2x text-blue-800"></i>
        </button>
      </div>
      <div id="nodata" class="text-center text-slate-500 hidden mb-3">--- หมดข้อมูล ---</div>
      <div id="formArea" class="w-full md:w-1/2 mx-auto hidden">
        <form id="addForm">
          <div class="bg-white">
            <div class="mb-4">
              <h1 class="font-semibold text-gray-800">จัดการข้อมูลภาคปีการศึกษา</h1>
            </div>

            <div>
              <input type="hidden" id="id" />
            </div>
            <div>
              <input
                class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 mb-4 text-sm placeholder-gray-600 invalid:border-red-500"
                placeholder="ภาคปีการศึกษา เช่น 1/2566" type="text" id="edu" />
            </div>
            <div class="grid grid-cols-2 gap-3 mb-1 text-sm">
              <label class="block">วันเปิดภาคเรียน
                <input type="date" id="startdate" data-no-default class="w-full mt-1 rounded-md border border-gray-300 px-3 py-2 text-sm">
              </label>
              <label class="block">วันสิ้นสุดภาคเรียน
                <input type="date" id="enddate" data-no-default class="w-full mt-1 rounded-md border border-gray-300 px-3 py-2 text-sm">
              </label>
            </div>
            <p class="text-xs text-gray-400 mb-4">ใช้เป็นช่วงวันที่เริ่มต้นของตัวกรอง (เช่น หน้าวันขาดลา) · เว้นว่างได้ ระบบจะประมาณจากภาคเรียน</p>
            <div id="message" class="hidden text-center text-red-500 text-sm mb-3"></div>
            <div>
              <button id="btnSave" type="button" class="h-9 px-3 bg-blue-600 hover:bg-blue-700 rounded-md text-white">
                บันทึกข้อมูล
              </button>
              <button type="button" class="btnCancel h-9 px-3 bg-slate-400 hover:bg-slate-700 rounded-md text-white">
                ปิดหน้าต่าง
              </button>
            </div>
          </div>
        </form>
      </div>

      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
      <div class="mt-3 text-right text-xs">
        <p><i class="fa-solid fa-circle-check text-green-300 cursor-pointer"></i> = กำลังใช้งาน</p>
        <p><i class="fa-solid fa-circle-check text-slate-300 cursor-pointer"></i> = ไม่ได้ใช้งาน</p>
      </div>
    </div>
  </div>

</div>

<script>
$().ready(async () => {
  let datas = null // data from DB
  let tbl = null
  let isAdd = false
  $.getJSON("controllers/edu_controller.php?flag=getAdmin", await
    function(res) {
      if (res.success) {
        let checked = null
        datas = res["data"]

        cols = [{
            title: '#',
            width: '20%',
            render: function(data, type, row, meta) {
              return meta.row + 1
            }
          },
          {
            data: 'edu',
            title: 'ภาคปีการศึกษา',
            width: '30%'
          },
          {
            title: 'ช่วงวันที่',
            render: function(data, type, row) {
              if (!row.range_start) return '-'
              const txt = `${thaiDate(row.range_start, 'medium')} – ${thaiDate(row.range_end, 'medium')}`
              return row.range_estimated ? `<span class="text-gray-400" title="ยังไม่ได้กำหนด ระบบประมาณจากภาคเรียน">${txt} (ประมาณ)</span>` : txt
            }
          },
          {
            data: 'budget',
            title: 'ปีงบประมาณ',
            width: '30%'
          },
          {
            data: 'status',
            title: 'สถานะ',
            width: '20%',
            render: function(data, type, row, meta) {
              if (row.status == 0)
                return '<button class="btn-status mr-3" type="button" data-id="' + meta.row +
                  '"><i class="fa-solid fa-circle-check text-slate-300 cursor-pointer"></i></button>'
              else
                return '<button class="btn-status mr-3" type="button" data-id="' + meta.row +
                  '"><i class="fa-solid fa-circle-check text-green-300 cursor-pointer"></i></button>'
            }
          },
          {
            title: 'จัดการข้อมูล',
            render: function(data, type, row, meta) {
              return '<button class="btn-edit mr-3" type="button" id="' + meta.row +
                '"><i class="fa-solid fa-edit text-green-300 cursor-pointer"></i></button>'
            }
          }
        ]

        tbl = $("#iTable").DataTable({
          autoWidth: false,
          data: datas,
          columns: cols,
          rowId: 'id',
          "language": {
            "search": "ค้นข้อมูล",
          },
          pageLength: 25,
          paging: false,
          info: false,
          filter: false,
          sort: true,
        }) //$("#iTable")

        $('#iTable tbody').on('click', '.btn-status', function() {
          let index = $(this).data("id")
          let data = tbl.row(index).data();
          let _id = data.edu_id
          let _title = data.edu
          $.confirm({
            title: `<span class="text-red-600"><i class="fa-solid fa-circle-question ml-3"></i> ยืนยัน</span>`,
            content: `<div class="text-center text-sm">ต้องการเปลี่ยนสถานะภาคปีการศึกษา ${_title} หรือไม่</div>`,
            useBootstrap: false,
            boxWidth: '40%',
            buttons: {
              'ใช่': async function() {
                $.post("controllers/edu_controller.php?flag=chStatus", {
                  id: _id
                }, function(res) {
                  if (res.success) {
                    $("#main").load("pages/super/edu.php")
                  } else {
                    console.log(`Error on change status id = ${_id}`);
                  }
                }, "json")
              },
              'ปิดหน้าต่าง': async function() {},
            }
          })
        }) // btn-status

        $('#iTable tbody').on('click', '.btn-edit', function() {
          let index = $(this).attr("id")
          let data = tbl.row(index).data()
          let _id = data.edu_id
          let _edu = data.edu
          controlForm(true)
          $("#id").val(_id)
          $("#edu").val(_edu)
          $("#startdate").val(data.startdate || "")
          $("#enddate").val(data.enddate || "")
        }) // btn-edit

      } else {
        $("#nodata").removeClass("hidden")
      }
    })


  const controlForm = (flag) => {
    if (flag) {
      $("#id").val("")
      $("#edu").val("")
      $("#startdate, #enddate").val("")
      $("#btnAdd").addClass("hidden")
      $("#formArea").removeClass("hidden")
      $("#iTable").addClass("hidden")
    } else {
      $("#btnAdd").removeClass("hidden")
      $("#formArea").addClass("hidden")
      $("#iTable").removeClass("hidden")
    }
  } //control form

  $('#btnAdd').click(function() {
    controlForm(true)
    isAdd = true
  }) //btn-add
  
  $(".btnCancel").click(function() {
    controlForm(false)
  }) //btnAddCancel

  $("#btnSave").click(function() {
    let _edu = $("#edu").val().trim()
    if (_edu.length != 6) {
      $("#message").text("## โปรดป้อนภาคปีการศึกษา หรือในรูปแบบ 1/2566 หรือ S/2566 ##").show().fadeOut(
        5000)
    } else {
      let _data = isAdd ? {
        edu: _edu
      } : {
        id: $("#id").val(),
        edu: _edu
      }
      _data.startdate = $("#startdate").val()
      _data.enddate = $("#enddate").val()
      $.post("controllers/edu_controller.php?flag=save", _data, function(res) {
        if (res.success) {
          $("#main").load("pages/super/edu.php")
        } else {
          $("#message").text(res.message ? `## ${res.message} ##` : "## บันทึกภาคปีการศึกษาผิดพลาด โปรดตรวจสอบข้อมูล ##").show().fadeOut(
            3000)
        }
      }, "json")
      isAdd = false
    }
  }) //btnSave

})
</script>