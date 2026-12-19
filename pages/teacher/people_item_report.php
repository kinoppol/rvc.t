<?php require_once("./auth.php") ?>
<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">ส่งเอกสารที่วิทยาลัยฯ กำหนด (ทั้งหมด)</h2>
      <div id="tbl_area">
        <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
      </div>
    </div>
  </div>

</div>

<script>
  $().ready(async function() {

    let datas = null
    let groupColumn = 0
    let edu_id = "<?php echo $_SESSION["sess_edu_id"] ?>"
    let sess_edu = "<?php echo $_SESSION["sess_edu"] ?>"

    let cols = [{
        data: 'edu',
        visible: false,
      },
      {
        title: 'ปีการศึกษา',
        width: '10%',
        render: function(data, type, row, meta) {
          if (row.edu)
            return `<span class="ml-4">${row.edu}</span>`
          else
            return `<span class="ml-4 text-red-600">-</span>`
        }
      },
      {
        title: 'งาน/เรื่องเอกสาร',
        data: 'i_item',
        width: '50%'
      },
      {
        title: 'วันเวลาส่ง',
        width: '20%',
        render: function(data, type, row, meta) {
          let dt = new Date(row.dt).toLocaleString('th-TH', {
            dateStyle: 'short'
          })
          return `<p class="text-green-600">${dt}</p>`
        }
      },
      {
        title: 'รายละเอียด',
        width: '20%',
        render: function(data, type, row, meta) {
          return `<button class="item-detail border py-2 px-4 rounded-2xl cursor-pointer hover:text-red-600" data-item-id="${row.item_id}" data-title="${row.item}">รายละเอียด</button>`
        }
      }
    ]

    let tbl = $("#iTable").DataTable({
      autoWidth: false,
      data: datas,
      columns: cols,
      order: [
        [1, 'asc']
      ],
      rowGroup: {
        dataSrc: ["item", "people_dep_name"]
      },
      rowId: 'id',
      paging: false,
      pageLength: 50,
      fixedHeader: true,
      info: true,
      filter: true,
      sort: true,
      language: {
        search: "ค้นข้อมูล",
        lengthMenu: "แสดง _MENU_ รายการ",
        info: "ทั้งหมด _TOTAL_ รายการ",
        infoEmpty: "",
        emptyTable: "## หมดรายการข้อมูล ##",
        // zeroRecords: "## ไม่พบรายการข้อมูล ##"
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
                  `<tr class="text-blue-600"><td colspan="5">${group}</td></tr>`
                );
              last = group;
            }
          });
      },
    }) //$("#iTable")

    await $.getJSON(`controllers/people_item_controller.php?flag=get_item_personnel_report`, function(res) {
      if (res.success) {
        tbl.rows().remove().draw();
        datas = res["data"]
        tbl.rows.add(datas) // Add new data

        tbl.search(sess_edu).draw();
        tbl.columns.adjust().draw(); // Redraw the DataTable{}
        // console.log(tbl.rows(0).column(0).data()[0])
      }

      tbl.on('click', '.item-detail', function() {
        let item_id = $(this).data("item-id")
        $.ajax({
          cache: false,
          method: "POST",
          url: `pages/teacher/people_item_detail.php`,
          data: {
            item_id: item_id,
          },
          success: function(res) {
            $("#main").html(res)
          }
        })
      })
    });

  }) //$().ready()
</script>