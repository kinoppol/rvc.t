<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">
  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800 mb-3">ผู้ช่วยปฏิบัติหน้าที่</h2>
      <div class="text-right">
        <button id="btnAdd">
          <i class="fa-solid fa-circle-plus fa-2x text-blue-800"></i>
        </button>
      </div>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>

      <!-- formArea -->
      <div id="formArea" class="w-full md:w-1/2 mx-auto hidden">
        <form id="addForm">
          <div class="bg-white">
            <div class="mb-4">
              <h1 class="font-semibold text-gray-800">ผู้ช่วยปฏิบัติงาน</h1>
            </div>
            <div class="my-3">
              <select id="personnel_list" class="js-example-basic-single bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block px-3 py-2 mb-4 placeholder-gray-600" placeholder="ป้อนชื่อบุคลากร" style="width: 80%;"></select>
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
      <!-- formArea -->

    </div>
  </div>

</div>

<script>
  $().ready(async () => {
    let people_dep_id = <?php echo (int)($_GET["people_dep_id"] ?? 0) ?>;
    let datas = null // data from DB
    let isAdd = false

    // for form
    let people = null

    let cols = [{
        title: '#',
        width: '10%',
        render: function(data, type, row, meta) {
          return meta.row + 1
        }
      },
      {
        title: 'ชื่อ-สกุล',
        width: '40%',
        render: function(data, type, row, meta) {
          return `${row.people_name} ${row.people_surname}`
        }
      },
      {
        data: 'level',
        title: 'ระดับ',
        width: '20%',
        render: function(data, type, row, meta) {
          if (row.level == 1)
            return 'ผู้ดูแลระบบหลัก'
          else
            return 'ผู้ช่วยปฏิบัติงาน'
        }
      },
      {
        title: 'จัดการข้อมูล',
        width: '20%',
        render: function(data, type, row, meta) {
          if (row.level == 1)
            return '<i class="fa-solid fa-trash text-slate-500 cursor-none"></i>'
          else
            return '<button class="btn-delete" type="button" id="' + meta.row +
            '"><i class="fa-solid fa-trash text-red-500 cursor-pointer"></i></button>'
        }
      }
    ]

    let tbl = $("#iTable").DataTable({
      autoWidth: false,
      data: datas,
      columns: cols,
      rowId: 'id',
      pageLength: 25,
      paging: true,
      info: true,
      filter: false,
      sort: true,
      language: {
        search: "ค้นข้อมูล",
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "ทั้งหมด _TOTAL_ รายการ",
        infoEmpty: "",
        emptyTable: "## หมดรายการข้อมูล ##"
      },
    }) //$("#iTable")

    $.getJSON(`controllers/personnel_system_controller.php?flag=get&people_dep_id=${people_dep_id}`, await
    function(res) {
      if (res.success) {
        datas = res["data"]

        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}

        $('#iTable tbody').on('click', '.btn-delete', function() {
          let index = $(this).attr("id")
          let data = tbl.row(index).data()
          let _id = data.id
          let _title = data.people_name
          $.confirm({
            title: `<span class="text-red-600"><i class="fa-solid fa-circle-question mr-2"></i> คำเตือน</span>`,
            content: `<div class="text-center text-sm"> ต้องการลบผู้ช่วย ${_title} หรือไม่</div>`,
            useBootstrap: false,
            boxWidth: '40%',
            buttons: {
              'ใช่': async function() {
                $.post("controllers/personnel_system_controller.php?flag=delete", {
                  id: _id
                }, function(res) {
                  if (res.success) {
                    $("#main").load(`pages/admin/personnel_system.php?people_dep_id=${people_dep_id}`)
                  } else {
                    console.log(`Error on delete id = ${_id}`);
                  }
                }, "json")
              },
              'ปิดหน้าต่าง': async function() {},
            }
          })
        }) // btn-delete
      } 
    }) //$.getJSON

    // Select2
    $('.js-example-basic-single').select2()
    // Remove Title of Select
    $('.select2-selection__rendered').hover(function () {
      $(this).removeAttr('title');
    });

    // $('.select2-selection__rendered').unbind('mouseenter mouseleave');

    const controlForm = (flag) => {
      if (flag) {
        $("#id").val("")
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
      isAdd = true

      $.getJSON(`controllers/personnel_controller.php?flag=get_people`, 
        await function(res) {
          // console.log(res)
          
          if (res.success) {
            people = res["data"]
            option = ``
            people.forEach(p => {
              option += `<option value="${p.people_id}">${p.people_name} ${p.people_surname}</option>`
            })
            $("#personnel_list").append(option)
          } 
          else {
            console.log(`Cannot get people`);
          }
        }
      )
    }) //btn-add

    $(".btnCancel").click(function() {
      controlForm(false)
    }) //btnAddCancel

    $("#btnSave").click(async function() {
      let pid = await $("#personnel_list").val()
      // alert(pid+' '+jid)
      let _data = { pid: pid, people_dep_id: people_dep_id }
      $.post("controllers/personnel_system_controller.php?flag=save", _data, function(res) {
        if (res.success) {
          $("#main").load(`pages/admin/personnel_system.php?people_dep_id=${people_dep_id}`)
        } else {
          $("#message").text("## โปรดตรวจสอบข้อมูล ##").show().fadeOut(
            3000)
        }
      }, "json")
      isAdd = false
    })

  }) //$().ready()
</script>