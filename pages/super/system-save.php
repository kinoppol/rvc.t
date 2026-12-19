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
            <div>
              <input
                class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 mb-4 text-sm placeholder-gray-600 invalid:border-red-500"
                placeholder="เส้นทางระบบ เช่น pages/personnel/" type="text" id="path" />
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

      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3"></table>
    </div>
  </div>

</div>

<script>
$().ready(async () => {
  let datas = null // data from DB
  let tbl = null
  let isAdd = false
  $.getJSON("controllers/system_controller.php?flag=get", 
    await function(res) {
      if (res.success) {
        let checked = null
        datas = res["data"]

        cols = [{
            title: '#',
            width: '10%',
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
            width: '40%'
          },
          {
            data: 'path',
            title: 'เส้นทาง',
            width: '20%'
          },
          {
            title: 'แก้ไขข้อมูล Path',
            width: '15%',
            render: function(data, type, row, meta) {
              return '<button class="btn-edit mr-3" type="button" id="' + meta.row +
                '"><i class="fa-solid fa-edit text-green-300 cursor-pointer"></i></button>'
            }
          },
          {
            title: 'ลบข้อมูล',
            width: '15%',
            render: function(data, type, row, meta) {
              return '<button class="btn-delete mr-3" type="button" id="' + meta.row +
                '"><i class="fa-solid fa-trash text-red-300 cursor-pointer"></i></button>'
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

        $('#iTable tbody').on('click', '.btn-edit', function() {
          isAdd = false
          let index = $(this).attr("id")
          let data = tbl.row(index).data()
          let _people_dep_id = data.people_dep_id
          let _people_dep_name = data.people_dep_name
          let _path = data.path
          // alert(`${_people_dep_id}, ${_people_dep_name}, ${_path}, ${isAdd}`)
          controlForm(true)
          
          let o_len = $("#lists option").length
          if (o_len != 0) {
            for (i = o_len-1; i >= 0; i--) {
              $("#lists option").remove(i);
            }
          }

          $("#lists").append(`<option value="${_people_dep_id}">${_people_dep_name}</option>`)
          $("#lists").prop('disabled', true)
          $("#path").val(_path)
        }) // btn-edit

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
    isAdd = true
    controlForm(isAdd)

    $.getJSON("controllers/people_dep_controller.php?flag=get", await function(res) {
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
    isAdd = false
  }) //btnAddCancel

  $("#btnSave").click(function() {
    let path = $("#path").val().trim()
    if (path.length == 0) {
      $("#message").text("## โปรดป้อนเส้นทางของระบบ ##").show().fadeOut(5000)
    } else {
      var data = $('#lists').select2('data')
      let people_dep_id = data[0].id
      let people_dep_name = data[0].text

      // alert(`${people_dep_id}, ${people_dep_name}, ${path}, ${isAdd}`)
      // return

      let _data = {
        people_dep_id: people_dep_id, 
        people_dep_name: people_dep_name, 
        path: path
      }

      if (isAdd) {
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
      }
      else {
        $.post("controllers/system_controller.php?flag=update", _data, function(res) {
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
      }
    }
  }) //btnSave


})
</script>