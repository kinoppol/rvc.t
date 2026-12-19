// แท็บหน้าผู้ดูแลระบบ: ระยะห่างจัดด้วย CSS/HTML แล้ว (shell.css .tab-panel) — ตรงนี้แค่ทำมุมซ้ายบนของการ์ดแรก
// ในแท็บที่โหลดหน้าเดิมเข้า #main ให้เป็นมุมตรง ต่อกับแท็บ
;(function () {
  function squareCorner() {
    const panel = document.querySelector('.tab-panel')
    if (!panel) return
    for (const el of panel.querySelectorAll('#main *')) {
      if (el.offsetHeight > 20 && getComputedStyle(el).backgroundColor === 'rgb(255, 255, 255)') {
        el.style.borderTopLeftRadius = '0'
        return
      }
    }
  }
  document.addEventListener('page:shown', squareCorner)
})()
