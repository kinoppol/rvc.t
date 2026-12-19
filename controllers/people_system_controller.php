<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {

    case "get":
      $people_system = new People_system();
      if (is_null($_GET["people_dep_id"]))
        $result = $people_system->get();
      else
        $result = $people_system->get($_GET["people_dep_id"]);
      echo Util::queryToJSON($result);
    break;

    // สำหรับอ่านการดูแลระบบ login สำหรับดูแลระบบ
    case "get_people_system_admin":
      // เข้าสู่บทบาทผู้ช่วยงานของผู้ใช้ที่เข้าสู่ระบบอยู่ (ไม่รับรหัสผู้ใช้จากฟอร์ม)
      if (!isset($_SESSION["role_main"])) Role::init();
      echo Util::executeToJSON(Role::switchTo(Role::HELPER));
    break;

    case "switch_role":
      $role = (string)($_POST["role"] ?? "");
      echo Util::executeToJSON(Role::switchTo($role === "helper" ? Role::HELPER : Role::MAIN));
    break;

    case "save":
      $pid = $_POST["pid"];
      $people_dep_id = $_POST["people_dep_id"];
      $people_system = new People_system();
      echo Util::executeToJSON($people_system->save($pid, $people_dep_id));
    break;

    case "delete":
      $id = $_POST["id"];
      $people_system = new People_system();
      echo Util::executeToJSON($people_system->delete($id));
    break;
  }
?>