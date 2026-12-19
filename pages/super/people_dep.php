<?php 
  require_once("./auth.php");
?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-500">แผนกวิชา</h2>
      <hr
        class="my-6 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />

      <div id="nodata" class="text-center text-slate-500 hidden mb-3">--- หมดข้อมูล ---</div>

      <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
    </div>
  </div>

</div>


<script>
$().ready(async () => {
  let datas = null // data from DB
  let tbl = null
  $.getJSON("controllers/people_dep_controller.php?flag=getJob", await
    function(res) {
      if (res.success) {
        let checked = null
        datas = res["data"]

        cols = [{
            title: '#',
            width: '10%',
            render: function(data, type, row, meta) {
              return meta.row + 1
            }
          },
          {
            data: 'people_dep_id',
            title: 'รหัสแผนกวิชา',
            width: '20%'
          },
          {
            data: 'people_dep_name',
            title: 'แผนกวิชา',
            width: '30%'
          },
          {
            title: 'จัดการข้อมูล',
            render: function(data, type, row, meta) {
              return '<button class="btn-edit mr-3" type="button" id="' + meta.row +
                '"><i class="fa-solid fa-edit text-green-300 cursor-pointer"></i></button>'
            }
          }
        ]

        tbl = $("#iTable").DataTable({
          autoWidth: false,
          data: datas,
          columns: cols,
          rowId: 'id',
          "language": {
            "search": "ค้นข้อมูล",
          },
          pageLength: 25,
          paging: false,
          info: false,
          filter: false,
          sort: true,
        }) //$("#iTable")
      }
      else {
        $("#nodata").removeClass("hidden")
      }
    })

}) //ready