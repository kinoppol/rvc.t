<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">พัสดุ/ครุภัณฑ์</h2>
      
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
          <label class="block text-grey-darker text-sm mb-2" for="budget">
            ปีงบประมาณ <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <select id="budget" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block px-3 py-2 mb-4 placeholder-gray-600" placeholder="ป้อนปีงบประมาณ เช่น 2567" style="width: 80%;">
            <option value="2568">2568</option>
            <option value="2567">2567</option>
            <option value="2566">2566</option>
            <option value="2565">2565</option>
          </select>
        </div>

        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="parcel_number">
            หมายเลขครุภัณฑ์ <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <input
                class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 mb-4 text-sm placeholder-gray-600 invalid:border-red-500"
                placeholder="หมายเลขครุภัณฑ์ เช่น 6145-012-0001-672-001" type="text" id="parcel_number" />
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="parcel">
            ครุภัณฑ์ <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <textarea class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 text-sm placeholder-gray-600 invalid:border-red-500" id="parcel" placeholder="ป้อนครุภัณฑ์" rows="3"></textarea>
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="detail">
            รายละเอียด <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <textarea class="w-full bg-transparent text-gray-600 rounded-md border border-gray-300 px-3 py-2 text-sm placeholder-gray-600 invalid:border-red-500" id="detail" placeholder="ป้อนรายละเอียด" rows="3"></textarea>
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="price_unit">
            ราคาต่อหน่วย <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="price_unit" type="number" />
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="price_sum">
            ราคารวม <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="price_sum" type="number" />
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="money_type">
            ประเภทเงิน <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <div class="ml-3">
            <input type="radio" name="money_type" value="1" checked="checked"> เงินงบประมาณ 
            <input type="radio" name="money_type" value="2"> เงินรายได้
            <input type="radio" name="money_type" value="3"> เงินอุดหนุน 
            <input type="radio" name="money_type" value="4"> เงินอื่น ๆ 
          </div>
        </div>
        <div class="mb-4">
          <label class="block text-grey-darker text-sm mb-2" for="people_dep_list">
            งาน/แผนก <span class="text-red-600"> * (จำเป็น)</span>
          </label>
          <select id="people_dep_list" class="js-example-basic-single bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block px-3 py-2 mb-4 placeholder-gray-600" placeholder="ป้อนชื่องาน/แผนก" style="width: 80%;"></select>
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
      title: '# / งปม.',
      width: '15%',
      render: function(data, type, row, meta) {
        if (row.people_dep_id === people_dep_id) {
          i++
        } 
        else {
          people_dep_id = row.people_dep_id
          i = 1
        }
        let _i = i.toString().padStart(2, '0')
        return `#${_i} / ${row.budget}`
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
      title: 'พัสดุ/หมายเลขครุภัณฑ์',
      width: '25%',
      render: function(data, type, row, meta) {
        return `${row.parcel}<br>${row.parcel_number}`
      }
    },
    {
      title: 'งปม.ที่ใช้',
      width: '20%',
      render: function(data, type, row, meta) {
        return row.money_type
      }
    },
    {
      title: 'ราคาต่อหน่วย',
      width: '15%',
      render: function(data, type, row, meta) {
        return row.price_unit.toLocaleString('en-US')
      }
    },
    {
      title: 'ราคารวม',
      width: '15%',
      render: function(data, type, row, meta) {
        return row.price_sum.toLocaleString('en-US')
      }
    },
    {
      title: 'จัดการข้อมูล',
      width: '20%',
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

  $.getJSON("controllers/parcel_controller.php?flag=getAdmin", await function(res) {
    if (res.success) {
      let checked = null
      datas = res["data"]
      tbl.rows().remove().draw()
      tbl.rows.add(datas).draw();

      //btn-edit
      $('#iTable tbody').on('click', '.btn-edit', async function() {
        let row = $(this).closest('tr')
        let data = tbl.row(row).data()
        let _id = data.parcel_id
        let _parcel_number = data.parcel_number
        let _budget = data.budget
        let _parcel = data.parcel
        let _detail = data.detail
        let _price_unit = data.price_unit
        let _price_sum = data.price_sum
        let _money_type = data.money_type_id
        let _people_dep_id = data.people_dep_id
        // console.log(`${_id}, ${_karuphan}, ${_money}, ${_money_use}, ${_people_dep_id}`)
        controlForm(true)
        $("#id").val(_id)
        $("#budget").val(_budget)
        $("#parcel_number").val(_parcel_number)
        $("#parcel").val(_parcel)
        $("#detail").val(_detail)
        $("#price_unit").val(_price_unit)
        $("#price_sum").val(_price_sum)
        // $("#money_type").val(_money_type)
        // $("input:radio[name=money_type]").val(_money_type);
        $("input:radio[name=money_type][value=" + _money_type + "]").prop('checked', true)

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
        let _id = data.parcel_id
        let _parcel = data.parcel
        $.confirm({
          title: `<span class="text-red-600"><i class="fa-solid fa-circle-question mr-2"></i> คำเตือน</span>`,
          content: `<div class="text-center text-sm"> ต้องการลบ "${_parcel}" หรือไม่</div>`,
          useBootstrap: false,
          boxWidth: '40%',
          buttons: {
            'ใช่': async function() {
              $.post("controllers/parcel_controller.php?flag=delete", {
                id: _id
              }, function(res) {
                if (res.success) {
                  $("#main").load(`pages/parcel/parcel.php`)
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
      $("#parcel_number").val("")
      $("#parcel").val("")
      $("#detail").val("")
      $("#price_unit").val("")
      $("#price_sum").val("")
      $("#money_type").val(1)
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
    let _budget = $("#budget").val()
    let _parcel_number = $("#parcel_number").val()
    let _parcel = $("#parcel").val()
    let _detail = $("#detail").val()
    let _price_unit = $("#price_unit").val()
    let _price_sum = $("#price_sum").val()
    let _money_type_id = $(`input[name='money_type']:checked`).val();
    let _pd_id = await $("#people_dep_list").val()

    if (_budget.length == 0 || _parcel_number.length == 0 || _parcel.length == 0 || _detail.length == 0 || _price_unit.length == 0 || _price_sum.length == 0) {
      $("#message").text("## โปรดกรอกข้อมูลให้ครบถ้วน ##").show().fadeOut(3000)
    }
    else {
      let _data = is_add ? {
        budget: _budget,
        parcel_number: _parcel_number,
        parcel: _parcel,
        detail: _detail,
        price_unit: _price_unit,
        price_sum: _price_sum,
        money_type_id: _money_type_id,
        pd_id: _pd_id,
      } : {
        id: $("#id").val(),
        budget: _budget,
        parcel_number: _parcel_number,
        parcel: _parcel,
        detail: _detail,
        price_unit: _price_unit,
        price_sum: _price_sum,
        money_type_id: _money_type_id,
        pd_id: _pd_id,
      }
      $.post("controllers/parcel_controller.php?flag=save", _data, function(res) {
        // console.log(res)
        if (res.success) {
          $("#main").load(`pages/parcel/parcel.php`)
        } else {
          $("#message").text("## โปรดตรวจสอบข้อมูล ##").show().fadeOut(3000)
        }
      }, "json")
      isAdd = false
    } 
  })
}) // ready

</script>