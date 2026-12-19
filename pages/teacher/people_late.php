<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">
  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-800">ข้อมูลการขาดลา</h2>

      <div class="my-3 text-right">
        <label for="min" class="mr-2">ค้นข้อมูลตั้งแต่</label><input type="date" id="min" class="border p-2 m-4 rounded-md">
      </div>
      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>      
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
        title: 'ตั้งแต่',
        width: '5%',
        render: function (data, type, row, meta) {
          let startdate = new Date(row.startdate).toLocaleString('th-TH', {dateStyle: 'short'})
          return `${startdate}`
        }
      },
      {
        title: 'ถึง',
        width: '5%',
        render: function (data, type, row, meta) {
          let enddate = new Date(row.enddate).toLocaleString('th-TH', {dateStyle: 'short'})
          return `${enddate}`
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
          return `<span class='cursor-zoom-in text-blue-600' title="${row.detail1}">${row.detail2}</span>`
        }
      },
    ]
    
    let tbl = $("#iTable").DataTable({
      autoWidth: false,
      data: datas,
      columns: cols,
      order: [[0, 'desc']],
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
        // zeroRecords: "## ไม่พบรายการข้อมูล ##"
      },
    }) //$("#iTable")

    $.ajax({
      cache: false,
      method: "get",
      dataType: "json",
      url: `controllers/people_late_controller.php?flag=get_people_late&is_admin=0`
    }).done(await function(res) {
      if (res.success) {
        tbl.rows().remove().draw();
        datas = res["data"]
        tbl.rows.add(datas) // Add new data
        tbl.columns.adjust().draw() // Redraw the DataTable{}

        // console.log(tbl.rows(0).column(0).data()[0])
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