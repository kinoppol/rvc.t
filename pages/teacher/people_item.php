<?php require_once("./auth.php") ?>
<?php
  $item_id = (int)($_GET["item_id"] ?? 0);
  $item = new Item();
  $item_head = $item->get_item($item_id);
  $detail = $item->get_detail($item_id);
  $has_detail = is_null($detail)?true:false;
?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">รายการเอกสาร<br><?php echo $item_head?></h2>

      <div class="text-right my-4">
        <button id="btnAdd">
          <i class="fa-solid fa-circle-plus fa-2x text-blue-800"></i>
        </button>
      </div>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>

      <?php if (!$has_detail): ?>
        <div id="detail" class="flex justify-center items-center">
          <div class="w-full md:w-1/2 my-3 p-3 border rounded-md bg-slate-200 text-xs">
            <h3 class="text-blue-600 mb-3">รายละเอียดการเพิ่มข้อมูล</h3>
            <div class="ml-3 py-5">
              <?php echo nl2br($detail) ?>
            </div>
          </div>
        </div>
      <?php endif ?>

      <!-- formArea -->
      <div id="formArea" class="w-full md:w-1/2 mx-auto hidden">
        <form id="addForm">
          <div class="bg-white">
            <h1 class="font-semibold text-gray-800 text-center pb-8">ข้อมูลเอกสาร</h1>
            <div>
              <input id="id" type="hidden" />
            </div>
            <div>
              <label for="t" class="text-slate-500 mb-1 text-sm">ชื่อเอกสาร <span class="text-red-600">*</span></label>
              <input
                class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 mb-4 text-sm placeholder-gray-600 invalid:border-red-500" placeholder="ชื่อเอกสาร เช่น รายงานการเยี่ยมบ้าน" type="text" id="t" />
            </div>
            <div>
              <label for="u" class="text-slate-500 mb-1 text-sm">ที่อยู่เอกสาร <span
                  class="text-red-600">*</span></label>
              <input
                class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 mb-4 text-sm placeholder-gray-400"
                placeholder="ที่อยู่เอกสาร" type="url" id="u" />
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
    let datas = null // data from DB
    let isAdd = false
    let item_id = <?php echo $item_id ?>;
    let sess_edu_id = <?php echo $_SESSION["sess_edu_id"]; ?>;

    const controlForm = (flag) => {
      if (flag) {
        $("#id").val("")
        $("#t").val("")
        $("#u").val("")
        $("#btnAdd").addClass("hidden")
        $("#formArea").removeClass("hidden")
        $("#iTable").addClass("hidden")
        $("#detail").addClass("hidden")
      } else {
        $("#btnAdd").removeClass("hidden")
        $("#formArea").addClass("hidden")
        $("#editArea").addClass("hidden")
        $("#iTable").removeClass("hidden")
        $("#detail").removeClass("hidden")
      }
    } //control form

    let cols = [{
        title: '#',
        width: '5%',
        render: function(data, type, row, meta) {
          return meta.row + 1
        }
      },
      {
        data: 'edu',
        title: 'ภาคเรียน',
        width: '10%'
      },
      {
        data: 'title',
        title: 'รายการเอกสาร',
        width: '35%',
        render: function(data, type, row, meta) {
          let dt = new Date(row.dt).toLocaleString('th-TH', {dateStyle: 'short'})
          return `<p class="text-xs"><a href="${row.url}" target="_blank" class="text-blue-500 hover:text-blue-700">${row.title}</a><br>[วันส่ง: ${dt}]</p>`
        }
      },
      {
        title: 'สถานะ',
        width: '15%',
        render: function(data, type, row, meta) {
          if (row.step == 1)
            return '<p class="text-xs"><i class="fa-solid fa-circle-check text-orange-600"></i> รองานฯ ตรวจสอบ</p>'
          else
            return '<i class="fa-solid fa-circle-check text-green-600"></i> งานฯ ตรวจสอบเรียบร้อย'
        }
      },
      {
        title: 'แก้ไขข้อมูล',
        width: '15%',
        render: function(data, type, row, meta) {
          if (row.edu_id == sess_edu_id) {
            return '<button class="btn-edit" type="button" id="' + meta.row +
              '"><i class="fa-solid fa-edit text-green-600 cursor-pointer"></i></button>'
          } else {
            return '---'
          }
        }
      },
      {
        title: 'ลบข้อมูล',
        width: '15%',
        render: function(data, type, row, meta) {
          if (row.edu_id == sess_edu_id) {
            return '<button class="btn-delete" type="button" id="' + meta.row +
            '"><i class="fa-solid fa-trash text-red-600 cursor-pointer"></i></button>'
          } else {
            return '---'
          }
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

    $.getJSON(`controllers/people_item_controller.php?flag=get_item_personnel`, {
      item_id: item_id
    }, await
    function(res) {
      if (res.success) {
        datas = res["data"]
        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}

        //btn-delete
        $('#iTable tbody').on('click', '.btn-delete', function() {
          let index = $(this).data("id")
          let data = tbl.row(index).data();
          let _id = data.id
          let _title = data.title
          $.confirm({
            title: `<span class="text-red-600"><i class="fa-solid fa-circle-question ml-3"></i> ยืนยัน</span>`,
            content: `<div class="text-center text-sm">ต้องการลบข้อมูล ${_title} หรือไม่</div>`,
            useBootstrap: false,
            boxWidth: '40%',
            buttons: {
              'ใช่': async function() {
                $.post("controllers/people_item_controller.php?flag=delete", {
                  id: _id
                }, function(res) {
                  if (res.success) {
                    $("#main").load(`pages/teacher/people_item.php?item_id=${item_id}`)
                  } else {
                    console.log(`Error on change status id = ${_id}`);
                  }
                }, "json")
              },
              'ปิดหน้าต่าง': async function() {},
            }
          })
        }) 
        //btn-delete

        //btn-edit
        $('#iTable tbody').on('click', '.btn-edit', function() {
          let index = $(this).attr("id")
          let data = tbl.row(index).data()
          let _id = data.id
          let _title = data.title
          let _url = data.url
          controlForm(true)
          $("#id").val(_id)
          $("#t").val(_title)
          $("#u").val(_url)
        }) // btn-edit
        //btn-edit
      } 
    }) //$.getJSON
          


    $('#btnAdd').click(function() {
      isAdd = true
      controlForm(isAdd)
    }) //btn-add

    $(".btnCancel").click(function() {
      isAdd = false
      controlForm(isAdd)
    }) //btnAddCancel

    $("#btnSave").click(function() {
      let _title = $("#t").val()
      let _url = $("#u").val()
      // alert(`${_title}, ${_url}`)
      if (_title.length == 0 || _url.length == 0) {
        $("#message").text("## ตรวจสอบชื่อเอกสาร หรือที่อยู่เอกสาร ##").show().fadeOut(5000)
      } else {
        let _data = isAdd ? {
          item_id: item_id,
          title: _title,
          url: _url,
        } : {
          id: $("#id").val(),
          item_id: item_id,
          title: _title,
          url: _url,
        }
        $.post("controllers/people_item_controller.php?flag=save", _data, function(res) {
          if (res.success) {
            $("#main").load(`pages/teacher/people_item.php?item_id=${item_id}`)
          } else {
            $("#message").text("## บันทึกรายการเอกสารผิดพลาด โปรดตรวจสอบข้อมูล ##").show().fadeOut(3000)
          }
        }, "json")
        isAdd = false
      }
    }) //btnSave

  }) //$().ready()
</script>