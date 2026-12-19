<?php 
  require_once("./auth.php");
?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-500">จัดการโครงการ</h2>
      <hr
        class="my-6 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
        <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
    </div>
  </div>

</div>

<script>

$().ready(async () => {
  let datas = null // data from DB
  let groupColumn = 1

  let cols = [
    {
      title: 'ID/ปี งปม.',
      width: '5%',
      render: function(data, type, row, meta) {
        let sum = meta.row + 1
        let id = sum.toString().padStart(5, '0')
        return `#${id} / ${row.budget}`
      }
    },
    {
      data: "people_dep_name",
      title: 'ฝ่าย/งาน/แผนก',
      width: '10%',
      // render: function(data, type, row, meta) {
      //   return `${row.people_dep_name}`
      // }
    },
    {
      data: 'project',
      title: 'โครงการ',
      width: '30%'
    },
    {
      title: 'ยอดเงิน',
      width: '15%',
      render: function(data, type, row, meta) {
        return row.money.toLocaleString('en-US')
      }
    },
        {
      title: 'ยอดใช้เงิน',
      width: '10%',
      render: function(data, type, row, meta) {
        return row.money_use.toLocaleString('en-US')
      }
    },
    {
      title: 'สถานะโครงการ',
      width: '10%',
      render: function(data, type, row, meta) {
        let status_text = ``
        switch (row.status) {
          case 0:
            status_text = `<span class='text-slate-400'>โครงการเข้าสู่ระบบ</span>`
            break;
          case 1:
            status_text = `<span class='text-orange-400'>โครงการได้รับการอนุมัติ</span>`
            break;
          case 2:
            status_text = `<span class='text-blue-400'>จัดทำโครงการเรียบร้อย</span>`
            break;
          case 3:
            status_text = `<span class='text-green-400'>ส่งเอกสารดำเนินโครงการเรียบร้อย</span>`
            break;
          case 4:
            status_text = `<span class='text-red-400'>ไม่ได้จัดทำโครงการ</span>`
            break;
        }
        return `${status_text}`
      }
    },
  ]

  let tbl = $("#iTable").DataTable({
    autoWidth: false,
    data: datas,
    columns: cols,
    order: [[0, 'asc']],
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

  $.getJSON("controllers/project_controller.php?flag=get", await function(res) {
    if (res.success) {
      let checked = null
      datas = res["data"]
      tbl.rows().remove().draw()
      tbl.rows.add(datas).draw();
    }
  })

}) // ready

</script>