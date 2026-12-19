<?php
require_once('../auto_load.php');

$flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

switch ($flag) {

  // อ่านค่าหัวข้อเอกสารที่ใช้สำหรับเว็บไซต์ PA
  // /pages/assessor/assess.php
  // ต้องปรับเนื่องจากตอนนี้เป็นการ Fix รหัสรายการ
  case "get_pa":
    $json = ["success" => true, "data" => []];
    
    // ตอนนี้กำหนด item_id ก่อน
    $pa_item = 27;
    $report_item = 54;
    
    // 1. อ่านประเภทผู้ประเมิน
    if (isset($_SESSION["sess_assessor_type"]) && $_SESSION["sess_assessor_type"] == 1) {
      $people_dep_ids = $_SESSION["sess_people_dep_id"];
      $people_dep_id_array = explode(",", $people_dep_ids);
    }

    // 2. อ่านคนในแผนกวิชา
    $people = new People();
    $people_item = new People_item();
    $res_people = isset($people_dep_ids) ? $people->get_people_pro7_10($people_dep_ids) : $people->get_people_pro7_10();
    if ($res_people->num_rows != 0):
      while ($data_people = $res_people->fetch_object()):
        $people_id = $data_people->people_id;
        $obj = new stdClass();
        $obj->people_dep_id = $data_people->people_dep_id;
        $obj->people_dep_name = $data_people->people_dep_name;
        $obj->people_name = $data_people->people_name . " " . $data_people->people_surname;

        $resPA = $people_item->get_item_pa($people_id, $pa_item);
        if ($resPA->num_rows > 0):
          $dataPA = $resPA->fetch_object();
          $obj->urlPA = $dataPA->url;
        else:
          $obj->urlPA = '-';
        endif;

        $resReport = $people_item->get_item_pa($people_id, $report_item);
        if ($resReport->num_rows > 0):
          $dataReport = $resReport->fetch_object();
          $obj->urlReport = $dataReport->url;
        else:
          $obj->urlReport = '-';
        endif;
        array_push($json["data"], $obj);
      endwhile;
    endif;

    echo json_encode($json, JSON_NUMERIC_CHECK);
    break;

  // pages/teacher/personnel_item.php
  case "get_item_personnel":
    $people_id = $_SESSION["sess_id"];
    $item_id = isset($_GET["item_id"]) ? $_GET["item_id"] : null;
    $people_item = new People_item();
    echo Util::queryToJSON($people_item->get_item_personnel($people_id, $item_id));
    break;

  // pages/employee/employee_item.php
  case "get_employee_item":
    $item = new Item();
    $item_id = $item->get_site_system_id(3);  // อ่านรหัส
    $people_item = new People_item();
    echo Util::queryToJSON($people_item->get_employee_item($item_id));
    break;

  // pages/assess/employee_item.php
  case "get_employee_item_admin":
    $item = new Item();
    $item_id = $item->get_site_system_id(3);  // อ่านรหัส
    $people_item = new People_item();
    echo Util::queryToJSON($people_item->get_employee_item_admin($item_id));
    break;

  // อ่านข้อมูลตามหัวหน้าแผนก
  // pages/boss/head_dept_item.php
  case "get_item_head_dept":
    $item = new Item();
    $item_id = $item->get_item_type3();  // อ่านรหัส
    $people_item = new People_item();
    echo Util::queryToJSON($people_item->get_item_head_dept($item_id));
    break;

  // อ่านข้อมูลตามบุคลากรในแผนก
  // pages/admin/pa_item.php
  case "get_item_dept":
    $item = new Item();
    $item_id = $item->get_site_system_id(2);  // อ่านรหัส
    $people_dep_id = $_GET["people_dep_id"];
    $people_item = new People_item();
    echo Util::queryToJSON($people_item->get_item_dept($item_id, $people_dep_id));
    break;

  // อ่านข้อมูลเจ้าหน้าที่ในงาน
  // pages/admin/pa_item_job.php
  case "get_item_job":
    $item = new Item();
    $item_id = $item->get_site_system_id(3);  // อ่านรหัส
    $people_dep_id = $_GET["people_dep_id"];
    $people_item = new People_item();
    echo Util::queryToJSON($people_item->get_item_job($item_id, $people_dep_id));
    break;

  // ส่งเอกสารตามหัวข้อสำหรับครู ประจำภาคปัจจุบัน
  // teacher/personnel_item_send.php
  // การ์ด "สิ่งที่ต้องทำ" หน้าแรกของครู: รายการที่ยังไม่ส่ง พร้อมจำนวนวันถึงกำหนด
  // pages/home.php
  case "get_todo":
    $json = ["success" => false, "data" => []];
    if (!empty($_SESSION["logged_in"]) && !empty($_SESSION["sess_teacher"]) && !empty($_SESSION["sess_edu_id"])):
      $res = (new Item())->todo($_SESSION["sess_id"], $_SESSION["sess_edu_id"]);
      $today = new DateTimeImmutable("today");
      $json["success"] = true;
      while ($r = $res->fetch_object()):
        $days = null;
        if (!empty($r->date_limit) && $r->date_limit !== "0000-00-00"):
          $days = (int) $today->diff(new DateTimeImmutable(substr($r->date_limit, 0, 10)))->format("%r%a");
        endif;
        $json["data"][] = ["item_id" => (int) $r->item_id, "item" => $r->item, "dep" => $r->people_dep_name,
          "date_limit" => $days === null ? null : substr($r->date_limit, 0, 10), "days" => $days];
      endwhile;
    endif;
    echo json_encode($json);
    break;

  case "get_item_send":
    $people_id = $_SESSION["sess_id"];
    $edu_id = $_SESSION["sess_edu_id"];

    $item = new Item();
    $res_item = $item->get(null, $edu_id);

    $json = ["success" => false];
    if ($res_item->num_rows > 0):
      $json = ["success" => true, "data" => []];
      while ($data = $res_item->fetch_object()):
        $obj = new stdClass();
        // echo $data->item_id;
        $obj->edu = $data->edu;
        $obj->item_id = $data->item_id;
        $obj->item = $data->item;
        $obj->people_dep_name = $data->people_dep_name;
        $obj->date_limit = $data->date_limit;
        $obj->detail = $data->detail;
        $people_item = new People_item();
        $res_people_item = $people_item->get_item_personnel($people_id, $data->item_id);
        if ($res_people_item->num_rows > 0):
          $obj->is_send = 1;
        else:
          $obj->is_send = 0;
        endif;
        array_push($json["data"], $obj);
      endwhile;
    endif;

    echo json_encode($json, JSON_NUMERIC_CHECK);
    break;

  // รายงานเอกสารสรุป
  // teacher/personnel_item_report.php
  case "get_item_personnel_report":
    $people_id = $_SESSION["sess_id"];
    $people_item = new People_item();
    echo Util::queryToJSON($people_item->get_item_personnel($people_id, null));
    break;

  // pages/admin/personnel_item.php
  // อ่านค่าตามรหัสรายการ
  case "get_personnel_item_admin":
    $item_id = $_GET["item_id"] == null ? null : $_GET["item_id"];
    // $edu_id = $_SESSION["sess_edu_id"];
    $people_item = new People_item();
    echo Util::queryToJSON($people_item->get_personnel_item_admin($item_id));
    break;

  // pages/admin/personnel_item_summary.php
  // อ่านค่าตามรหัสแผนกวิชา
  case "get_personnel_item_per_dept_admin":
    $owner = Role::system($_GET["people_dep_id"] ?? "") ? $_GET["people_dep_id"] : ($_SESSION["sess_system"][0]["system_id"] ?? 0);
    $edu_id = $_SESSION["sess_edu_id"];

    $item = new Item();
    $res_item = $item->get($owner, $edu_id);
    echo $res_item->num_rows;

    // อ่านข้อมูลตามแผนกวิชา
    $people_dep_id = $_GET["people_dep_id"];
    $people_item = new People_item();
    $res = $people_item->get_personnel_item_per_dept_admin($people_dep_id, $owner);
    if ($res->num_rows == 0) {
      return Util::jsonFalse();
    }
    $json = ["success" => true, "data" => []];
    while ($data = $res->fetch_object()) {
    }
    //echo Util::queryToJSON($people_item->get_personnel_item_per_dept_admin($people_dep_id, $owner));
    break;

  case "ch_stepUp":
    $id = $_POST["id"];
    $people_item = new People_item();
    echo Util::executeToJSON($people_item->ch_stepUp($id));
    break;

  case "ch_stepDown":
    $id = $_POST["id"];
    $people_item = new People_item();
    echo Util::executeToJSON($people_item->ch_stepDown($id));
    break;

  case "save":
    $people_item = new People_item();
    $_edu_id = $_SESSION["sess_edu_id"];
    $_item_id = $_POST["item_id"];
    $_people_id = $_SESSION["sess_id"];
    $_title = $_POST["title"];
    $_url = Security::safeUrl($_POST["url"] ?? "");
    if ($_url === "") {
      echo json_encode(["success" => false, "message" => "ลิงก์ต้องขึ้นต้นด้วย http:// หรือ https://"]);
      break;
    }

    if (!isset($_POST["id"]))
      echo Util::executeToJSON($people_item->save(null, $_edu_id, $_item_id, $_people_id, $_title, $_url));
    else
      echo Util::executeToJSON($people_item->save($_POST["id"], $_edu_id, $_item_id, $_people_id, $_title, $_url));
    break;

  case "delete":
    $id = $_POST["id"];
    $people_item = new People_item();
    // ผู้ใช้ทั่วไปลบได้เฉพาะเอกสารของตัวเอง ผู้ดูแลลบได้ทุกรายการ
    $result = $people_item->delete($id, Security::isAdmin() ? null : ($_SESSION["sess_id"] ?? ""));
    echo Util::executeToJSON($result);
    break;
}
