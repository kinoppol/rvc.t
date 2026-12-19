<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">รายงานผลการพัฒนางานตามข้อตกลง</h2>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
    </div>
  </div>

</div>

<script>
  $().ready(async () => {
    let i = 0
    let datas = null // data project
    let groupColumn = 1
    let people_dep_id = null

    let cols = [{
        title: "#",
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
        data: "people_dep_name",
        visible: false
      },
      {
        title: 'ชื่อ-สกุล',
        width: '20%',
        render: function(data, type, row, meta) {
          return `${row.people_name}`
        }
      },
      {
        title: 'เอกสารข้อตกลง PA1',
        width: '20%',
        render: function(data, type, row, meta) {
          if (row.url7 === '-') {
            return `-`
          }
          return `<a href="${row.url7}" target="_blank" class="text-blue-600 hover:underline">ข้อตกลง PA1</a>`
        }
      },
      {
        title: 'เอกสารรายงานผลการพัฒนางานตามข้อตกลง',
        data: "title",
        width: '30%',
        render: function(data, type, row, meta) {
          if (row.url22 === '-') {
            return `-`
          }
          return `<a href="${row.url22}" target="_blank" class="text-blue-600 hover:underline">เอกสารรายงานผลฯ</a>`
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
                  `<tr class="text-blue-600"><td colspan="4">${group}</td></tr>`
                );
              last = group;
            }
          });
      },
    }) //$("#iTable")

    $.getJSON("controllers/people_item_controller.php?flag=get_pa", await
      function(res) {
        if (res.success) {
          datas = res["data"]
          people_dep_id = datas[0].people_dep_id
          tbl.rows().remove().draw()
          tbl.rows.add(datas).draw();
        }
      })

  }) // ready
</script>