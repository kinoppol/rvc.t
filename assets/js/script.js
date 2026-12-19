// ---------- CSRF: แนบ token ไปกับทุกคำขอ AJAX ----------
$.ajaxSetup({
  headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content') || '' }
})

// ---------- แจ้งเตือนเมื่อหมดอายุ/ไม่มีสิทธิ์ ----------
$(document).ajaxError(function (e, xhr) {
  let msg = (xhr.responseJSON && xhr.responseJSON.message) || ''
  if (xhr.status === 401 || (xhr.status === 403 && xhr.responseJSON && xhr.responseJSON.csrf)) {
    alert(msg || 'กรุณาเข้าสู่ระบบใหม่')
    window.location.reload()
  } else if (xhr.status === 403 || xhr.status === 429) {
    alert(msg || 'ไม่มีสิทธิ์ดำเนินการ')
  }
})

// ---------- Skeleton ระหว่างรอโหลด ----------
function skeletonBar(w) {
  return `<div class="h-3 bg-gray-200 rounded ${w}"></div>`
}

function skeletonPage() {
  let rows = ''
  for (let i = 0; i < 6; i++) {
    rows += `<div class="flex items-center gap-4 py-2 border-b border-gray-100">
      ${skeletonBar('w-6')}${skeletonBar('flex-1')}${skeletonBar('w-20')}${skeletonBar('w-10')}
    </div>`
  }
  return `<div class="skeleton animate-pulse" aria-busy="true" aria-label="กำลังโหลด">
    <div class="bg-white rounded-lg shadow-lg p-4 mt-4">
      <div class="flex items-center gap-2 mb-4">
        <div class="h-4 w-4 bg-gray-300 rounded-full"></div>${skeletonBar('w-40')}
      </div>
      <div class="flex justify-between mb-3">${skeletonBar('w-28')}${skeletonBar('w-40')}</div>
      ${rows}
    </div>
  </div>`
}

function skeletonTable() {
  let rows = ''
  for (let i = 0; i < 5; i++) {
    rows += `<div class="flex items-center gap-4 py-2 border-b border-gray-100">
      ${skeletonBar('w-6')}${skeletonBar('flex-1')}${skeletonBar('w-16')}
    </div>`
  }
  return `<div class="sk-table animate-pulse px-1" aria-busy="true" aria-label="กำลังโหลดข้อมูล">${rows}</div>`
}

let skPending = 0
let skTableTimer = null
function showTableSkeletons() {
  skTableTimer = null
  if (skPending === 0 || $('#main').hasClass('page-loading')) return
  $('#main table').each(function () {
    let $t = $(this)
    if ($t.hasClass('sk-loading')) return
    let hasRows = $t.find('tbody tr').filter(function () {
      return !$(this).find('td.dt-empty, td.dataTables_empty').length
    }).length > 0
    if (!hasRows) {
      $t.addClass('sk-loading')
      let $wrap = $t.closest('.dt-container, .dataTables_wrapper')
      ;($wrap.length ? $wrap : $t).after(skeletonTable())
    }
  })
}
$(document).ajaxSend(function (e, xhr, opt) {
  if (!opt.url || opt.url.indexOf('controllers/') === -1) return
  skPending++
  if (!skTableTimer) skTableTimer = setTimeout(showTableSkeletons, SK_DELAY)
})
$(document).ajaxComplete(function (e, xhr, opt) {
  if (!opt.url || opt.url.indexOf('controllers/') === -1) return
  skPending = Math.max(0, skPending - 1)
  if (skPending === 0) {
    if (skTableTimer) { clearTimeout(skTableTimer); skTableTimer = null }
    // รอให้ callback วาดตารางเสร็จก่อนค่อยเอา skeleton ออก
    setTimeout(function () {
      if (skPending > 0) return
      $('#main .sk-table').remove()
      $('#main table.sk-loading').removeClass('sk-loading')
    }, 0)
  }
})

// ---------- เปลี่ยนหน้า (getPage) โดยไม่กระพริบ ----------
// คงหน้าเดิมไว้บนจอ (สำเนานิ่ง) ระหว่างโหลดหน้าใหม่ไว้เบื้องหลัง รอจนข้อมูลตาราง (controllers/...) มาครบ
// แล้วค่อยสลับครั้งเดียว — มีแถบความคืบหน้าบาง ๆ ใต้หัวเว็บ · หน้าแรก (ยังไม่มีเนื้อหา) แสดง skeleton แทน
const SK_DELAY = 250
const HOLD_MAX = 2500 // รอข้อมูลนานสุดเท่านี้ แล้วแสดงเลย
let pageSeq = 0

function pageProgress(on) {
  let bar = document.getElementById('pageProgress')
  if (!bar) {
    bar = document.createElement('div')
    bar.id = 'pageProgress'
    document.body.appendChild(bar)
  }
  bar.classList.toggle('is-on', on)
}

function pageReveal(seq) {
  if (seq !== pageSeq) return
  $('#pageHold').remove()
  $('#main').removeClass('page-loading')
  pageProgress(false)
  document.dispatchEvent(new Event('page:shown'))
}

function pageWaitData(seq) {
  const start = Date.now()
  // ให้สคริปต์ในหน้าใหม่ ($().ready) เริ่มเรียกข้อมูลก่อน แล้วค่อยนับ
  setTimeout(function check() {
    if (seq !== pageSeq) return
    if (skPending === 0 || Date.now() - start > HOLD_MAX) {
      // รอให้ callback วาดตาราง/DataTables เสร็จอีกหนึ่งเฟรม
      requestAnimationFrame(function () { pageReveal(seq) })
    } else setTimeout(check, 30)
  }, 40)
}

function getPage(_url) {
  skPending = 0
  const seq = ++pageSeq
  const main = document.getElementById('main')
  const $main = $(main)
  $('#pageHold').remove()
  const hold = document.createElement('div')
  hold.id = 'pageHold'
  hold.className = main.className
  if ($main.children().length && !$main.hasClass('page-loading')) {
    main.childNodes.forEach(function (c) { hold.appendChild(c.cloneNode(true)) }) // สำเนา: สคริปต์ไม่ทำงานซ้ำ
  } else {
    hold.innerHTML = skeletonPage()
  }
  // สำเนาต้องไม่มี id/name ซ้ำกับหน้าจริง — ไม่งั้นสคริปต์ของหน้าใหม่ ($('#iTable') ฯลฯ) จะไปจับสำเนาแทน
  hold.querySelectorAll('[id]').forEach(function (el) { el.removeAttribute('id') })
  hold.querySelectorAll('[name]').forEach(function (el) { el.removeAttribute('name') })
  hold.querySelectorAll('input, select, textarea, button').forEach(function (el) { el.disabled = true })
  hold.setAttribute('aria-hidden', 'true')
  main.parentNode.insertBefore(hold, main.nextSibling)
  $main.addClass('page-loading')
  pageProgress(true)
  $.ajax({
    cache: false,
    method: "get",
    url: _url,
    success: function(res) {
      if (seq !== pageSeq) return // คลิกหน้าอื่นไปแล้ว
      $main.html(res)
      $('#content').scrollTop(0)
      pageWaitData(seq)
    },
    error: function() {
      if (seq !== pageSeq) return
      $main.html('<div class="bg-white rounded-lg shadow-lg p-4 mt-4 text-red-600">โหลดหน้าไม่สำเร็จ กรุณาลองใหม่</div>')
      pageReveal(seq)
    }
  })
}

function validURL(str) {
  const pattern = new RegExp(
    '^(https?:\\/\\/)?' + // protocol
      '((([a-z\\d]([a-z\\d-]*[a-z\\d])*)\\.)+[a-z]{2,}|' + // domain name
      '((\\d{1,3}\\.){3}\\d{1,3}))' + // OR IP (v4) address
      '(\\:\\d+)?(\\/[-a-z\\d%_.~+]*)*' + // port and path
      '(\\?[;&a-z\\d%_.~+=-]*)?' + // query string
      '(\\#[-a-z\\d_]*)?$', // fragment locator
    'i'
  );
  return pattern.test(str);
}
// ---------- รายละเอียดการขาด/ลา (ตาราง people_late หลายหน้าใช้ร่วมกัน) ----------
function escHtml(s) {
  return String(s ?? '').replace(/[&<>"']/g, function (c) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
  })
}

function thaiDate(ymd, style) {
  if (!ymd) return '-'
  const d = new Date(String(ymd).slice(0, 10) + 'T00:00:00')
  return isNaN(d) ? escHtml(ymd) : d.toLocaleDateString('th-TH', { dateStyle: style || 'long' })
}

/** ลิงก์ในช่อง "รายละเอียด" — คลิกแล้วเปิดหน้าต่างรายละเอียด */
function lateDetailLink(row) {
  const text = row.detail2 || row.detail1 || 'ดูรายละเอียด'
  return `<a href="#" class="late-detail text-blue-600 hover:underline" title="คลิกเพื่อดูรายละเอียด">${escHtml(text)}</a>`
}

function showLateDetail(row) {
  if (!row) return
  const days = Number(row.sumdays)
  const line = (label, value) => `<div class="grid grid-cols-[7rem_1fr] gap-2 py-2 border-b border-gray-100">
      <div class="text-gray-500">${label}</div><div class="text-gray-800 break-words">${value}</div></div>`
  const range = row.startdate === row.enddate
    ? thaiDate(row.startdate)
    : `${thaiDate(row.startdate)} – ${thaiDate(row.enddate)}`
  const content = `<div class="text-sm text-left">
      ${line('ชื่อ-สกุล', escHtml(`${row.people_name ?? ''} ${row.people_surname ?? ''}`.trim() || '-'))}
      ${line('ประเภท', escHtml(row.rar_name || '-'))}
      ${line('วันที่', range)}
      ${line('รวม', isNaN(days) ? '-' : `${days} วัน`)}
      ${line('รายละเอียด', escHtml(row.detail1 || '-').replace(/\n/g, '<br>'))}
      ${line('อ้างอิง', escHtml(row.detail2 || '-').replace(/\n/g, '<br>'))}
    </div>`
  $.dialog({
    title: `<span class="text-cyan-800 text-base"><i class="fa-solid fa-file-lines mr-2"></i>รายละเอียดการขาด ลา ไปราชการ</span>`,
    content: content,
    useBootstrap: false,
    boxWidth: 'min(560px, 92vw)',
    backgroundDismiss: true,
    escapeKey: true,
  })
}

$(document).on('click', '.late-detail', function (e) {
  e.preventDefault()
  const $tr = $(this).closest('tr')
  const tbl = $(this).closest('table').DataTable()
  showLateDetail(tbl.row($tr.hasClass('child') ? $tr.prev() : $tr).data())
})

// ---------- ส่วนหัวของหน้า: รูปแบบเดียวกันทุกหน้า ----------
// หน้าเดิมแต่ละหน้าเขียนหัวต่างกัน (h2 กลางหน้า + ปุ่ม/ตัวกรองแยกบรรทัด + เส้นคั่น) — จัดใหม่ตอนใส่เนื้อหาลง #main
// (ทำก่อนหน้าแสดง จึงไม่กระพริบ): ชื่อหน้าชิดซ้ายพร้อมไอคอนเมนู ปุ่ม/ตัวกรองอยู่ขวาบรรทัดเดียวกัน
// ---------- ช่องวันที่: ค่าเริ่มต้นเป็นวันนี้ ----------
// ใส่ให้ช่องที่ยังว่าง (ฟอร์มแก้ไขที่ใส่ค่าเดิมทีหลังจะทับเอง) และตั้ง defaultValue ด้วย form.reset() จึงกลับเป็นวันนี้
// ช่องตัวกรองที่ใส่ data-no-default (เช่น "ค้นข้อมูลตั้งแต่") ไม่ใส่ เพราะจะกรองเหลือแค่วันนี้
function todayISO() {
  const d = new Date()
  return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
}
function defaultDates(root) {
  root.querySelectorAll('input[type="date"]:not([data-date-default]):not([data-no-default])').forEach(function (el) {
    el.setAttribute('data-date-default', '1')
    if (!el.value) { el.defaultValue = todayISO(); el.value = el.defaultValue }
  })
}

function normalizePageHeads(root) {
  root.querySelectorAll('h2.text-center:not([data-head])').forEach(function (h2) {
    if (h2.closest('#pageHold, .jconfirm, form')) return
    h2.setAttribute('data-head', '1')
    const head = document.createElement('div')
    head.className = 'page-head'
    const titleBox = document.createElement('div')
    titleBox.className = 'page-head-title'
    h2.parentNode.insertBefore(head, h2)
    head.appendChild(titleBox)

    const icon = document.querySelector('#sidebar .menu-active i')
    if (icon) titleBox.appendChild(Object.assign(icon.cloneNode(true), { className: icon.className.replace(/\bmr-\S+/g, '') + ' page-head-icon' }))
    h2.className = 'page-title'
    titleBox.appendChild(h2)

    let next = head.nextElementSibling
    const take = function () { const el = next; next = el.nextElementSibling; return el }
    // ข้อความรอง (เช่น ประจำภาคเรียน) ต่อท้ายชื่อหน้า
    if (next && next.tagName === 'H3' && next.classList.contains('text-center')) {
      const sub = take(); sub.className = 'page-subtitle'; titleBox.appendChild(sub)
    }
    // เส้นคั่นตกแต่ง — หัวหน้ามีเส้นใต้แล้ว
    if (next && next.tagName === 'HR') take().remove()
    // ปุ่มเพิ่ม/ตัวกรองที่อยู่บรรทัดถัดมา (ไม่มีตารางหรือฟอร์มอยู่ข้างใน)
    if (next && next.tagName === 'DIV' && next.classList.contains('text-right') && !next.id &&
        !next.querySelector('table, form, .hidden') && next.querySelectorAll('button, input, select, a').length > 0) {
      const act = take()
      act.className = 'page-head-actions'
      act.querySelectorAll('.m-4').forEach(function (el) { el.classList.remove('m-4') })
      head.appendChild(act)
    }
  })
}
;(function () {
  const main = document.getElementById('main')
  if (!main || !window.MutationObserver) return
  // select2 ใส่ title = ข้อความที่เลือก ทำให้ชี้เมาส์แล้วมี tooltip ซ้อนทับป้ายชื่อช่อง — เอาออก (ข้อความก็แสดงในช่องอยู่แล้ว)
  const dropTitles = function () { main.querySelectorAll('.select2-selection__rendered[title], .select2-selection__choice[title]').forEach(function (el) { el.removeAttribute('title') }) }
  const run = function () { normalizePageHeads(main); defaultDates(main); dropTitles() }
  run()
  new MutationObserver(run).observe(main, { childList: true, subtree: true, attributes: true, attributeFilter: ['title'] })
})()

// ---------- ตัวกรองช่วงวันที่ของตาราง (Edu::rangeFilterHtml) ----------
// แสดงรายการที่ช่วง startdate–enddate คาบเกี่ยวกับช่วงที่เลือก · ช่องว่าง = ไม่จำกัด · ปุ่ม "ทั้งหมด" ล้างทั้งสองช่อง
// ลงทะเบียนตัวกรองของ DataTables ครั้งเดียว (เดิมแต่ละหน้า push ใหม่ทุกครั้งที่เปิด ตัวกรองเก่าค้างอยู่)
if (window.DataTable && DataTable.defaults) $.extend(true, DataTable.defaults, { language: { infoFiltered: '(จากทั้งหมด _MAX_ รายการ)' } })
const dateRanges = new WeakMap()
function bindDateRange(tbl, fromSel, toSel) {
  fromSel = fromSel || '#min'; toSel = toSel || '#max'
  // บางหน้าโหลด dataTables.js ซ้ำ ทำให้ได้ DataTable ตัวใหม่ — ติดธงไว้ที่ตัว DataTable เอง
  if (!DataTable.ext.__dateRangeHooked) {
    DataTable.ext.__dateRangeHooked = true
    $.extend(true, DataTable.defaults, { language: { infoFiltered: '(จากทั้งหมด _MAX_ รายการ)' } })
    DataTable.ext.search.push(function (settings, data, i, row) {
      const get = dateRanges.get(settings.nTable)
      if (!get || !row) return true
      const r = get()
      const s = String(row.startdate || '').slice(0, 10), e = String(row.enddate || row.startdate || '').slice(0, 10)
      if (r.from && e && e < r.from) return false
      if (r.to && s && s > r.to) return false
      if (r.type && (row.rar_name || '') !== r.type) return false
      return true
    })
  }
  // ข้อความ "(filtered from N total entries)" ของ DataTables เป็นภาษาไทย
  const thaiInfo = function () {
    $(tbl.table().container()).find('.dt-info, .dataTables_info').each(function () {
      this.textContent = this.textContent.replace(/\(filtered from ([\d,]+) total entries\)/, '(จากทั้งหมด $1 รายการ)')
    })
  }
  tbl.on('draw', thaiInfo)
  const $type = $('#rarFilter')
  dateRanges.set(tbl.table().node(), function () { return { from: $(fromSel).val() || '', to: $(toSel).val() || '', type: $type.val() || '' } })
  $(fromSel + ',' + toSel + ',#rarFilter').on('change', function () { tbl.draw() })
  $(fromSel).closest('.date-range, .page-head-actions').find('.date-range-all').on('click', function () {
    $(fromSel).val(''); $(toSel).val(''); $type.val(''); tbl.draw()
  })
  // ตัวเลือกประเภทการลา: จากข้อมูลที่โหลดมา (ลาป่วย ลากิจ ไปราชการ ขึ้นก่อน)
  if ($type.length) {
    const first = ['ลาป่วย', 'ลากิจส่วนตัว', 'ไปราชการ']
    let known = ''
    const fill = function () {
      const names = Array.from(new Set(tbl.rows().data().toArray().map(function (r) { return r.rar_name }).filter(Boolean)))
      names.sort(function (a, b) {
        const ia = first.indexOf(a), ib = first.indexOf(b)
        return (ia < 0 ? 99 : ia) - (ib < 0 ? 99 : ib) || a.localeCompare(b, 'th')
      })
      const key = names.join('|')
      if (key === known) return
      known = key
      const cur = $type.val()
      $type.find('option:not(:first)').remove()
      names.forEach(function (n) { $type.append($('<option>').val(n).text(n)) })
      $type.val(names.indexOf(cur) >= 0 ? cur : '')
    }
    tbl.on('draw', fill)
  }
  tbl.draw()
}
