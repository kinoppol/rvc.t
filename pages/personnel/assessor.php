<?php require_once('./auth.php') ?>

<div class="flex flex-col justify-center">
  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">

      <h2 class="text-center text-slate-800 mb-3">ผู้ประเมิน</h2>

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
              <label for="pwd" class="mr-2">รหัสผ่าน</label><br>
              <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="pwd" type="text" readoly />
            </div>

            <div class="my-3">
              <label for="assessor" class="mr-2">ชื่อกลุ่มผู้ประเมิน</label><br>
              <input class="shadow appearance-none border rounded w-full py-2 px-3 text-grey-darker" id="assessor" type="text" placeholder="ขื่อกลุ่ม เช่น ผู้ประเมินกลุ่ม 1, ผู้ประเมินกลุ่ม 2, Admin" />
            </div>

            <div class="my-3">
              <label for="assessor_type" class="my-2">เลือกประเภทผู้ประเมิน</label><br>
              <select name="assessor_type" id="assessor_type" class="border rounded-md p-2">
                <option value="0">Admin</option>
                <option value="1">ผู้ประเมินแบบระบุกลุ่ม</option>
                <option value="2">ผู้ประเมินปฏิบัติงานเจ้าหน้าที่</option>
              </select>
            </div>


            <div class="my-5 hidden" id="div_personnel_list">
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
    let depts = null

    await $.getJSON(`controllers/people_dep_controller.php?flag=getDept`, async (res) => {
      if (res.success) {
        depts = await res.data
      }
    })

    // event onchange assessor_type
    $(document).on('change', '#assessor_type', function() {
      if ($(this).val() == '1') {
        $('#div_personnel_list').removeClass('hidden');
        $("#div_personnel_list").empty(); // clear list
        // console.log(depts);
        depts.forEach((dept) => {
          let chk = `<div class="inline-block mr-3 mb-2">
                      <input type="checkbox" name="chk_names" value="${dept.people_dep_id}" class="mr-1">
                      <label for="chk_names">${dept.people_dep_name}</label>
                    </div>`;
          $("#div_personnel_list").append(chk);
        });
      } else {
        $('#div_personnel_list').addClass('hidden');
      }
    });

    const controlForm = (flag) => {
      if (flag) {
        $("#btnAdd").addClass("hidden")
        $("#formArea").removeClass("hidden")
        $("#iTable").addClass("hidden")
      } else {
        $("#btnAdd").removeClass("hidden")
        $("#formArea").addClass("hidden")
        $("#iTable").removeClass("hidden")
      }
    } //control form

    let cols = [{
        data: 'id',
        visible: false,
      },
      {
        title: '#',
        width: '5%',
        render: function(data, type, row, meta) {
          let sum = meta.row + 1
          let id = sum.toString().padStart(2, '0')
          return `${id}`
        }
      },
      {
        title: 'งปม.',
        width: '10%',
        data: 'budget'
      },
      {
        title: 'ชื่อกลุ่มผู้ประเมิน',
        width: '20%',
        data: 'assessor'
      },
      {
        title: 'รหัสผ่าน',
        width: '10%',
        data: 'pwd'
      },
      {
        title: 'ประเภทผู้ประเมิน',
        width: '20%',
        render: function(data, type, row, meta) {
          if (row.assessor_type == 0) return 'ผู้ประเมิน PA แบบ Admin'
          else if (row.assessor_type == 1) return 'ผู้ประเมิน PA แบบระบุกลุ่ม'
          else if (row.assessor_type == 2) return 'ผู้ประเมินปฏิบัติงานเจ้าหน้าที่'
          else if (row.assessor_type == 3) return 'ผู้ประเมินปฏิบัติงานหัวหน้าแผนก'
        }
      },
      {
        title: 'กลุ่มเป้าหมาย',
        width: '20%',
        render: function(data, type, row, meta) {
          if (row.assessor_type == 0) {
            return '-'
          } else {
            // return row.people_dep_id;
            if (row.people_dep_id == null || row.people_dep_id.length == 0) {
              return '## ไม่ระบุกลุ่ม ##'
            } else {
              let dept_names = ``
              let dept_ids = `${row.people_dep_id}`

              if (dept_ids.includes(',')) {
                dept_ids = dept_ids.split(",")
                dept_ids.forEach((id) => {
                  if (row.people_dep_id.includes(id)) {
                    dept_names += `<li>` + depts.find(dept => dept.people_dep_id == id).people_dep_name + `</li>`;
                  }
                });
              }
              else 
                dept_names = `<li>` + depts.find(dept => dept.people_dep_id == dept_ids).people_dep_name + `</li>`;

              return `${dept_names}`
            }
          }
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
      order: [
        [0, 'desc']
      ],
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

    await $.getJSON(`controllers/assessor_controller.php?flag=get`, (res) => {
      if (res.success) {
        datas = res["data"]
        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}
      }
    })

    $('#btnAdd').click(async function() {
      isAdd = true
      let randomPwd = Math.floor(100000 + Math.random() * 900000);
      $("#pwd").val(randomPwd)
      controlForm(isAdd)
    }) //btn-add

    $(".btnCancel").click(function() {
      isAdd = false
      controlForm(isAdd)
    }) //btnAddCancel

    $("#btnSave").click(async function() {
      let _id = $("#id").val()
      let assessor = $("#assessor").val().trim()
      let assessor_type = $("#assessor_type").val()
      $('input[name="chk_names"]:checked').val();
      let people_dep_id = $('input[name="chk_names"]:checked').map(function() {
        return this.value;
      }).get().join(",");
      let pwd = $("#pwd").val()

      let _data = _id.length == 0 ? {
        assessor: assessor,
        pwd: pwd,
        assessor_type: assessor_type,
        people_dep_id: people_dep_id,
      } : {
        id: _id,
        assessor: assessor,
        pwd: pwd,
        assessor_type: assessor_type,
        people_dep_id: people_dep_id,
      }
      $.post("controllers/assessor_controller.php?flag=save", _data, function(res) {
        if (res.success) {
          $("#main").load(`pages/personnel/assessor.php`)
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
            $.post("controllers/assessor_controller.php?flag=delete", {
              id: _id
            }, function(res) {
              if (res.success) {
                $("#main").load(`pages/personnel/assessor.php`)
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