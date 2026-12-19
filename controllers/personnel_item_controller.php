<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {  

    // pages/teacher/personnel_item.php
    case "get_item_personnel":
      $people_id = $_SESSION["sess_id"];
      $item_id = isset($_GET["item_id"]) ? $_GET["item_id"] : null;
      $personnel_item = new Personnel_item();
      echo Util::queryToJSON($personnel_item->get_item_personnel($people_id, $item_id));
    break;

    // รายงานเอกสารสรุป
    // teacher/personnel_item_summary.php
    case "get_item_personnel_summary":
      $people_id = $_SESSION["sess_id"];
      $edu_id = isset($_GET["edu_id"]) ? $_GET["edu_id"] : $_SESSION["sess_edu_id"];

      $item = new Item();
      $res_item = $item->get(null, $edu_id);
      $json = ["success" => false];
      $personnel_item = new Personnel_item();
      if ($res_item->num_rows != 0):
        $json = ["success" => true, "data" => []];
        
        while ($data = $res_item->fetch_object()):
          $obj = new stdClass();
          $id = $data->item_id;
          $obj->item_id = $id;
          $obj->item = $data->item;
          $obj->people_dep_name = $data->people_dep_name;
          $obj->detail = $data->detail;
          $obj->date_limit = $data->date_limit;

          $res_personnel_item = $personnel_item->get_item_personnel_summary($people_id, $id);
          if ($res_personnel_item->num_rows > 0):
            while ($data2 = $res_personnel_item->fetch_object()):
              $obj->people_name = $data2->people_name;
              $obj->people_surname = $data2->people_surname;
              $obj->title = $data2->title;
              $obj->url   = $data2->url;
              $obj->dt    = $data2->dt;
              $obj->step  = $data2->step;
              array_push($json["data"], $obj);
              $obj = new stdClass();
              $id = $data->item_id;
              $obj->item_id = $id;
              $obj->item = $data->item;
              $obj->people_dep_name = $data->people_dep_name;
              $obj->detail = $data->detail;
              $obj->date_limit = $data->date_limit;
            endwhile;
          else:
            $obj->people_name = null;
            $obj->people_surname = null;
            $obj->title = null;
            $obj->url   = null;             
            $obj->dt    = null;
            $obj->step  = null;
            array_push($json["data"], $obj);
          endif;
        endwhile;
      endif;
      echo json_encode($json, JSON_NUMERIC_CHECK);
    break;

    // pages/admin/personnel_item.php
    // อ่านค่าตามรหัสรายการ
    case "get_personnel_item_admin":
      $item_id = $_GET["item_id"] == null ? null : $_GET["item_id"];
      $edu_id = $_SESSION["sess_edu_id"];
      $personnel_item = new Personnel_item();
      echo Util::queryToJSON($personnel_item->get_personnel_item_admin($item_id, $edu_id));
    break;

    // pages/admin/personnel_item_summary.php
    // อ่านค่าตามรหัสแผนกวิชา
    case "get_personnel_item_per_dept_admin":
      $people_dep_id = $_GET["people_dep_id"];
      $edu_id = $_SESSION["sess_edu_id"];
      $personnel_item = new Personnel_item();
      echo Util::queryToJSON($personnel_item->get_personnel_item_per_dept_admin($people_dep_id, $edu_id));
    break;

    case "ch_stepUp":
      $id = $_POST["id"];
      $personnel_item = new Personnel_item();
      echo Util::executeToJSON($personnel_item->ch_stepUp($id));
    break;

    case "ch_stepDown":
      $id = $_POST["id"];
      $personnel_item = new Personnel_item();
      echo Util::executeToJSON($personnel_item->ch_stepDown($id));
    break;

    case "save":
      $personnel_item = new Personnel_item();
      $_edu_id = $_SESSION["sess_edu_id"];
      $_item_id = $_POST["item_id"];
      $_people_id = $_SESSION["sess_id"];
      $_title = $_POST["title"];
      $_url = $_POST["url"];

      if (!isset($_POST["id"]))
        echo Util::executeToJSON($personnel_item->save(null, $_edu_id, $_item_id, $_people_id, $_title, $_url));
      else
        echo Util::executeToJSON($personnel_item->save($_POST["id"], $_edu_id, $_item_id, $_people_id, $_title, $_url));
    break;

    case "delete":
      $id = $_POST["id"];
      $personnel_item = new Personnel_item();
      $result = $personnel_item->delete($id);
      echo Util::executeToJSON($result);
    break;
  }
?>