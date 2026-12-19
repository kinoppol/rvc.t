<?php require_once('./auth.php') ?>

<div class="flex flex-col justify-center">
  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      
      <h2 class="text-center text-slate-800 mb-3">รักษาการในตำแหน่งชั่วคราว</h2>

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
            <div>
              <input type="hidden" id="id" />
            </div>
            <div class="my-3">
              <label for="people_dep_id" class="my-2">เลือกตำแหน่งรักษาการ</label><br>
              <select name="people_dep_id" id="people_dep_id" class="border rounded-md p-2">
                <option value="1">ผู้อำนวยการสถานศึกษา</option>
                <option value="2">รองผู้อำนวยการฯ ฝ่ายวิชาการ</option>
                <option value="3">รองผู้อำนวยการฯ ฝ่ายแผนงานและความร่วมมือ</option>
                <option value="4">รองผู้อำนวยการฯ ฝ่ายบริหารทรัพยากร</option>
                <option value="5">รองผู้อำนวยการฯ ฝ่ายพัฒนากิจการนักเรียนนักศึกษา</option>
              </select>
            </div>

            <div class="mt-5">
              <select id="personnel_list" class="js-example-basic-single bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block px-3 py-2 mb-4 placeholder-gray-600" placeholder="ป้อนชื่อบุคลากร" style="width: 80%;"></select>
            </div>

            <div class="my-3">
              <label for="startdate" class="mr-2">ตั้งแต่</label><input type="date" id="startdate" class="border p-2 m-4 rounded-md">
              <label for="enddate" class="mr-2">ถึง</label><input type="date" id="enddate" class="border p-2 m-4 rounded-md">
            </div>

            <div class="my-3">
              <label for="detail" class="mr-2">หมายเหตุ</label><br>
              <textarea id="detail" rows="5" class="border p-2 rounded-md w-full"></textarea>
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
  $().ready(async function() {
    let datas = null // data from DB
    let isAdd = false

    $('.js-example-basic-single').select2();

    const controlForm = (flag) => {
      if (flag) {
        $("#id").val("")
        $("#detail").val("")
        $("#btnAdd").addClass("hidden")
        $("#formArea").removeClass("hidden")
        $("#iTable").addClass("hidden")
      } else {
        $("#btnAdd").removeClass("hidden")
        $("#formArea").addClass("hidden")
        $("#iTable").removeClass("hidden")
      }
    } //control form

    let cols = [
      {
        data: 'startdate',
        visible: false,
      },
      {
        data: 'enddate',
        visible: false,
      },
      {
        data: 'id',
        visible: false,
      },
      {
        title: '#',
        width: '5%',
        render: function(data, type, row, meta) {
          let sum = meta.row + 1
          let id = sum.toString().padStart(2, '0')
          return `#${id}`
        }
      },
      {
        title: 'ตำแหน่ง',
        width: '20%',
        render: function(data, type, row, meta) {
          if (row.people_dep_id == 1)
            return `${row.people_dep_name}`
          else
            return `รองฯ ${row.people_dep_name}`
        }
      },
      {
        title: 'ชื่อผู้รักษาการณ์',
        width: '15%',
        render: function(data, type, row, meta) {
          return `${row.people_name} ${row.people_surname}`
        }
      },
      {
        data: 'startdate',
        title: 'ระหว่าง',
        width: '15%',
        render: function (data, type, row, meta) {
          let startdate = new Date(row.startdate).toLocaleString('th-TH', {dateStyle: 'short'})
          let enddate = new Date(row.enddate).toLocaleString('th-TH', {dateStyle: 'short'})
          return `${startdate} ถึง ${enddate}`
        }
      },
      {
        title: 'รายละเอียด',
        width: '10%',
        render: function (data, type, row, meta) {
          return `<span title='${row.detail}' class="cursor-pointer">รายละเอียด</span>`
        }
      },
      {
        title: 'จัดการข้อมูล',
        width: '25%',
        render: function(data, type, row, meta) {
          return `<button class="btn-delete mr-3" type="button" data-id="${row.id}"><i class="fa-solid fa-trash-can text-red-600 cursor-pointer"></i></button>`
        }
      }
    ]
    
    let tbl = $("#iTable").DataTable({
      autoWidth: false,
      data: datas,
      columns: cols,
      order: [[0, 'desc']],
      pageLength: 25,
      paging: true,
      info: true,
      filter: true,
      sort: true,
      language: {
        search: "ค้นข้อมูล",
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "ทั้งหมด _TOTAL_ รายการ",
        infoEmpty: "",
        emptyTable: "## หมดรายการข้อมูล ##"
      }
    }) //$("#iTable")

    await $.getJSON(`controllers/acting_controller.php?flag=get`, (res) => {
      if (res.success) {
        datas = res["data"]
        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}
      }
    })

    $('#btnAdd').click(async function() {
      controlForm(true)
      isAdd = true

      $.getJSON(`controllers/people_controller.php?flag=get_people`, 
        await function(res) {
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
      let _id = $("#id").val()
      let people_id = await $("#personnel_list").val()
      let people_dep_id = $("#people_dep_id").val()
      let startdate = $('#startdate').val()
      let enddate = $('#enddate').val()
      let detail = $("#detail").val()

      // alert(`${_id}, ${people_id}, ${people_dep_id}, ${startdate}, ${enddate}, ${detail}`)
      // return

      let _data = _id.length == 0 ? { people_id: people_id, people_dep_id: people_dep_id, startdate: startdate, enddate: enddate, detail: detail } : { id: _id, people_id: people_id, people_dep_id: people_dep_id, startdate: startdate, enddate: enddate, detail: detail }
      $.post("controllers/acting_controller.php?flag=save", _data, function(res) {
        if (res.success) {
          $("#main").load(`pages/personnel/acting.php`)
        } else {
          $("#message").text("## โปรดตรวจสอบข้อมูล ##").show().fadeOut(
            3000)
        }
      }, "json")
      isAdd = false
    })

    $(".btn-delete").click(function() {
      let _id = $(this).data("id")
      $.confirm({
        title: `<span class="text-red-600"><i class="fa-solid fa-circle-question ml-3"></i> ยืนยัน</span>`,
        content: `<div class="text-center text-sm">ต้องการลบข้อมูลหรือไม่</div>`,
        useBootstrap: false,
        boxWidth: '40%',
        buttons: {
          'ใช่': async function() {
            $.post("controllers/acting_controller.php?flag=delete", {
              id: _id
            }, function(res) {
              if (res.success) {
                $("#main").load(`pages/personnel/acting.php`)
              } else {
                console.log(`Error on delete id = ${_id}`);
              }
            }, "json")
          },
          'ปิดหน้าต่าง': async function() {},
        }
      })
    }) // btn-delete

  })
</script>