<?php require_once("./auth.php") ?>
<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">ส่งเอกสารที่วิทยาลัยฯ กำหนด</h2>
      <h3 class="text-center text-red-500">ประจำภาคเรียน <?php echo $_SESSION["sess_edu"] ?></h3>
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
        data: 'people_dep_name',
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
        title: 'หัวข้อเอกสาร/กำหนดส่ง',
        width: '35%',
        render: function(data, type, row, meta) {
          if (row.date_limit == null) {
            return `<span>${row.item}</span><br><div class="text-blue-600">&gt; ไม่ระบุวันส่ง</div>`
          } else {
            let date_limit = new Date(row.date_limit).toLocaleString('th-TH', {
              dateStyle: 'short'
            })
            return `<span>${row.item}</span><br><p class="text-red-600">กำหนดส่ง ${date_limit}</p>`
          }
        }
      },
      {
        title: 'การส่ง/วันส่ง',
        width: '35%',
        render: function(data, type, row, meta) {
          if (row.is_send) {
            return '<span class="text-green-600">ส่งแล้ว</span>'
          } else {
            return '<span class="text-red-600">ยังไม่ส่ง</span>'
          }
        }
      },
      {
        title: 'ส่งเอกสาร',
        width: '20%',
        render: function(data, type, row, meta) {
          return `<button class="send-item border py-2 px-4 rounded-2xl cursor-pointer hover:bg-teal-400 hover:text-red-600" data-item-id="${row.item_id}" data-title="${row.item}">รายละเอียด</button>`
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

    await $.getJSON(`controllers/people_item_controller.php?flag=get_item_send`, function(res) {
      if (res.success) {
        tbl.rows().remove().draw();
        datas = res["data"]
        tbl.rows.add(datas) // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}
        // console.log(tbl.rows(0).column(0).data()[0])
      }
    }) // $.getJSON

    $(".send-item").click(function() {
      let item_id = $(this).data("item-id")
      let title = $(this).data("title")
      $.ajax({
        cache: false,
        url: `pages/teacher/people_item.php`,
        data: {
          item_id: item_id,
          title: title,
        },
        success: function(res) {
          $("#main").html(res)
        }
      })
      // $("#main").load(`pages/teacher/personnel_item.php?item_id=${item_id}&title="${title}"`)
    })

  }) //$().ready()
</script>