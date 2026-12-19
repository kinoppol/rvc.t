<?php session_start() ?>

<div class="grid grid-cols-1 xl:grid-cols-4 gap-4 w-full">

  <div class="xl:col-span-3 bg-white rounded-lg shadow-lg p-4 mt-4">
    <i class="fas fa-download rounded-full text-blue-400"></i>
    <span class="mt-4 text-xs md:text-sm text-blue-600">เอกสารเผยแพร่<span id="doctype"></span></span>

    <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
  </div>

  <div class="xl:col-span-1">
    <div class="bg-white rounded-lg shadow-lg p-4 mt-4 h-fit">
      <div class="flex items-center gap-2 pb-2 border-b border-gray-100">
        <i class="fas fa-user-tie text-red-600"></i>
        <span class="text-xs md:text-sm text-blue-600">รักษาการในตำแหน่ง</span>
      </div>
      <ul id="acting" class="text-xs"></ul>
      <div class="text-center mt-3 text-xs"><a class="url-link cursor-pointer text-blue-600 hover:text-red-800">ดูทั้งหมด <i class="fa-solid fa-angle-right text-[10px]"></i></a></div>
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
        const roles = {1: 'รก.ผู้อำนวยการ', 2: 'รก.รองฯ ฝว.', 3: 'รก.รองฯ ฝผ.', 4: 'รก.รองฯ ฝบ.', 5: 'รก.รองฯ ฝพ.'}
        const short = (d) => new Date(String(d).slice(0, 10) + 'T00:00:00').toLocaleDateString('th-TH', {dateStyle: 'short'})
        let at = ``
        res["data"].forEach(acting => {
          const name = [acting.people_name, acting.people_surname].filter(Boolean).join(' ')
          const role = roles[acting.people_dep_id] || (acting.people_dep_name ? 'รก.' + acting.people_dep_name : 'รักษาการ')
          const range = acting.startdate === acting.enddate ? short(acting.startdate) : `${short(acting.startdate)} – ${short(acting.enddate)}`
          at += `
          <li class="py-2.5 border-b border-gray-100 last:border-0">
            <div class="leading-snug ${name ? 'text-gray-800' : 'text-gray-400 italic'}">${name ? escHtml(name) : 'ไม่พบข้อมูลบุคลากร'}</div>
            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
              <span class="rounded bg-red-50 px-1.5 py-0.5 text-[11px] leading-tight text-red-700">${escHtml(role)}</span>
              <span class="text-gray-400 whitespace-nowrap"><i class="fa-solid fa-calendar-days mr-1 text-gray-300"></i>${range}</span>
            </div>
          </li>`
        })
        if (!at) at = `<li class="py-3 text-center text-gray-400">ไม่มีข้อมูล</li>`
        $("#acting").html(at)
      }
    }) //$.getJSON

    $(".url-link").click(function(e) {
      e.preventDefault()
      $("#main").load(`pages/acting.php`)
    })
  }) //$().ready()
</script>
