<?php require_once('./auth.php') ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">จัดการพัสดุประจำงาน/แผนกวิชา</h2>
      <table id="iTable" class="stripe row-border mx-auto w-full text-slate-500 mb-3 text-xs"></table>
    </div>
  </div>
</div>

<script>
  $().ready(async function() {
    let datas = null // data from DB

    let people_dep_id
    let groupColumn = 1
    let i = 0

    let cols = [
      {
        title: 'ลำดับ/งปม',
        width: '10%',
        render: function(data, type, row, meta) {
          // let sum = meta.row + 1
          // let id = sum.toString().padStart(5, '0')
          // return `#${id}<br>(${row.budget})`

          if (row.people_dep_id === people_dep_id) {
            i++
          } 
          else {
            people_dep_id = row.people_dep_id
            i = 1
          }
          return `#${i} / ${row.budget}`
          // return row.people_stagov_id
        }
      },
      {
        data: 'people_dep_name',
        title: 'งาน/แผนกวิชา',
        visible: false,
      },
      {
        title: 'รายการ/หมายเลขพัสดุ ครุภัณฑ์',
        width: '25%',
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
        emptyTable: "## หมดรายการข้อมูล ##",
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

    $.getJSON(`controllers/parcel_controller.php?flag=getAdmin`, 
    {budget_id: 0}, 
    function(res) {
      if (res.success) {
        datas = res["data"]
        people_dep_id = datas[0].people_dep_id
        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}
      }
    })
  }) //ready
</script>