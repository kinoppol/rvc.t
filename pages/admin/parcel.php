<?php require_once('./auth.php') ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800 mb-3">พัสดุของงาน/แผนกวิชา</h2>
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
        title: '#/งปม.',
        width: '10%',
        render: function(data, type, row, meta) {
          let sum = meta.row + 1
          let id = sum.toString().padStart(2, '0')
          return `#${id} / ${row.budget}`
        }
      },
      {
        data: 'people_dep_name',
        title: 'งาน/แผนกวิชา',
        width: '20%'
      },
      {
        title: 'รายการ/หมายเลขพัสดุ ครุภัณฑ์',
        width: '40%',
        render: function(data, type, row, meta) {
          return `${row.parcel}<br>${row.parcel_number}`
        }
      },
      {
        title: 'ราคา/หน่วย',
        width: '10%',
        render: function (data, type, row, meta) {
          return `${row.price_unit}`.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",")
        }
      },
      {
        title: 'รวมยอด',
        width: '10%',
        render: function (data, type, row, meta) {
          return `${row.price_sum}`.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",")
        }
      },
      {
        title: 'แหล่งเงิน',
        width: '10%',
        render: function (data, type, row, meta) {
          return `${row.money_type}`
        }
      },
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
        emptyTable: "## หมดรายการข้อมูล ##",
      }
    }) //$("#iTable")
           
    $.getJSON(`controllers/parcel_controller.php?flag=getDept`, 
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