<?php require_once('./auth.php') ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800 mb-3">โครงการประจำงาน/แผนกวิชา</h2>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>

    </div>
  </div>
</div>

<script>
  $().ready(async function() {
    let datas = null // data from DB
    let people_dep_id = <?php echo (int)($_GET["people_dept_id"] ?? 0) ?>;

    let cols = [
      {
        title: 'รายการที่/งปม.',
        width: '20%',
        render: function(data, type, row, meta) {
          id = meta.row + 1
          return `#${id} / ${row.budget}<br>[${row.people_dep_name}]`
        }
      },
      {
        title: 'รายการ',
        width: '30%',
        render: function(data, type, row, meta) {
          return `${row.plan}`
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
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "ทั้งหมด _TOTAL_ รายการ",
        infoEmpty: "",
        emptyTable: "## หมดรายการข้อมูล ##"
      },
      paginate: {
        first: "หน้าแรก",
        last: "หน้าสุดท้าย",
        next: "หน้าต่อไป",
        previous: "หน้าก่อนหน้า"
      },
    }) //$("#iTable")
           
    $.getJSON(`controllers/plan_controller.php?flag=getDept`, 
    {people_dep_id: people_dep_id}, 
    function(res) {
      if (res.success) {
        datas = res["data"]
        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}
      }
    })
  })
</script>