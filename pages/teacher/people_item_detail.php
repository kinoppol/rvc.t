<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">รายการเอกสาร</h2>

      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>

    </div>
  </div>

</div>

<script>
  $().ready(async () => {
    let datas = null // data from DB
    let _item_id = <?php echo (int)($_POST["item_id"] ?? 0) ?>;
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
        data: 'title',
        title: 'รายการเอกสาร',
        width: '35%',
        render: function(data, type, row, meta) {
          let dt = new Date(row.dt).toLocaleString('th-TH', {
            dateStyle: 'short'
          })
          return `<p class="text-xs"><a href="${row.url}" target="_blank" class="text-blue-500 hover:text-blue-700">${row.title}</a><br>[วันส่ง: ${row.dt}]</p>`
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
      filter: false,
      sort: true,
      language: {
        search: "ค้นข้อมูล",
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "ทั้งหมด _TOTAL_ รายการ",
        infoEmpty: "",
        emptyTable: "## หมดรายการข้อมูล ##"
      },
    }) //$("#iTable")

    $.getJSON(`controllers/people_item_controller.php?flag=get_item_personnel`, {
        item_id: _item_id
      }, await
      function(res) {
        if (res.success) {
          datas = res["data"]
          tbl.rows.add(datas); // Add new data
          tbl.columns.adjust().draw(); // Redraw the DataTable{}
        }
      }) //$.getJSON
  }) //$().ready()
</script>