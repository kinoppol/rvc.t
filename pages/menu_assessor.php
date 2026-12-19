<div class="mt-5 ml-2 mb-2 text-red-900"><i class="fa-solid fa-star-half-stroke fa-fw mr-1"></i>การประเมิน</div>

<div class="border border-transparent bg-gray-100 rounded-md text-xs">
  <p class="my-2">
    <?php if (isset($_SESSION["sess_assessor_type"]) && ($_SESSION["sess_assessor_type"] == 0 || $_SESSION["sess_assessor_type"] == 1) ): ?>
      <a class="link ml-2 hover:text-red-900" href="pages/assessor/assess.php">
        <i class="fa-solid fa-clipboard-check fa-fw mr-1 text-slate-500"></i>  ผู้รับการประเมิน PA
      </a>
      <?php elseif (isset($_SESSION["sess_assessor_type"]) && $_SESSION["sess_assessor_type"] == 2): ?>
        <a class="link ml-2 hover:text-red-900" href="pages/assessor/employee_item.php">
          <i class="fa-solid fa-clipboard-list fa-fw mr-1 text-slate-500"></i>  ผู้รับการประเมิน
        </a>
    <?php endif ?>
  </p>
</div>