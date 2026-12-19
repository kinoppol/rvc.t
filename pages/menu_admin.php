<?php
require_once("./auto_load.php");
$systems = new System();
$res = $systems->get();
$arr_system = [];
while ($data = $res->fetch_object()) {
  array_push($arr_system, $data->people_dep_id);
}
// print_r($arr_system);
?>
<hr class="my-3 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />

<?php foreach ($_SESSION["sess_system"] as $systems): ?>

  <!-- admin -->
  <?php if ($systems["system_id"] == 0): ?>
    <h4 class="mt-5 ml-2 mb-2 text-red-900">Administrator</h4>
    <div class="border border-transparent bg-gray-100 rounded-md text-xs">
      <p class="my-2">
        <a class="link ml-4 hover:text-red-900" href="pages/super/system.php">
          <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ข้อมูลระบบ
        </a>
      </p>
      <p class="my-2">
        <a class="link ml-4 hover:text-red-900" href="pages/super/budget.php">
          <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ข้อมูลปีงบประมาณ
        </a>
      </p>
      <p class="my-2">
        <a class="link ml-4 hover:text-red-900" href="pages/super/edu.php">
          <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ข้อมูลภาคปีการศึกษา
        </a>
      </p>
      <p class="my-2">
        <a class="link ml-4 hover:text-red-900" href="pages/super/people_dep.php">
          <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> แผนก/งาน
        </a>
      </p>
      <p class="my-2">
        <a class="link ml-4 hover:text-red-900" href="pages/super/personnel.php">
          <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> บุคลากร
        </a>
      </p>
      <p class="my-2">
        <a class="link ml-4 hover:text-red-900" href="pages/admin/people_system.php?people_dep_id=<?php echo $systems["system_id"] ?>">
          <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ผู้ช่วยปฏิบัติงาน
        </a>
      </p>
    </div>
  <?php endif ?>
  <!-- admin -->

  <!-- แผนกวิชา/งาน -->
  <?php if ($systems["system_depgroup_id"] == 3): ?>
    <?php if ($systems["system"] != ""): ?>
      <h4 class="mt-5 ml-2 mb-2 text-red-900"><?php echo $systems["system"] ?></h4>
    <?php else: ?>
      <h4 class="mt-5 ml-2 mb-2 text-red-900">ผู้ช่วยปฏิบัติงาน</h4>
    <?php endif; ?>
    <div class="border border-transparent bg-gray-100 rounded-md text-xs">
      <div class="mt-1 text-gray-600">
        <?php if ($_SESSION["sess_system"][0]["level"] != 2): ?>
          <p class="my-2">
            <a class="link ml-4 hover:text-red-900" href="pages/admin/pa_item.php?people_dept_id=<?php echo $systems["system_id"] ?>">
              <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> รายงานการปฏิบัติงาน
            </a>
          </p>
          <hr class="my-3 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
        <?php endif ?>
        <p class="my-2">
          <a class="link ml-4 hover:text-red-900" href="pages/admin/project.php?people_dept_id=<?php echo $systems["system_id"] ?>">
            <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> โครงการของแผนกวิชา
          </a>
        </p>
        <p class="my-2">
          <a class="link ml-4 hover:text-red-900" href="pages/admin/parcel.php?people_dept_id=<?php echo $systems["system_id"] ?>">
            <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> พัสดุของแผนกวิชา
          </a>
        </p>
        <p class="my-2">
          <a class="link ml-4 hover:text-red-900" href="pages/admin/karuphan.php?people_dept_id=<?php echo $systems["system_id"] ?>">
            <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ครุภัณฑ์ของแผนก
          </a>
        </p>
        <hr class="my-3 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
        <p class="my-2">
          <a class="link ml-4 hover:text-red-900" href="pages/admin/people_late.php?people_dep_id=<?php echo $systems["system_id"] ?>">
            <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ข้อมูลการขาดลา
          </a>
        </p>
        <p class="my-2">
          <a class="link ml-4 hover:text-red-900" href="pages/admin/research.php?people_dep_id=<?php echo $systems["system_id"] ?>">
            <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ข้อมูลงานวิจัยนักเรียน
          </a>
        </p>
        <?php if ($systems["level"] == 1): ?>
          <p class="my-2">
            <a class="link ml-4 hover:text-red-900" href="pages/admin/people_system.php?people_dep_id=<?php echo $systems["system_id"] ?>">
              <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ผู้ช่วยปฏิบัติงาน
            </a>
          </p>
        <?php endif ?>
      </div>
    </div>
  <?php endif ?>

  <?php if ($systems["system_depgroup_id"] == 4): ?>
    <h4 class="mt-5 ml-2 mb-2 text-red-900"><?php echo $systems["system"] ?></h4>
    <div class="border border-transparent bg-gray-100 rounded-md text-xs pl-2">
      <?php if (isset($systems["level"])): ?>
        <?php if ($_SESSION["sess_system"][0]["level"] != 2): ?>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/admin/pa_item.php?people_dept_id=<?php echo $systems["system_id"] ?>">
              <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> รายงานการปฏิบัติงาน
            </a>
          </p>
          <hr class="my-3 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
        <?php endif ?>
        <p class="my-2">
          <a class="link hover:text-red-900" href="pages/admin/project.php?people_dept_id=<?php echo $systems["system_id"] ?>">
            <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> โครงการของงาน
          </a>
        </p>
        <p class="my-2">
          <a class="link hover:text-red-900" href="pages/admin/parcel.php?people_dept_id=<?php echo $systems["system_id"] ?>">
            <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> พัสดุของงาน
          </a>
        </p>
        <p class="my-2">
          <a class="link hover:text-red-900" href="pages/admin/karuphan.php?people_dept_id=<?php echo $systems["system_id"] ?>">
            <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ครุภัณฑ์ของงาน
          </a>
        </p>
        <hr class="my-3 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
        <p class="my-2">
          <a class="link hover:text-red-900" href="pages/admin/doc.php?people_dept_id=<?php echo $systems["system_id"] ?>">
            <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> เอกสารเผยแพร่
          </a>
        </p>
        <?php if ($systems["level"] == 1): ?>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/admin/people_system.php?people_dep_id=<?php echo $systems["system_id"] ?>">
              <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ผู้ช่วยปฏิบัติงาน
            </a>
          </p>
        <?php endif ?>
      <?php endif ?>

      <?php if ($systems["has_item"] == 1): ?>
        <hr class="my-3 h-px border-t-0 bg-transparent bg-gradient-to-r from-transparent via-neutral-500 to-transparent opacity-25 dark:opacity-100" />
        <p class="my-2">
          <a class="link hover:text-red-900" href="pages/admin/item.php?people_dep_id=<?php echo $systems["system_id"] ?>"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> เอกสารและตรวจสอบการส่ง</a>
        </p>
        <!-- <p class="my-2">
          <a class="link hover:text-red-900" href="pages/admin/personnel_item_summary.php?people_dep_id=<?php echo $systems["system_id"] ?>"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> สรุปการส่งเอกสาร</a>
        </p> -->
      <?php endif ?>

      <?php switch ($systems["system_id"]):

        case "325": // วัดผล 
      ?>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/eval/index.php"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> การสอบ</a>
          </p>
        <?php break;

        case "303": // บุคลากร 
        ?>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/personnel/personnel.php"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ข้อมูลบุคลากร</a>
          </p>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/personnel/people_late.php"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ข้อมูลการขาดลา</a>
          </p>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/personnel/acting.php"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> รักษาการในตำแหน่งชั่วคราว</a>
          </p>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/personnel/assessor.php"><i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> ผู้ประเมิน</a>
          </p>
        <?php break;

        case "306": // พัสดุ 
        ?>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/parcel/parcel.php">
              <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> จัดการข้อมูลพัสดุ
            </a>
          </p>
        <?php break;

        case "310": // แผนงาน 
        ?>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/plan/project.php">
              <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> จัดการข้อมูลโครงการ
            </a>
          </p>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/plan/karuphan.php">
              <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> จัดการข้อมูลครุภัณฑ์
            </a>
          </p>
        <?php break;

        case "313": // งานวิจัย 
        ?>
          <p class="my-2">
            <a class="link hover:text-red-900" href="pages/research/research.php">
              <i class="fa-solid fa-angle-right mr-1 text-slate-400"></i> งานวิจัยฯ แผนกวิชา
            </a>
          </p>
      <?php break;
      endswitch; ?>
    </div>
  <?php endif ?>


<?php endforeach ?>