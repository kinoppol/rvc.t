<?php session_start() ?>

<div class="grid grid-cols-1 xl:grid-cols-4 gap-4 w-full">

  <div class="xl:col-span-3 bg-white rounded-lg shadow-lg p-4 mt-4">
    <i class="fas fa-download rounded-full text-blue-400"></i>
    <span class="mt-4 text-xs md:text-sm text-blue-600">เอกสารเผยแพร่<span id="doctype"></span></span>

    <table id="iTable" class="stripe row-border mx-auto max-w-full text-slate-500 mb-3 text-xs"></table>
  </div>

  <div class="xl:col-span-1">
    <?php if (!empty($_SESSION["logged_in"]) && !empty($_SESSION["sess_teacher"])): ?>
    <div class="bg-white rounded-lg shadow-lg p-4 mt-4 h-fit">
      <div class="flex items-center gap-2 pb-2 border-b border-gray-100">
        <i class="fa-solid fa-list-check text-red-600"></i>
        <span class="text-xs md:text-sm text-blue-600">สิ่งที่ต้องทำ</span>
        <span id="todoCount" class="ml-auto hidden rounded-full bg-red-600 px-2 text-[11px] leading-5 text-white"></span>
      </div>
      <ul id="todo" class="text-xs max-h-80 overflow-y-auto"><li class="py-3 text-center text-gray-400">กำลังโหลด…</li></ul>
      <div class="mt-2 pt-2 border-t border-gray-100 flex flex-wrap justify-center gap-x-3 gap-y-1 text-[11px] text-gray-500">
        <span><i class="fa-solid fa-circle text-[8px] text-emerald-500 mr-1"></i>เกิน 7 วัน</span>
        <span><i class="fa-solid fa-circle text-[8px] text-amber-400 mr-1"></i>3–7 วัน</span>
        <span><i class="fa-solid fa-circle text-[8px] text-red-500 mr-1"></i>1–2 วัน</span>
      </div>
      <div class="text-center mt-2 text-xs"><a class="todo-go cursor-pointer text-blue-600 hover:text-red-800" href="pages/teacher/people_item_send.php">ไปหน้าส่งเอกสาร <i class="fa-solid fa-angle-right text-[10px]"></i></a></div>
    </div>
    <?php endif ?>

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

    if ($("#todo").length) $.getJSON(`controllers/people_item_controller.php?flag=get_todo`, function(res) {
      // สีตามเวลาที่เหลือ: เขียว > 7 วัน, เหลือง 3–7 วัน, แดง 1–2 วัน (วันนี้/เลยกำหนดก็แดง)
      const tone = (d) => d === null ? {bar: 'border-gray-300', badge: 'bg-gray-100 text-gray-600', text: 'ไม่มีกำหนด'}
        : d > 7 ? {bar: 'border-emerald-500', badge: 'bg-emerald-50 text-emerald-700', text: `อีก ${d} วัน`}
        : d >= 3 ? {bar: 'border-amber-400', badge: 'bg-amber-50 text-amber-800', text: `อีก ${d} วัน`}
        : d >= 1 ? {bar: 'border-red-500', badge: 'bg-red-50 text-red-700', text: `อีก ${d} วัน`}
        : d === 0 ? {bar: 'border-red-600', badge: 'bg-red-600 text-white', text: 'ครบกำหนดวันนี้'}
        : {bar: 'border-red-700', badge: 'bg-red-700 text-white', text: `เลยกำหนด ${-d} วัน`}
      const rows = (res && res.success) ? res.data : []
      const html = rows.map(r => {
        const t = tone(r.days)
        const due = r.date_limit ? thaiDate(r.date_limit, 'short') : ''
        return `
          <li class="my-1.5 rounded border-l-4 ${t.bar} bg-gray-50 px-2 py-1.5">
            <a class="todo-go block cursor-pointer hover:text-red-800" href="pages/teacher/people_item_send.php">
              <div class="leading-snug text-gray-800">${escHtml(r.item)}</div>
              <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="rounded px-1.5 py-0.5 text-[11px] leading-tight ${t.badge}">${t.text}</span>
                ${due ? `<span class="text-gray-400 whitespace-nowrap"><i class="fa-solid fa-calendar-days mr-1 text-gray-300"></i>${due}</span>` : ''}
              </div>
            </a>
          </li>`
      }).join('')
      $("#todo").html(html || `<li class="py-3 text-center text-emerald-700"><i class="fa-solid fa-circle-check mr-1"></i>ส่งครบทุกรายการแล้ว</li>`)
      if (rows.length) $("#todoCount").text(rows.length).removeClass('hidden')
    })

    // ลิงก์ในการ์ดสิ่งที่ต้องทำ ไปหน้าส่งเอกสาร (เมนูด้านข้างเป็นตัวที่ถูกเลือก)
    $("#main").off("click.todo").on("click.todo", ".todo-go", function(e) {
      e.preventDefault()
      const url = $(this).attr("href")
      const menu = Array.from(document.querySelectorAll('#sidebar a.link')).find(a => a.getAttribute('href') === url)
      if (window.MenuGroups && menu) MenuGroups.markActive(menu)
      getPage(url)
    })

    $(".url-link").click(function(e) {
      e.preventDefault()
      $("#main").load(`pages/acting.php`)
    })
  }) //$().ready()
</script>
