<?php require_once(__DIR__ . "/../../auto_load.php"); if (!Security::isAdmin()) { require_once(__DIR__ . "/../unauthorized.html"); exit; } ?>
<div class="flex flex-col justify-center">
  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">วันขาดลา บุคลากร</h2>
      <hr
        class="my-6 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
      
      <div id="nodata" class="text-center text-slate-500 hidden mb-3"></div>

      <div class="flex flex-col my-4">
        <div class="my-3 text-right">
          <label for="min" class="mr-2">ค้นข้อมูลตั้งแต่</label><input type="date" id="min" class="border p-2 m-4 rounded-md">
        </div>
        <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
      </div>
      
    </div>
  </div>
</div>

<script src="./assets/js/dataTables.js"></script>
<script>
  $().ready(async function() {
    let min = null
    let datas = null // data from DB
    let cols = [
      {
        data: 'startdate',
        visible: false,
      },
      {
        data: 'enddate',
        visible: false,
      },
      {
        title: 'รายการที่',
        width: '5%',
        render: function(data, type, row, meta) {
          let sum = meta.row + 1
          let id = sum.toString().padStart(5, '0')
          return `#${id}`
        }
      },
      {
        title: 'ประเภท',
        width: '10%',
        render: function(data, type, row, meta) {
          return `${row.rar_name}`
        }
      },
      {
        title: 'ชื่อ-สกุล',
        width: '15%',
        render: function(data, type, row, meta) {
          return `${row.people_name} ${row.people_surname}`
        }
      },
      {
        data: 'startdate',
        title: 'ระหว่าง',
        width: '15%',
        render: function (data, type, row, meta) {
          let startdate = new Date(row.startdate).toLocaleString('th-TH', {dateStyle: 'short'})
          let enddate = new Date(row.enddate).toLocaleString('th-TH', {dateStyle: 'short'})
          return `ตั้งแต่: ${startdate}<br>ถึง: ${enddate}`
        }
      },
      {
        data: 'sumdays',
        title: 'รวมวันลา',
        width: '5%'
      },
      {
        title: 'รายละเอียด',
        width: '25%',
        render: function (data, type, row, meta) {
          return `<span title='${row.detail1}' class='tooltip text-blue-600'>${row.detail2}</span>`
        }
      },
    ]
    
    let tbl = $("#iTable").DataTable({
      autoWidth: false,
      data: datas,
      columns: cols,
      order: [[0, 'desc']],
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
      }
    }) //$("#iTable")

    $.ajax({
      cache: false,
      method: "get",
      dataType: "json",
      url: `controllers/rms_controller.php?flag=get_people_late`,
      beforeSend: function() {
        $("#nodata").removeClass("hidden")
        $("#nodata").html('<img id="theImg" src="images/loading.gif" style="width: 64px; margin: auto" />')
      }
    }).done(await function(res) {
      if (res.success) {
        $("#nodata").addClass("hidden")
        datas = res["data"]
        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}
      }
      else {
        $("#nodata").removeClass("hidden")
      }
    })

    DataTable.ext.search.push(function (settings, data, dataIndex) {
      let date = new Date(data[0]).toLocaleDateString('en-US', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
      })
      return ( (min === null) || (Date.parse(min) <= Date.parse(date)) ) ? true : false
    })

    $('#min').on('change', function() {
      countDate = 0
      if($('#min').val() !== null) {
        min = new Date($('#min').val()).toLocaleDateString('en-US', {
          year: 'numeric',
          month: '2-digit',
          day: '2-digit'
        })
      }
      tbl.draw()
    })
  })
</script>