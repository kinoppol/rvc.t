<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">เอกสารประกอบการประเมินการปฏิบัติงาน</h2>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
    </div>
  </div>

</div>

<script>
  $().ready(async () => {
    let i = 0
    let datas = null // data project

    let cols = [{
        title: "#",
        width: '5%',
        render: function(data, type, row, meta) {
          return '#'
        }
      },
      {
        title: 'ภาคเรียน',
        data: "edu",
        width: '15%',
      },
      {
        title: 'หน่วยงาน',
        data: "people_dep_name",
        width: '15%',
      },
      {
        title: 'ชื่อ-สกุล',
        width: '20%',
        render: function(data, type, row, meta) {
          return `${row.people_name} ${row.people_surname}`
        }
      },
      {
        title: 'เอกสารประกอบ',
        data: "title",
        width: '30%',
        render: function(data, type, row, meta) {
          if (row.url === '-') {
            return `-`
          }
          return `<a href="${row.url}" target="_blank" class="text-blue-600 hover:underline">เอกสารประกอบ</a>`
        }
      }
    ]

    let tbl = $("#iTable").DataTable({
      autoWidth: true,
      data: datas,
      columns: cols,
      rowId: 'id',
      pageLength: 50,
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

    $.getJSON("controllers/people_item_controller.php?flag=get_employee_item_admin", await
      function(res) {
        if (res.success) {
          datas = res["data"]
          tbl.rows().remove().draw()
          tbl.rows.add(datas).draw();
        }
      })

  }) // ready
</script>