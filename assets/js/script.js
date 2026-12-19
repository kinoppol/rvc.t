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