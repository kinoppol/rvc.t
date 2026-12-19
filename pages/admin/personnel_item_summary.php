<?php require_once("./auth.php") ?>

<style>
  /* .select2-selection__rendered {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 12px;
  } */
</style>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">

      <div>
        <h2 class="text-center text-slate-800">สรุปการส่งเอกสารรายแผนก</h2>
        <div class="my-3 w-full">
          <div id="div_personnel_list"></div>
        </div>
        <hr class="my-6 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />

        <div id="nodata" class="text-center text-slate-500 hidden mb-3">-- หมดรายการข้อมูล --</div>

        <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
      </div>
    </div>
  </div>

  <script>
    $().ready(async function() {

      let datas = null // data from DB
      let people_dep_id = <?php echo (int)($_GET["people_dep_id"] ?? 0) ?>;
      let groupColumn = 0
      let i = 0

      let cols = [
        {
          data: 'item',
          visible: false,
        },
        {
          data: 'item_id',
          visible: false,
        },
        {
          title: '#',
          width: '5%',
          render: function(data, type, row, meta) {
            if (row.people_dep_id === people_dep_id) {
              i++
            } else {
              people_dep_id = row.people_dep_id
              i = 1
            }
            return `${i}`
          }
        },
        {
          title: 'ชื่อ-สกุล',
          width: '20%',
          render: function(data, type, row, meta) {
            return `${row.people_name} ${row.people_surname}`
          }
        },
        {
          title: 'ขื่อเอกสาร/วันที่ส่ง',
          width: '25%',
          render: function(data, type, row, meta) {
            return `<a href="${row.url}" target="_blank" class="text-blue-500 hover:text-blue-800">${row.title}</a><br>[${row.dt}]`
          }
        },
        {
          data: 'status',
          title: 'สถานะการส่ง',
          width: '15%',
          render: function(data, type, row, meta) {
            if (row.step == 1)
              return '<p class="text-xs"><i class="fa-solid fa-circle-xmark fa-2x text-orange-600"></i> <br>รองานฯ ตรวจสอบ</p>'
            else
              return '<p class="text-xs"><i class="fa-solid fa-circle-check fa-2x text-green-600"></i> <br>งานฯ ตรวจสอบเรียบร้อย</p>'
          }
        },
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
        },
        columnDefs: [{
          visible: true,
          targets: groupColumn
        }],
        order: [
          [groupColumn, 'asc']
        ],
        drawCallback: function(settings) {
          var api = this.api();
          var rows = api.rows({
            page: 'current'
          }).nodes();
          var last = null;
          api.column(groupColumn, {
              page: 'current'
            })
            .data()
            .each(function(group, i) {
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

      $.get(`controllers/people_dep_controller.php?flag=getDept`, await
        function(res) {
          if (res.success) {
            depts = res["data"]
            $('#div_personnel_list').removeClass('hidden');
            $("#div_personnel_list").empty(); // clear list
            // console.log(depts);
            depts.forEach((dept) => {
              if (dept.people_dep_id == 218 || dept.people_dep_id == 219 || dept.people_dep_id == 220 || dept.people_dep_id == 221) return; // ข้าม

              let chk = `<div class="inline-block mr-3 mb-2">
                      <input type="radio" name="rad_dept" value="${dept.people_dep_id}" class="mr-1">
                      <label for="rad_dept">${dept.people_dep_name}</label>
                    </div>`;
              $("#div_personnel_list").append(chk);
            });
          }
        }, "json")

      // event onchange #rad_dept
      $(document).on('change', 'input[name="rad_dept"]', async function() {
        people_dep_id = $(this).val();
        $.get(`controllers/people_item_controller.php?flag=get_personnel_item_per_dept_admin`, {
            people_dep_id: people_dep_id
          },
          await
          function(res) {
            if (res.success) {
              datas = res["data"]
              tbl.clear(); // Clear old data
              i = 0
              tbl.rows.add(datas); // Add new data
              tbl.columns.adjust().draw(); // Redraw the DataTable{}
              //   $('#nodata').addClass('hidden');
              //   $('#iTable').removeClass('hidden');
              // } else {
              //   $('#nodata').removeClass('hidden');
              //   $('#iTable').addClass('hidden');
            }
          }, "json")
      });
    }) //ready
  </script>