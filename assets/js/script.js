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
  if (skPending === 0) return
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

// แสดง skeleton เฉพาะเมื่อโหลดช้า — ถ้าเร็วจะเปลี่ยนเนื้อหาทันทีโดยไม่กระพริบ
const SK_DELAY = 250
let pageSeq = 0
function getPage(_url) {
  skPending = 0
  const seq = ++pageSeq
  const $main = $('#main')
  const skTimer = setTimeout(function () { if (seq === pageSeq) $main.html(skeletonPage()) }, $main.children().length ? SK_DELAY : 120)
  $.ajax({
    cache: false,
    method: "get",
    url: _url,
    success: function(res) {
      if (seq !== pageSeq) return // คลิกหน้าอื่นไปแล้ว
      clearTimeout(skTimer)
      $main.html(res)
      $('#content').scrollTop(0)
    },
    error: function() {
      if (seq !== pageSeq) return
      clearTimeout(skTimer)
      $main.html('<div class="bg-white rounded-lg shadow-lg p-4 mt-4 text-red-600">โหลดหน้าไม่สำเร็จ กรุณาลองใหม่</div>')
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