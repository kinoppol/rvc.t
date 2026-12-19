/**
 * เปิด/ปิดเมนูด้านข้างด้วยปุ่ม ☰ (ใช้ทั้งหน้าหลักและหน้าผู้ดูแลระบบ) — โหลดต่อจาก </aside> เพื่อให้ตั้งสถานะก่อนวาดหน้า
 * จอใหญ่: พับเก็บ/แสดง และจำไว้ · จอเล็ก: ลิ้นชักเลื่อนทับเนื้อหา
 */
const mqMobile = window.matchMedia('(max-width: 767.98px)')
function isMobile() { return mqMobile.matches }
function sidebarShown() {
  return isMobile() ? document.body.classList.contains('sidebar-open') : !document.body.classList.contains('sidebar-collapsed')
}
function syncHamburger() {
  const b = document.getElementById('btnHamburger')
  if (b) b.setAttribute('aria-expanded', sidebarShown() ? 'true' : 'false')
}
function setSidebar(show) {
  if (isMobile()) {
    document.body.classList.toggle('sidebar-open', show)
  } else {
    document.body.classList.toggle('sidebar-collapsed', !show)
    try { localStorage.setItem('sidebarCollapsed', show ? '0' : '1') } catch (e) {}
  }
  syncHamburger()
  if (show && window.MenuGroups) setTimeout(MenuGroups.init, 0)
}
try { if (localStorage.getItem('sidebarCollapsed') === '1') document.body.classList.add('sidebar-collapsed') } catch (e) {}
mqMobile.addEventListener('change', function () { document.body.classList.remove('sidebar-open'); syncHamburger() })
document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && isMobile() && sidebarShown()) setSidebar(false) })
;(function () {
  const b = document.getElementById('btnHamburger')
  if (b) b.addEventListener('click', function () { setSidebar(!sidebarShown()) })
  const bd = document.getElementById('sidebarBackdrop')
  if (bd) bd.addEventListener('click', function () { setSidebar(false) })
  syncHamburger()
})()

// การเปลี่ยนหน้าแบบ view transition (shell.css) ถ้าถูกยกเลิก (เช่น แท็บไม่ได้แสดงอยู่) หน้าก็เปลี่ยนตามปกติ — ไม่ต้องแจ้ง error
;['pagereveal', 'pageswap'].forEach(function (ev) {
  window.addEventListener(ev, function (e) {
    const vt = e.viewTransition
    if (vt) [vt.ready, vt.finished, vt.updateCallbackDone].forEach(function (p) { if (p) p.catch(function () {}) })
  })
})
