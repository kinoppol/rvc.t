<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">ครุภัณฑ์ของงาน/แผนก</h2>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
    </div>
  </div>

</div>

<script>

$().ready(async () => {
  let datas = null // data project
  let people_dep_id = <?php echo (int)($_GET["people_dept_id"] ?? 0) ?>;

  let cols = [
    {
      title: '# / ปี งปม.',
      width: '5%',
      render: function(data, type, row, meta) {
        let sum = meta.row + 1
        let id = sum.toString().padStart(2, '0')
        return `#${id} / ${row.budget}`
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
    }
  }) //$("#iTable")

  $.getJSON("controllers/karuphan_controller.php?flag=get_dept", {people_dep_id: people_dep_id}, await function(res) {
    if (res.success) {
      datas = res["data"]
      tbl.rows().remove().draw()
      tbl.rows.add(datas).draw();
    }
  })

}) // ready

</script>