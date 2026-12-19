<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {  

    // pages/teacher/personnel_item.php
    case "get_item_personnel":
      $people_id = $_SESSION["sess_id"];
      $personnel_test_item = new Personnel_test_item();
      echo Util::queryToJSON($personnel_test_item->get_item_personnel($people_id));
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