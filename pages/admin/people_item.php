<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">รายการเอกสาร</h2>
      <hr
        class="my-6 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />

      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
    </div>
  </div>

</div>

<script>
  $().ready(async function() {
    let datas = null // data from DB
    let item_id = <?php echo (int)($_GET["item_id"] ?? 0) ?>;
    let site = <?php echo (int)($_GET["site"] ?? 0) ?>;
    let people_dep_id = null
    let groupColumn = 0
    let i = 0

    let cols = [
      {
        data: 'people_dep_name',
        visible: false,
      },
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
        data: 'id',
        visible: false,
      },
      {
        title: 'หัวข้อ',
        width: '20%',
        render: function(data, type, row, meta) {
          return `${row.item}`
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
      {
        title: 'ตรวจสอบ/ยกเลิก',
        width: '15%',
        render: function(data, type, row, meta) {
          if (row.step == 1)
            return `<button class="btn-checked" type="button" data-id="${row.id}" title="ยืนยันการตรวจ"><i class="fa-solid fa-arrows-rotate fa-2x text-green-600 cursor-pointer font-extrabold"></i></button>`
          else
            return `<button class="btn-down" type="button" data-id="${row.id}" title="ยกเลิกการตรวจ"><i class="fa-solid fa-arrows-rotate fa-2x text-orange-600 cursor-pointer font-extrabold"></i></button>`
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

    let url = ``
    if (site != 3) 
      url = `controllers/people_item_controller.php?flag=get_personnel_item_admin`;
    else
      url = `controllers/people_item_controller.php?flag=get_employee_item_admin`;
    
    $.getJSON(url, {item_id: item_id}, 
      await function(res) {
      if (res.success) {
        datas = res["data"]
        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}
        
        //btn-checked
        $('#iTable tbody').on('click', '.btn-checked', function() {
          let _id = $(this).data("id")
          $.post("controllers/people_item_controller.php?flag=ch_stepUp", {
            id: _id
          }, function(res) {
            if (res.success) {
              $("#main").load(`pages/admin/people_item.php?item_id=${item_id}&site=${site}`)
            }
          }, "json")  
        }) 
        //btn-checked

        //btn-down
        $('#iTable tbody').on('click', '.btn-down', function() {
          let _id = $(this).data("id")
          $.post("controllers/people_item_controller.php?flag=ch_stepDown", {
            id: _id
          }, function(res) {
            if (res.success) {
              $("#main").load(`pages/admin/people_item.php?item_id=${item_id}&site=${site}`)
            } else {
              console.log(`Error on change status id = ${_id}`);
            }
          }, "json")  
        }) 
        //btn-down
      }
    }) // $.getJSON
  }) //.ready
</script>