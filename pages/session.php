<?php
  require_once("../auto_load.php");
?>

<div class="mt-5 py-8 px-8 max-w-lg mx-auto bg-white rounded-xl shadow-lg space-y-2 sm:py-4 sm:flex sm:items-center sm:space-y-0 sm:space-x-6">
  <div class="text-center space-y-2 space-x-3 sm:text-left">
    <div class="space-y-0.5">
    <?php
      echo "<pre class='text-xs'>";
        print_r($_SESSION);
      echo "</pre>";
    ?>
    </div>
  </div>
</div>