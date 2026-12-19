<?php 
  require_once("./auth.php");
?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-500">ข้อมูลระบบ</h2>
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
              <h1 class="font-semibold text-gray-800">จัดการข้อมูลระบบ</h1>
            </div>
            <div class="my-3">
              <select id="lists" class="js-example-basic-single bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg focus:ring-blue-500 focus:border-blue-500 block px-3 py-2 mb-4 placeholder-gray-600" placeholder="ป้อนชื่องาน/แผนก" style="width: 80%;"></select>
            </div>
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
    </div>
  </div>

</div>

<script>
$().ready(async () => {
  let tbl = null
  $.getJSON("controllers/system_controller.php?flag=get", 
    await function(res) {
      if (res.success) {
        cols = [
          {
            title: '#',
            width: '20%',
            render: function(data, type, row, meta) {
              return meta.row + 1
            }
          },
          {
            data: 'people_dep_id',
            visible: false
          },
          {
            data: 'people_dep_name',
            title: 'ฝ่าย/งาน/แผนก',
            width: '30%'
          },
          {
            title: 'มีรายการประเมิน',
            width: '20%',
            render: function(data, type, row, meta) {
              if (row.has_item == 0)
                return '<i class="btn-toggle fa-solid fa-circle-check text-gray-600 cursor-pointer mr-2 fa-2x" id="' +meta.row+ '"></i> ไม่มีรายการประเมิน'
              else
                return '<i class="btn-toggle fa-solid fa-circle-check text-green-600 cursor-pointer mr-2 fa-2x" id="' +meta.row+ '"></i> มีรายการประเมิน'
            }
          },
          {
            title: 'ลบข้อมูล',
            width: '30%',
            render: function(data, type, row, meta) {
              return '<button class="btn-delete mr-3" type="button" id="' + meta.row +
                '"><i class="fa-solid fa-trash text-red-300 cursor-pointer"></i></button>'
            }
          }
        ]

        tbl = $("#iTable").DataTable({
          autoWidth: false,
          data: res["data"],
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

        $('#iTable tbody').on('click', '.btn-delete', function() {
          let index = $(this).attr("id")
          let data = tbl.row(index).data()
          let people_dep_id = data.people_dep_id
          let people_dep_name = data.people_dep_name
          $.confirm({
            title: `<span class="text-red-600"><i class="fa-solid fa-circle-question mr-2"></i> คำเตือน</span>`,
            content: `<div class="text-center text-sm"> ต้องการลบระบบ ${people_dep_name} หรือไม่</div>`,
            useBootstrap: false,
            boxWidth: '40%',
            buttons: {
              'ใช่': async function() {
                $.post("controllers/system_controller.php?flag=delete", {
                  id: people_dep_id
                }, function(res) {
                  if (res.success) {
                    $("#main").load(`pages/super/system.php`)
                  } else {
                    console.log(`Error on delete id = ${people_dep_id}`);
                  }
                }, "json")
              },
              'ปิดหน้าต่าง': async function() {},
            }
          })
        }) // btn-delete


        $('#iTable tbody').on('click', '.btn-toggle', function() {
          let index = $(this).attr("id")
          let data = tbl.row(index).data()
          let people_dep_id = data.people_dep_id
          let people_dep_name = data.people_dep_name
          $.confirm({
            title: `<span class="text-red-600"><i class="fa-solid fa-circle-question mr-2"></i> คำเตือน</span>`,
            content: `<div class="text-center text-sm"> ต้องการเปลี่ยน มีรายการประเมิน ${people_dep_name} หรือไม่</div>`,
            useBootstrap: false,
            boxWidth: '40%',
            buttons: {
              'ใช่': async function() {
                $.post("controllers/system_controller.php?flag=toggle", {
                  id: people_dep_id
                }, function(res) {
                  if (res.success) {
                    $("#main").load(`pages/super/system.php`)
                  } else {
                    console.log(`Error on toggle id = ${people_dep_id}`);
                  }
                }, "json")
              },
              'ปิดหน้าต่าง': async function() {},
            }
          })
        }) // btn-toggle

      } else {
        $("#nodata").removeClass("hidden")
      }
    })

  $('.js-example-basic-single').select2();

  const controlForm = (flag) => {
    if (flag) {
      // $("#lists").options.length = 0;
      $("#btnAdd").addClass("hidden")
      $("#formArea").removeClass("hidden")
      $("#iTable").addClass("hidden")
    } else {
      $("#btnAdd").removeClass("hidden")
      $("#formArea").addClass("hidden")
      $("#iTable").removeClass("hidden")
    }
  } //control form

  $('#btnAdd').click(async function() {
    controlForm(true)

    $.getJSON("controllers/people_dep_controller.php?flag=getJob", await function(res) {
      if (res.success) {
        people = res["data"]
        option = ``
        people.forEach(p => {
          option += `<option value="${p.people_dep_id}">${p.people_dep_name}</option>`
        })
        $("#lists").append(option)
      } 
      else {
        console.log(`Cannot get people`);
      }
    })
  }) //btn-add
  
  $(".btnCancel").click(function() {
    controlForm(false)
  }) //btnAddCancel

  $("#btnSave").click(function() {
    var data = $('#lists').select2('data')
    let people_dep_id = data[0].id
    let people_dep_name = data[0].text

    let _data = {
      people_dep_id: people_dep_id, 
      people_dep_name: people_dep_name
    }

    $.post("controllers/system_controller.php?flag=save", _data, function(res) {
      if (res.success) {
        isAdd = false
        $("#main").load(`pages/super/system.php`)
      } else {
        $("#nodata").removeClass("hidden")
        $("#message").text(`## โปรดตรวจสอบข้อมูล ##`).show().fadeOut(3000)
        setTimeout(() => {
          $("#nodata").addClass("hidden")
        }, 3000);
      }
    }, "json")
  }) //btnSave

}) //ready
</script>