<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">ครุภัณฑ์</h2>
      
      <!-- tarea -->
      <div id="tarea">
        <div class="text-right my-3">
          <button id="btn-add">
            <i class="fa-solid fa-circle-plus fa-2x text-blue-800"></i>
          </button>
        </div>
        <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
      </div>
      <!-- tarea -->

      <!-- farea -->
      <div id="farea" class="w-full md:w-1/2 mx-auto hidden">          
        <input type="hidden" id="id" />
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="karuphan">
            ครุภัณฑ์ <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <textarea class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 text-sm placeholder-gray-600 invalid:border-red-500" id="karuphan" placeholder="ป้อนครุภัณฑ์" rows="3"></textarea>
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="people_dep_list">
            งาน/แผนก <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <select id="people_dep_list" class="js-example-basic-single bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block px-3 py-2 mb-4 placeholder-gray-600" placeholder="ป้อนชื่องาน/แผนก" style="width: 80%;"></select>
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="money">
            ยอดเงินของโครงการ <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="money" type="number" />
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="money_approve">
            ยอดเงินอนุมัติ <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="money_approve" type="number" />
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="money_use">
            ยอดเงินที่ใช้ <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="money_use" type="number" />
        </div>
        <div id="message" class="mt-2 text-red-600"></div>
        <div class="mt-2 text-center flex flex-row">
          <button id="btn-save" type="button" class="border p-2 text-white bg-blue-600 rounded-md">บันทึก</button>
          <button id="btn-cancel" type="button"
            class="border p-2 bg-slate-300 rounded-md ml-3">ยกเลิก</button>
        </div>
      </div>
      <!-- farea -->
    </div>
  </div>

</div>

<script>

$().ready(async () => {
  let is_add = null
  let data_dep = null // data people_dep
  let datas = null // data project
  let groupColumn = 1
  let people_dep_id = null
  let i = 0

  let cols = [
    {
      title: '#',
      width: '5%',
      render: function(data, type, row, meta) {
        if (row.people_dep_id === people_dep_id) {
          i++
        } 
        else {
          people_dep_id = row.people_dep_id
          i = 1
        }
        return `${i}`
      }
    },
    {
      data: "people_dep_name",
      visible: false,
    },
    {
      data: "people_dep_id",
      visible: false,
    },
    {
      data: 'karuphan',
      title: 'ครุภัณฑ์',
      width: '25%'
    },
    {
      title: 'ยอดเงินในแผน',
      width: '10%',
      render: function(data, type, row, meta) {
        return row.money.toLocaleString('en-US')
      }
    },
    {
      title: 'เงินอนุมัติ',
      width: '10%',
      render: function(data, type, row, meta) {
        return row.money_approve.toLocaleString('en-US')
      }
    },
    {
      title: 'ยอดใช้เงิน',
      width: '10%',
      render: function(data, type, row, meta) {
        return row.money_use.toLocaleString('en-US')
      }
    },
    {
      title: 'จัดการข้อมูล',
      width: '10%',
      render: function(data, type, row, meta) {
        return `<button class="btn-edit mr-4" type="button" data-id="${row.id}" data-is_open="${row.status}"><i class="fa-solid fa-edit text-green-600 cursor-pointer"></i></button><button class="btn-delete" type="button" data-id="${row.id}" data-title="${row.status}"><i class="fa-solid fa-trash text-red-600 cursor-pointer"></i></button>`
      }
    }
  ]

  let tbl = $("#iTable").DataTable({
    autoWidth: false,
    data: datas,
    columns: cols,
    order: [[0, 'asc']],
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
    columnDefs: [{ visible: true, targets: groupColumn }],
    order: [[groupColumn, 'asc']],
    drawCallback: function (settings) {
      var api = this.api();
      var rows = api.rows({ page: 'current' }).nodes();
      var last = null;
      api.column(groupColumn, { page: 'current' })
        .data()
        .each(function (group, i) {
          if (last !== group) {
            $(rows)
              .eq(i)
              .before(
                `<tr class="text-blue-600"><td colspan="6">${group}</td></tr>`
              );
            last = group;
          }
        });
    },
  }) //$("#iTable")

  $.getJSON("controllers/karuphan_controller.php?flag=get", await function(res) {
    if (res.success) {
      let checked = null
      datas = res["data"]
      tbl.rows().remove().draw()
      tbl.rows.add(datas).draw();

      //btn-edit
      $('#iTable tbody').on('click', '.btn-edit', async function() {
        let row = $(this).closest('tr')
        let data = tbl.row(row).data()
        let _id = data.id
        let _karuphan = data.karuphan
        let _money = data.money
        let _money_approve = data.money_approve
        let _money_use = data.money_use
        let _people_dep_id = data.people_dep_id

        // console.log(`${_id}, ${_karuphan}, ${_money}, ${_money_use}, ${_people_dep_id}`)
        controlForm(true)
        $("#id").val(_id)
        $("#karuphan").val(_karuphan)
        $("#money").val(_money)
        $("#money_approve").val(_money_approve)
        $("#money_use").val(_money_use)
        $.getJSON(`controllers/people_dep_controller.php?flag=getDepJob`, 
        await function(res) {
          if (res.success) {
            people_dep = res["data"]
            option = ``
            people_dep.forEach(p => {
              option += `<option value="${p.people_dep_id}">${p.people_dep_name}</option>`
            })
            $("#people_dep_list").append(option)
          }
          $("#people_dep_list").val(_people_dep_id)
        })
      }) // btn-edit

      //btn-delete
      $('#iTable tbody').on('click', '.btn-delete', async function() {
        let row = $(this).closest('tr')
        let data = tbl.row(row).data()
        let _id = data.id
        let _karuphan = data.karuphan
        $.confirm({
          title: `<span class="text-red-600"><i class="fa-solid fa-circle-question mr-2"></i> คำเตือน</span>`,
          content: `<div class="text-center text-sm"> ต้องการลบ "${_karuphan}" หรือไม่</div>`,
          useBootstrap: false,
          boxWidth: '40%',
          buttons: {
            'ใช่': async function() {
              $.post("controllers/karuphan_controller.php?flag=delete", {
                id: _id
              }, function(res) {
                if (res.success) {
                  $("#main").load(`pages/plan/karuphan.php`)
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
  })

  $('.js-example-basic-single').select2();
  
  const controlForm = (flag) => {
    if (flag) {
      $("#id").val("")
      $("#karuphan").val("")
      $("#money").val(0)
      $("#money_approve").val(0)
      $("#money_use").val(0)
      $("#tarea").addClass("hidden")
      $("#farea").removeClass("hidden")
    } else {
      $("#tarea").removeClass("hidden")
      $("#farea").addClass("hidden")
    }
  } //control form

  $("#btn-add").click(async function() {
    is_add = true
    controlForm(is_add)

    $.getJSON(`controllers/people_dep_controller.php?flag=getDepJob`, 
        await function(res) {
          if (res.success) {
            people_dep = res["data"]
            option = ``
            people_dep.forEach(p => {
              option += `<option value="${p.people_dep_id}">${p.people_dep_name}</option>`
            })
            $("#people_dep_list").append(option)
          }
        }
      )
  }) // #btn-add

  $("#btn-cancel").click(function() {
    is_add = false
    controlForm(is_add)
  }) //btnAddCancel

  $("#btn-save").click(async function() {
    let karuphan = $("#karuphan").val()
    let money = $("#money").val()
    let money_approve = $("#money_approve").val()
    let money_use = $("#money_use").val()
    let pd_id = await $("#people_dep_list").val()
    let status = $(`input[name='status']:checked`).val();
    let _data = is_add ? {
      id: null,
      karuphan: karuphan,
      money: money,
      money_approve: money_approve,
      money_use: money_use,
      pd_id: pd_id,
    } : {
      id: $("#id").val(),
      karuphan: karuphan,
      money: money,
      money_approve: money_approve,
      money_use: money_use,
      pd_id: pd_id,
    }
    $.post("controllers/karuphan_controller.php?flag=save", _data, function(res) {
      // console.log(res)
      if (res.success) {
        $("#main").load(`pages/plan/karuphan.php`)
      } else {
        $("#message").text("## โปรดตรวจสอบข้อมูล ##").show().fadeOut(3000)
      }
    }, "json")
    isAdd = false
  })
}) // ready

</script>