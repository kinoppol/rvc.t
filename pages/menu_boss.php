<?php
  require_once("./auto_load.php");
?>

<h4 class="ml-2 mt-5 mb-2 text-red-900"><i class="fa-solid fa-user-tie fa-fw mr-1"></i><?php echo $_SESSION["sess_boss_name"]?></h4>
<div class="border border-transparent bg-gray-100 rounded-md text-xs pl-2">
  <div class="mt-1 text-gray-600">
    <p class="my-2"><a class="link hover:text-red-900" href="pages/boss/personnel.php"><i class="fa-solid fa-id-card fa-fw mr-1 text-slate-500"></i> บุคลากร</a></p>
  </div>
  <div class="mt-1 text-gray-600">
    <p class="my-2"><a class="link hover:text-red-900" href="pages/boss/project.php"><i class="fa-solid fa-diagram-project fa-fw mr-1 text-slate-500"></i> โครงการ</a></p>
  </div>
  <div class="mt-1 text-gray-600">
    <p class="my-2"><a class="link hover:text-red-900" href="pages/boss/pacel.php"><i class="fa-solid fa-boxes-stacked fa-fw mr-1 text-slate-500"></i> พัสดุ</a></p>
  </div>
  <div class="mt-1 text-gray-600">
    <p class="my-2"><a class="link hover:text-red-900" href="pages/boss/people_late.php"><i class="fa-solid fa-calendar-xmark fa-fw mr-1 text-slate-500"></i> วันขาด ลา ไปราชการ</a></p>
  </div>
  <?php if (isset($_SESSION["sess_boss_dep_id"]) && $_SESSION["sess_boss_dep_id"] != 1): ?>
    <hr class="my-3 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
    <?php if ($_SESSION["sess_boss_dep_id"] == 2): ?>
    <div class="mt-1 text-gray-600">
      <p class="my-2"><a class="link hover:text-red-900" href="pages/boss/head_dept_item.php"><i class="fa-solid fa-file-circle-check fa-fw mr-1 text-slate-500"></i> เอกสารการประเมิน หน.แผนกวิชา</a></p>
    </div>
    <?php else: ?>
      <div class="mt-1 text-gray-600">
       <p class="my-2"><a class="link hover:text-red-900" href="pages/boss/head_job_item.php"><i class="fa-solid fa-file-circle-check fa-fw mr-1 text-slate-500"></i> เอกสารการประเมิน หน.งาน</a></p>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>