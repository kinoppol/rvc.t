// ภาพเคลื่อนไหวระหว่างรอ (ฟอร์มที่มี data-busy-overlay) และกล่องยืนยัน (data-confirm-click)
(function () {
  let overlay, timer, stepTimer;

  function build() {
    overlay = document.createElement('div');
    overlay.className = 'busy-overlay';
    overlay.hidden = true;
    overlay.setAttribute('role', 'alertdialog');
    overlay.setAttribute('aria-live', 'polite');
    overlay.innerHTML =
      '<div class="busy-box">' +
        '<div class="busy-spin" aria-hidden="true"></div>' +
        '<p class="busy-title"></p>' +
        '<div class="busy-step"></div>' +
        '<div class="busy-bar" aria-hidden="true"></div>' +
        '<div class="busy-meta">ผ่านไป <span class="busy-time">0:00</span> นาที</div>' +
        '<div class="busy-warn">กรุณาอย่าปิดหรือรีเฟรชหน้านี้จนกว่าจะเสร็จ</div>' +
      '</div>';
    document.body.appendChild(overlay);
  }

  function show(form) {
    if (!overlay) build();
    const steps = (form.dataset.busySteps || 'กำลังดำเนินการ').split('|');
    const stepEl = overlay.querySelector('.busy-step');
    const timeEl = overlay.querySelector('.busy-time');
    const warnEl = overlay.querySelector('.busy-warn');
    overlay.querySelector('.busy-title').textContent = form.dataset.busyOverlay || 'กำลังดำเนินการ';
    stepEl.textContent = steps[0] + '…';
    warnEl.textContent = 'กรุณาอย่าปิดหรือรีเฟรชหน้านี้จนกว่าจะเสร็จ';
    overlay.hidden = false;

    const start = Date.now();
    let i = 0;
    timer = setInterval(function () {
      const s = Math.floor((Date.now() - start) / 1000);
      timeEl.textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
      if (s === 90) warnEl.textContent = 'ใช้เวลานานกว่าปกติ (เครือข่ายช้าหรือ migration ใหญ่) — ระบบยังทำงานอยู่ กรุณารอ';
      if (s === 320) warnEl.textContent = 'เกินเวลาที่กำหนด หากหน้าไม่เปลี่ยนให้เปิดหน้านี้ใหม่เพื่อดูผลล่าสุด';
    }, 1000);
    stepTimer = setInterval(function () {
      if (i >= steps.length - 1) return;
      i++;
      stepEl.classList.add('is-fading');
      setTimeout(function () {
        stepEl.textContent = steps[i] + '…';
        stepEl.classList.remove('is-fading');
      }, 300);
    }, 6000);

    form.querySelectorAll('button, input[type=submit]').forEach(function (b) { b.disabled = true; });
  }

  function hide() {
    clearInterval(timer); clearInterval(stepTimer);
    if (overlay) overlay.hidden = true;
    document.querySelectorAll('form[data-busy-overlay] [disabled]').forEach(function (b) { b.disabled = false; });
  }

  // กล่องยืนยันก่อนส่งฟอร์ม
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-confirm-click]');
    if (btn && !window.confirm(btn.getAttribute('data-confirm-click'))) {
      e.preventDefault();
      e.stopPropagation();
    }
  }, true);

  document.addEventListener('submit', function (e) {
    const form = e.target.closest('form[data-busy-overlay]');
    if (!form) return;
    setTimeout(function () { if (!e.defaultPrevented) show(form); }, 0);
  });

  window.addEventListener('pageshow', function (e) { if (e.persisted) hide(); });
})();
