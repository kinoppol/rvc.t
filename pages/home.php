<?php session_start() ?>

<div class="grid grid-cols-1 md:grid-cols-4 gap-4 w-full">

  <div class="col-span-4 md:col-span-3 bg-white rounded-lg shadow-lg p-4 mt-4">
    <i class="fas fa-download rounded-full text-blue-400"></i>
    <span class="mt-4 text-xs md:text-sm text-blue-600">เอกสารเผยแพร่<span id="doctype"></span></span>

    <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
  </div>

  <div class="col-span-4 md:col-span-1">
    <div class="bg-white rounded-lg shadow-lg p-3 mt-4 h-fit">
      <i class="fas fa-user-tie rounded-full text-red-600"></i>
      <span class="mt-4 text-xs md:text-sm text-blue-600">รักษาการในตำแหน่ง</span>
        <div id="acting"></div>
      <div class="text-center my-3 text-xs">-- <a class="url-link cursor-pointer text-blue-600 hover:text-red-800">ทั้งหมด</a> --</div>
    </div>
  </div>

</div>

<script>
  $().ready(async () => {
    let datas = null // data from DB
    let groupColumn = 0
    let people_dep_id = null
    let i = 0

    let is_open = <?php echo isset($_SESSION["logged_in"]) ? 0 : 1; ?>;
    if (is_open == 1)
      $("#doctype").text("ทั่วไป")
    else
      $("#doctype").text("บุคลากร")

    let isAdd = false
    let cols = [
      {
        data: 'people_dep_name',
        visible: false,
      },
      {
        title: "#",
        width: '10%',
        render: function(data, type, row, meta) {
          if (row.people_dep_id === people_dep_id) {
            i++
          } 
          else {
            people_dep_id = row.people_dep_id
            i = 1
          }
          return `${i}`
        }
      },
      {
        data: 'title',
        title: 'ชื่อเอกสาร',
        width: '40%'
      },
      {
        title: 'วันเผยแพร่',
        width: '15%',
        render: function(data, type, row, meta) {
          let dt = new Date(row.dt).toLocaleString('th-TH', {dateStyle: 'short'})
          return `<span class="ml-3">${dt}</span>`
        }
      },
      {
        title: 'รายละเอียด',
        width: '15%',
        render: function(data, type, row, meta) {
          return `<a href="${row.url}" target="_blank" class="text-slate-600 cursor-pointer hover:text-red-800"><i class="fas fa-link cursor-pointer text-blue-600 hover:text-red-800"></i></a>`
        }
      }
    ]

    let tbl = $("#iTable").DataTable({
      autoWidth: true,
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
        infoFiltered: ' - จากทั้งหมด _MAX_ รายการ',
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
                `<tr class="text-blue-600"><td colspan="4">${group}</td></tr>`
              );
            last = group;
          }
        });
      },
    }) //$("#iTable")

    $.getJSON(`controllers/doc_controller.php?flag=get`, {is_open: is_open}, await
    function(res) {
      if (res.success) {
        datas = res["data"]
        tbl.rows.add(datas); // Add new data
        tbl.columns.adjust().draw(); // Redraw the DataTable{}
      }
    }) //$.getJSON

    $.getJSON(`controllers/acting_controller.php?flag=get_limit`, {id: null, people_dep_id: null}, await
    function(res) {
      if (res.success) {
        let at = ``
        res["data"].forEach(acting => {
          let sdate = new Date(acting.startdate).toLocaleString('th-TH', {dateStyle: 'short'})
          let edate = new Date(acting.enddate).toLocaleString('th-TH', {dateStyle: 'short'})
          let pd_name = ``
          switch(acting.people_dep_id) {
            case 1:
              pd_name = `รก.ผู้อำนวยการ`
              break;
            case 2:
              pd_name = `รก.รองฯ ฝว.`
              break;
            case 3:
              pd_name = `รก.รองฯ ฝผ.`
              break;
            case 4:
              pd_name = `รก.รองฯ ฝบ.`
              break;
            case 5:
              pd_name = `รก.รองฯ ฝพ.`
              break;
          } 
          at+=`
          <div class="grid grid-col-1 text-xs">
            <div class="flex flex-row mt-4 w-full">
              <div class="w-auto">${acting.people_name} ${acting.people_surname}</div>
              <div class="w-auto mx-auto text-end text-red-600">${pd_name}</div>
            </div>
            <div class="col-span-1 text-center text-slate-400">
              [${sdate} ถึง ${edate}]
            </div>
          </div>
          `
        });
        $("#acting").html(at)
      }
    }) //$.getJSON

    $(".url-link").click(function(e) {
      e.preventDefault()
      $("#main").load(`pages/acting.php`)
    })
  }) //$().ready()
</script>
