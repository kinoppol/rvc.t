<?php require_once("./auth.php") ?>

<div class="flex flex-col justify-center">

  <div class="flex flex-col space-y-8 justify-center items-center">
    <div class="w-full rounded-md shadow-md px-4 py-8 bg-white">
      <h2 class="text-center text-slate-500">งานวัดผลและประเมินผล</h2>

      <div id="nodata" class="text-center text-slate-500 hidden mb-3">--- หมดข้อมูล ---</div>

      <div class="flex flex-row my-4">
        <div class="basis-4/5">
          <table id="iTable" class="stripe row-border mx-auto w-full text-slate-500 mb-3 text-xs"></table>
        </div>
        <div class="basis-1/5 px-4 my-3 text-center">
          <ul class="text-left text-xs my-3">
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="1" data-group_col="2"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> เปิดปิดระบบสอบ</span></li>
            <li class="py-1"><span class="typelink cursor-pointer text-blue-600 hover:text-red-800" data-id="2" data-group_col="2"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ข้อสอบ</span></li>
          </ul>
        </div>
      </div>
    </div>
  </div>

</div>