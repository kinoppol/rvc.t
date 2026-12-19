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
    // เดิมใช้สลับบทบาทครู/ผู้ช่วยงาน — ตอนนี้รวมสิทธิ์ทั้งหมดไว้ตั้งแต่เข้าสู่ระบบแล้ว
    case "get_people_system_admin":
    case "switch_role":
      echo Util::executeToJSON(true);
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