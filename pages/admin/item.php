<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">เอกสารและตรวจสอบการส่ง</h2>
      <h3 class="text-center text-red-500">ประจำภาคเรียน <?php echo $_SESSION["sess_edu"] ?></h3>

      <div class="text-right my-3">
        <button id="btnAdd">
          <i class="fa-solid fa-circle-plus fa-2x text-blue-800"></i>
        </button>
      </div>
      <div id="tbl_area">
        <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
      </div>

      <!-- formArea -->
      <div id="formArea" class="w-full md:w-1/2 mx-auto hidden">
        <form id="addForm">
          <div class="bg-white text-xs">
            <div>
              <input type="hidden" id="id" />
            </div>
            <div>
              <label for="item">ชื่อเอกสาร <span class="text-red-500"> (จำเป็น)</span></label>
              <input
                class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 mb-4 text-sm placeholder-gray-600 invalid:border-red-500"
                placeholder="ชื่อเอกสาร เช่น รายงานการเยี่ยมบ้าน" type="text" id="item" />
            </div>
            <div>
              <label for="date_limit">กำหนดส่ง <span class="text-red-500"> (จำเป็น)</span></label>
              <input
                class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 mb-4 text-sm placeholder-gray-600 invalid:border-red-500" type="date" placeholder="เลือกวันกำหนดส่ง" id="date_limit" />
            </div>
            <div>
              <label for="detail">คำอธิบายเพิ่มเติม</label>
              <textarea
                class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 mb-4 text-sm placeholder-gray-600 invalid:border-red-500"
                placeholder="รายละเอียด หรือคำแนะนำในการเพิ่มเอกสาร" rows="5" id="detail"></textarea>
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
    let people_dep_id = <?php echo (int)($_GET["people_dep_id"] ?? 0) ?>;
    let sess_edu = "<?php echo $_SESSION["sess_edu"] ?>"

    const controlForm = (flag) => {
      if (flag) {
        $("#id").val("")
        $("#item").val("")
        $("#detail").val("")
        $("#btnAdd").addClass("hidden")
        $("#formArea").removeClass("hidden")
        $("#tbl_area").addClass("hidden")
      } else {
        $("#btnAdd").removeClass("hidden")
        $("#formArea").addClass("hidden")
        $("#editArea").addClass("hidden")
        $("#tbl_area").removeClass("hidden")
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
        data: 'item',
        title: 'รายการเอกสาร',
        width: '40%',
      },
      {
        title: 'กำหนดส่ง (ว/ด/ป)',
        width: '10%',
        render: function(data, type, row, meta) {
          if (row.date_limit == null) {
            return `<span>-- ยังไม่กำหนด --</span>`
          } else {
            let date_limit = new Date(row.date_limit).toLocaleString('th-TH', {
              dateStyle: 'short'
            })
            return `${date_limit}`
          }
        }
      },
      {
        data: 'status',
        title: 'สถานะ',
        width: '10%',
        render: function(data, type, row, meta) {
          if (row.status == 0)
            return '<button class="btn-status mr-3" type="button" data-id="' + meta.row +
              '"><i class="fa-solid fa-2x fa-circle-check text-slate-300 cursor-pointer" title="ไม่ถูกใช้งาน"></i></button>'
          else
            return '<button class="btn-status mr-3" type="button" data-id="' + meta.row +
              '"><i class="fa-solid fa-2x fa-circle-check text-green-800 cursor-pointer" title="ใช้งาน"></i></button>'
        }
      },
      {
        title: 'จัดการข้อมูล',
        width: '10%',
        render: function(data, type, row, meta) {
          return '<button class="btn-edit" type="button" id="' + meta.row +
            '"><i class="fa-solid fa-2x fa-edit text-green-800 cursor-pointer"></i></button>'
        }
      },
      {
        title: 'การส่ง',
        width: '10%',
        render: function(data, type, row, meta) {
          return `<button class="btn-item_personnel cursor-pointer" data-item_id="${row.item_id}" data-site="${row.site_system}"><i class="fa-solid fa-user-check fa-2x text-blue-800 cursor-pointer"></i></button>`
        }
      }
    ]

    let tbl = $("#iTable").DataTable({
      autoWidth: false,
      data: datas,
      columns: cols,
      rowId: 'id',
      pageLength: 100,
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
      }
    }) //$("#iTable")

    $.getJSON(`controllers/item_controller.php?flag=getAdmin&people_dep_id=${people_dep_id}`, await
      function(res) {
        if (res.success) {
          datas = res["data"]
          tbl.rows.add(datas); // Add new data
          // tbl.column(1).search(`${sess_edu}`).draw();
          tbl.search(sess_edu).draw();
          tbl.columns.adjust().draw(); // Redraw the DataTable{}

          //btn-status
          $('#iTable tbody').on('click', '.btn-status', function() {
            let index = $(this).data("id")
            let data = tbl.row(index).data();
            let _id = data.item_id
            let _title = data.item
            $.confirm({
              title: `<span class="text-red-600"><i class="fa-solid fa-circle-question ml-3"></i> ยืนยัน</span>`,
              content: `<div class="text-center text-sm">ต้องการเปลี่ยนสถานะรายการ ${_title} หรือไม่</div>`,
              useBootstrap: false,
              boxWidth: '40%',
              buttons: {
                'ใช่': async function() {
                  $.post("controllers/item_controller.php?flag=chStatus", {
                    id: _id
                  }, function(res) {
                    if (res.success) {
                      $("#main").load(`pages/admin/item.php?people_dep_id=${people_dep_id}`)
                    } else {
                      console.log(`Error on change status id = ${_id}`);
                    }
                  }, "json")
                },
                'ปิดหน้าต่าง': async function() {},
              }
            })
          })
          //btn-status

          //btn-edit
          $('#iTable tbody').on('click', '.btn-edit', function() {
            let index = $(this).attr("id")
            let data = tbl.row(index).data()
            let _id = data.item_id
            let _item = data.item
            let _date_limit = data.date_limit
            let _detail = data.detail
            controlForm(true)
            $("#id").val(_id)
            $("#item").val(_item)
            $("#date_limit").val(_date_limit)
            $("#detail").val(_detail)
          }) // btn-edit
          //btn-edit

        }
      }) //$.getJSON

    
    tbl.on('click', '.btn-item_personnel', function() {
      let item_id = $(this).data("item_id")
      let site = $(this).data("site")
      // alert(item_id)
      $("#main").load(`pages/admin/people_item.php?item_id=${item_id}&site=${site}`)
    })

    $('#btnAdd').click(function() {
      isAdd = true
      controlForm(isAdd)
    }) //btn-add

    $(".btnCancel").click(function() {
      isAdd = false
      controlForm(isAdd)
    }) //btnAddCancel

    $("#btnSave").click(function() {
      let _id = isAdd ? null : $("#id").val()
      let _item = $("#item").val().trim()
      let _date_limit = $("#date_limit").val()
      let _detail = $("#detail").val().trim()
      if (_item.length == 0 || _date_limit == null) {
        $("#message").text("## โปรดป้อนชื่อเอกสาร, วันกำหนดส่ง ##").show().fadeOut(
          5000)
      } else {
        let _data = {
          id: _id,
          item: _item,
          date_limit: _date_limit,
          detail: _detail,
          people_dep_id: people_dep_id
        }
        // console.log(_data);
        // return

        $.post("controllers/item_controller.php?flag=save", _data, function(res) {
          if (res.success) {
            isAdd = false
            $("#main").load(`pages/admin/item.php?people_dep_id=${people_dep_id}`)
          } else {
            $("#message").text("## ไม่สามารถบันทึกรายการเอกสาร โปรดตรวจสอบข้อมูล ##").show().fadeOut(3000)
          }
        }, "json")
      }
    }) //btnSave
  }) //$().ready()
</script>