/**
 * กลุ่มเมนูด้านข้าง (ใช้ทั้งหน้าหลักและหน้าผู้ดูแลระบบ ให้ทำงานแบบเดียวกัน)
 * - คลิกหัวข้อเพื่อยุบ/กาง และจำไว้ใน localStorage
 * - กลุ่มที่มีหน้าที่เปิดอยู่ (ลิงก์ .menu-active) กางเสมอ
 * - กลุ่มที่ยังไม่เคยกาง/ยุบ: ยุบไว้
 * ไม่ต้องใช้ jQuery
 */
(function () {
  const KEY = 'menuGroups'
  let ready = false
  let groups = []

  function load() {
    try { return JSON.parse(localStorage.getItem(KEY) || '{}') || {} } catch (e) { return {} }
  }
  function save(state) {
    try { localStorage.setItem(KEY, JSON.stringify(state)) } catch (e) {}
  }
  function keyOf(head) {
    return head.textContent.replace(/\s+/g, ' ').trim()
  }
  function setOpen(g, open) {
    g.head.setAttribute('aria-expanded', open ? 'true' : 'false')
    const icon = g.head.querySelector('.menu-chevron')
    if (icon) icon.style.transform = open ? '' : 'rotate(-90deg)'
    g.body.forEach(function (b) { b.style.display = open ? '' : 'none' })
  }

  /** กางกลุ่มที่มีลิงก์ที่เปิดอยู่ */
  function openActive() {
    groups.forEach(function (g) {
      if (g.body.some(function (b) { return b.querySelector('.menu-active') })) setOpen(g, true)
    })
  }

  /** ทำเครื่องหมายลิงก์ของหน้าที่เปิดอยู่ แล้วกางกลุ่มของลิงก์นั้น */
  function markActive(link) {
    const sidebar = document.getElementById('sidebar')
    if (!sidebar) return
    sidebar.querySelectorAll('.menu-active').forEach(function (a) { a.classList.remove('menu-active', 'font-bold', 'text-red-900') })
    // เฉพาะลิงก์ในเมนูด้านข้าง — ลิงก์อื่น (เช่น "Teacher@RVC" บนหัวเว็บ) ไม่ใช่เมนู จึงไม่ทำเป็นสีแดง
    if (link && sidebar.contains(link)) link.classList.add('menu-active', 'font-bold', 'text-red-900')
    openActive()
  }

  function init() {
    const sidebar = document.getElementById('sidebar')
    if (ready || !sidebar || getComputedStyle(sidebar).display === 'none') return
    ready = true
    const state = load()
    groups = []
    sidebar.querySelectorAll('.text-red-900.mt-5').forEach(function (head) {
      const body = head.nextElementSibling
      if (!body || !body.classList.contains('bg-gray-100')) return
      // หัวข้อว่าง (ระบบที่ไม่มีชื่อ) ให้รวมเข้ากับกลุ่มก่อนหน้า
      if (head.textContent.trim() === '' && groups.length) {
        head.style.display = 'none'
        body.classList.add('mt-3')
        groups[groups.length - 1].body.push(body)
        return
      }
      head.classList.add('menu-group-head', 'cursor-pointer', 'select-none', 'flex', 'items-center', 'justify-between', 'pr-2')
      head.setAttribute('role', 'button')
      head.setAttribute('tabindex', '0')
      const label = document.createElement('span')
      while (head.firstChild) label.appendChild(head.firstChild)
      head.appendChild(label)
      head.insertAdjacentHTML('beforeend', '<i class="menu-chevron fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform"></i>')
      const g = { head: head, body: [body], key: keyOf(head) }
      groups.push(g)
      const toggle = function () {
        const open = g.head.getAttribute('aria-expanded') !== 'true'
        setOpen(g, open)
        const s = load(); s[g.key] = open; save(s)
      }
      head.addEventListener('click', toggle)
      head.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle() }
      })
    })
    groups.forEach(function (g) { setOpen(g, state[g.key] === true) })
    openActive()
  }

  window.MenuGroups = { init: init, markActive: markActive }
  // โหลดไฟล์นี้ต่อจาก </aside>: ยุบ/กางกลุ่มทันทีก่อนเบราว์เซอร์วาดหน้า จะได้ไม่กระพริบ
  if (document.getElementById('sidebar')) init()
  else document.addEventListener('DOMContentLoaded', init)
})()
