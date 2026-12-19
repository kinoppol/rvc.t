<hr class="my-3 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
<h4 class="mt-5 ml-2 mb-2 text-red-900"><i class="fa-solid fa-shield-halved fa-fw mr-1"></i>ผู้ดูแลระบบ</h4>
<div class="border border-transparent bg-gray-100 rounded-md text-xs">
  <?php foreach (AdminNav::SECTIONS as $navKey => $navSec): ?>
    <p class="my-2">
      <a class="ml-4 hover:text-red-900" href="system/?p=<?php echo AdminNav::firstTab($navKey) ?>">
        <i class="fa-solid <?php echo $navSec["icon"] ?> fa-fw mr-1 text-slate-500"></i> <?php echo htmlspecialchars($navSec["label"]) ?>
      </a>
    </p>
  <?php endforeach ?>
</div>
