<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">เอกสารเผยแพร่ของงาน</h2>
      
      <div class="text-right my-3">
        <button id="btnAdd">
          <i class="fa-solid fa-circle-plus fa-2x text-blue-800"></i>
        </button>
      </div>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>

      <!-- formArea -->
      <div id="formArea" class="w-full md:w-1/2 mx-auto hidden">
        <form id="addForm">
          <input type="hidden" id="id" />
          <div class="mb-4">
            <label class="block text-grey-darker text-sm mb-2" for="t">
              ชื่อเอกสาร <span class="text-red-600"> * (จำเป็น)</span>
            </label>
            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="t" type="text" placeholder="ป้อนชื่อเอกสาร" />
          </div>
          <div class="mb-4">
            <label class="block text-grey-darker text-sm mb-2" for="url">
              ที่อยู่เอกสาร <span class="text-red-600"> * (จำเป็น)</span>
            </label>
            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="url" type="url" placeholder="ป้อนที่อยู่เอกสาร" />
          </div>
          <div class="mb-4">
            <label class="block text-grey-darker text-sm mb-2" for="is_open">รูปแบบการเผยแพร่</label>
            <input type="radio" id="rad1" name="is_open" value="1" class="ml-4" checked> เผยแพร่ทั่วไป
            <input type="radio" id="rad0" name="is_open" value="0"> เฉพาะบุคลากร
          </div>
          <div id="message" class="mt-2 text-red-600"></div>
          <div class="mt-2 text-center flex flex-row">
            <button id="btn-save" type="button" class="border p-2 text-white bg-blue-600 rounded-md">บันทึก</button>
            <button id="btn-cancel" type="button"
              class="border p-2 bg-slate-300 rounded-md ml-3">ยกเลิก</button>
          </div>
        </form>
      </div>
      <!-- formArea -->

    </div>
  </div>

</div>

<script>
  $().ready(async () => {
    let datas = null // data from DB
    let isAdd = false
    let people_dep_id = <?php echo (int)($_GET["people_dept_id"] ?? 0) ?>;

    let cols = [
      {
        data: 'id',
        visible: false,
      },
      {
        data: 'is_open',
        visible: false,
      },
      {
        data: 'title',
        title: 'ชื่อเอกสาร/วันเผยแพร่',
        width: '20%',
        render: function(data, type, row, meta) {
          if (row.url.length == 0)
            return `${row.title}<br>[${row.dt}]`
          else
          return `<a href="${row.url}" target="_blank" class="text-blue-600 cursor-pointer">${row.title}</a><br>[${row.dt}]`
        }
      },
      {
        data: 'is_open',
        title: 'งาน/การเผยแพร่',
        width: '20%',
        render: function(data, type, row, meta) {
          let is_open = row.is_open == 1 ? "<span class='text-red-600'>เผยแพร่ทั่วไป</span>" : "<span class='text-blue-400'>เผยแพร่เฉพาะบุคลากร</span>"
          return `${row.people_dep_name}<br>[${is_open}]`
        }
      },
      {
        title: 'จัดการข้อมูล',
        width: '20%',
        render: function(data, type, row, meta) {
          return `<button class="btn-edit mr-4" type="button" data-id="${row.id}" data-title="${row.title}" data-url="${row.url}" data-is_open="${row.is_open}"><i class="fa-solid fa-edit text-green-600 cursor-pointer"></i></button><button class="btn-delete" type="button" data-id="${row.id}" data-title="${row.title}"><i class="fa-solid fa-trash text-red-600 cursor-pointer"></i></button>`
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
      filter: true,
      sort: true,
      language: {
        search: "ค้นข้อมูล",
        infoFiltered: ' - จากทั้งหมด _MAX_ รายการ',
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "ทั้งหมด _TOTAL_ รายการ",
        infoEmpty: "",
        emptyTable: "## หมดรายการข้อมูล ##",
      },
    }) //$("#iTable")

    const controlForm = (flag) => {
      if (flag) {
        $("#id").val("")
        $("#t").val("")
        $("#url").val("")
        $("#rad1").prop("checked", true);
        $("#btnAdd").addClass("hidden")
        $("#formArea").removeClass("hidden")
        $("#iTable").addClass("hidden")
      } else {
        $("#btnAdd").removeClass("hidden")
        $("#formArea").addClass("hidden")
        $("#iTable").removeClass("hidden")
      }
    } //control form

    $.getJSON(`controllers/doc_controller.php?flag=get`, {id: null, people_dep_id: people_dep_id}, await
    function(res) {
      if (res.success) {
        datas = res["data"]
        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}

        //btn-edit
        $('#iTable tbody').on('click', '.btn-edit', function() {
          // let index = $(this).attr("id")
          // let data = tbl.row(index).data()
          let _id = $(this).data("id")
          let _title = $(this).data("title")
          let _url = $(this).data("url")
          let _is_open = $(this).data("is_open")
          // alert(`ID: ${_id}\nTitle: ${_title}\nURL: ${_url}\nOpen: ${_is_open}`)
          controlForm(true)
          $("#id").val(_id)
          $("#t").val(_title)
          $("#url").val(_url)
          if (_is_open == 1)
            $("#rad1").prop("checked", true);
          else
            $("#rad0").prop("checked", true);
        }) // btn-edit

        $(".btn-delete").click(async function() {
          let id = $(this).data("id")
          let title = $(this).data("title")
          $.confirm({
            title: `<span class="text-red-600"><i class="fa-solid fa-circle-question mr-2"></i> คำเตือน</span>`,
            content: `<div class="text-center text-sm"> ลบเอกสารเผยแพร่ ${title} หรือไม่</div>`,
            useBootstrap: false,
            boxWidth: '40%',
            buttons: {
              'ใช่': async function() {
                $.post(`controllers/doc_controller.php?flag=delete`, 
                  {id: id}, 
                  await function(res) {
                    if (res.success) {
                      $("#main").load(`pages/admin/doc.php?people_dept_id=${people_dep_id}`)
                    }
                  }
                , "json")
                },
              'ปิดหน้าต่าง': async function() {},
            }
          }) //confirm
        }) //btn-delete
      }
    }) //$.getJSON

    $('#btnAdd').click(function() {
      controlForm(true)
      isAdd = true
    }) //btn-add

    $("#btn-save").click(function() {
      let _id = $("#id").val()
      let _title = $("#t").val()
      let _url = $("#url").val()
      let _is_open = $('input[name="is_open"]:checked').val()
      if (_title.length == 0) {
        $("#message").text("## โปรดป้อนชื่อเอกสาร ##").show().fadeOut(5000)
      } else {
        let _data = isAdd ? {
          title: _title,
          url: _url,
          is_open: _is_open,
          people_dep_id: people_dep_id
        } : {
          id: _id,
          title: _title,
          url: _url,
          is_open: _is_open,
          people_dep_id: people_dep_id
        }
        $.post("controllers/doc_controller.php?flag=save", _data, function(res) {
          if (res.success) {
            $("#main").load(`pages/admin/doc.php?people_dept_id=${people_dep_id}`)
          } else {
            $("#message").text("## บันทึกรายการเอกสารผิดพลาด โปรดตรวจสอบข้อมูล ##").show().fadeOut(3000)
          }
        }, "json")
        isAdd = false
      }
    }) //btnSave

    $("#btn-cancel").click(function() {
      controlForm(false)
      isAdd = false
    }) //btnAddCancel

  }) //$().ready()
</script>
