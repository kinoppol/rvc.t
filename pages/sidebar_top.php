<?php // ส่วนบนของเมนูด้านข้าง (ภาคเรียน / ปีงบประมาณ) ใช้ทั้งหน้าหลักและหน้าผู้ดูแลระบบ ?>
<div class="mb-2 text-center text-gray-800 border-gray-900">
  <p><i class="fa-solid fa-calendar-days mr-2 text-red-900"></i>ภาคเรียน <?php echo htmlspecialchars((string)($_SESSION['sess_edu'] ?? "-")) ?></p>
  <p><i class="fa-solid fa-coins mr-2 text-red-900"></i>งปม. <?php echo htmlspecialchars((string)($_SESSION['sess_budget'] ?? "-")) ?></p>
</div>
