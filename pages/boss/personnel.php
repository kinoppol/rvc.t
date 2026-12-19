<?php 
  require_once("./auth.php");
?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-500">บุคลากร</h2>

      <div id="nodata" class="text-center text-slate-500 hidden mb-3">--- หมดข้อมูล ---</div>

      <div class="flex flex-row my-4">
        <div class="basis-4/5">
          <table id="iTable" class="stripe row-border mx-auto w-full text-slate-500 mb-3 text-xs"></table>
        </div>
        <div class="basis-1/5 px-4 my-3 text-center">
          <ul class="text-left text-xs my-3">
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="1" data-group_col="2">ฝ่ายบริหาร</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="2" data-group_col="2">หัวหน้างาน/แผนก</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="3" data-group_col="3">ครูประจำ</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="4" data-group_col="2">พนักงานราชการ/ลูกจ้างประจำ</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="5" data-group_col="2">ครูอัตราจ้าง</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="6" data-group_col="2">ลูกจ้างอัตราจ้าง</span></li>
          </ul>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
$().ready(async () => {
  let datas = null // data from DB
  let groupColumn = 2
  let people_stagov_id = null
  let i = 0
  
  let cols = [
    {
      title: '#',
      width: '5%',
      render: function(data, type, row, meta) {
        if (row.people_stagov_id === people_stagov_id) {
          i++
        } 
        else {
          people_stagov_id = row.people_stagov_id
          i = 1
        }
        return `${i}`
      }
    },
    {
      title: 'ชื่อ-สกุล',
      width: '25%',
      render: function(data, type, row, meta) {
        return `${row.people_name} ${row.people_surname}`
      }
    },
    {
      data: 'people_stagov_name',
      title: 'ตำแหน่ง',
      width: '30%'
    },
    {
      data: 'people_dep_name',
      title: 'ฝ่าย/งาน/แผนก',
      width: '40%'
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
      infoFiltered: " (กรองจาก _MAX_ รายการ)",
      infoEmpty: "",
      emptyTable: "## หมดรายการข้อมูล ##"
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
                `<tr class="text-blue-600"><td colspan="4">${group}</td></tr>`
              );
            last = group;
          }
        });
    },
  }) //$("#iTable")
  
  $.getJSON("controllers/people_controller.php?flag=get_prople_pro&type=1", await function(res) {
    if (res.success) {
      let checked = null
      datas = res["data"]
      people_stagov_id = datas[0].people_stagov_id
      tbl.rows().remove().draw()
      tbl.rows.add(datas).draw();
    }
  })

  $('.typelink').click(async function () {
    i = 0
    let type = $(this).data("id")
    groupColumn = $(this).data("group_col")
    $.getJSON(`controllers/people_controller.php?flag=get_prople_pro&type=${type}`, 
    function(res) {
      if (res.success) {
        people_stagov_id = datas[0].people_stagov_id
        datas = res["data"]
        tbl.rows().remove().draw()
        tbl.rows.add(datas).draw();
      }
    })
  })

}) // ready()
</script>