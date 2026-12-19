<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">เอกสารเผยแพร่</h2>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
    </div>
  </div>

</div>

<script>
  $().ready(async () => {
    let datas = null // data from DB
    let isAdd = false
    let cols = [
      {
        data: 'id',
        visible: false,
      },
      {
        title: 'ชื่อเอกสาร/วันเผยแพร่',
        width: '20%',
        render: function(data, type, row, meta) {
          if (row.url.length == 0)
            return `${row.title}<br>[${row.dt}]`
          else
          return `<a href="${row.url}" target="_blank" class="text-blue-600 cursor-pointer">${row.title}</a><br>[${row.dt}]`
        }
      },
      {
        title: 'งาน',
        width: '20%',
        render: function(data, type, row, meta) {
          return `${row.people_dep_name}`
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
        infoFiltered: ' - จากทั้งหมด _MAX_ รายการ',
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "ทั้งหมด _TOTAL_ รายการ",
        infoEmpty: "",
        emptyTable: "## หมดรายการข้อมูล ##",
      },
    }) //$("#iTable")

    $.getJSON(`controllers/doc_controller.php?flag=get`, {id: null, people_dep_id: null}, await
    function(res) {
      if (res.success) {
        datas = res["data"]
        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}
      }
    }) //$.getJSON
  }) //$().ready()
</script>
