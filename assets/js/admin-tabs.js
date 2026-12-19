// แถบแท็บของหน้าผู้ดูแลระบบ: ให้แท็บที่เลือกต่อกับการ์ดแรกด้านล่างพอดี (หน้าต่าง ๆ มี margin ไม่เท่ากัน จึงวัดระยะจริง)
;(function () {
  function firstCard(nav) {
    const all = document.querySelectorAll('nav.admin-tabs ~ *, nav.admin-tabs ~ * *')
    for (const el of all) {
      if (el.closest('#pageHold')) continue
      const r = el.getBoundingClientRect()
      if (r.height > 20 && getComputedStyle(el).backgroundColor === 'rgb(255, 255, 255)') return el
    }
    return null
  }
  function attach() {
    const nav = document.querySelector('nav.admin-tabs')
    if (!nav) return
    // ข้อความแจ้งผล (flash) อยู่ระหว่างแท็บกับการ์ด — ย้ายเข้าไปไว้บนสุดของการ์ด แท็บจะได้ต่อกับการ์ดได้
    const flash = nav.nextElementSibling && nav.nextElementSibling.classList.contains('flash-box') ? nav.nextElementSibling : null
    if (flash) flash.style.display = 'none'
    let card = firstCard(nav)
    if (flash) {
      flash.style.display = ''
      if (card) { card.insertBefore(flash, card.firstChild); flash.classList.replace('mb-4', 'mb-3') }
      card = firstCard(nav)
    }
    if (!card || card.dataset.tabAttached) return
    const gap = card.getBoundingClientRect().top - nav.getBoundingClientRect().bottom
    if (gap < 0 || gap > 64) return // มีอย่างอื่นคั่น (เช่น ข้อความแจ้งเตือน) — คงระยะเดิม
    card.style.marginTop = (parseFloat(getComputedStyle(card).marginTop) - gap) + 'px'
    card.style.borderTopLeftRadius = '0'
    card.dataset.tabAttached = '1'
    nav.classList.add('is-attached')
  }
  document.addEventListener('page:shown', attach) // แท็บที่โหลดหน้าเดิมเข้า #main
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', attach)
  else attach()
})()
