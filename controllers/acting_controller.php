<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "get":
      $acting = new Acting();
      echo Util::queryToJSON($acting->get());
    break;

    case "get_limit":
      $acting = new Acting();
      echo Util::queryToJSON($acting->get_limit(5));
    break;

    case "save":
      $acting = new Acting();
      $id = isset($_POST["id"]) ? $_POST["id"] : null;
      $people_id = $_POST["people_id"];
      $people_dep_id = $_POST["people_dep_id"];
      $startdate = $_POST["startdate"];
      $enddate = $_POST["enddate"];
      $detail = $_POST["detail"];

      if (is_null($id)): 
        echo Util::executeToJSON($acting->save(null, $people_dep_id, $people_id, $startdate, $enddate, $detail));
      else:
        echo Util::executeToJSON($acting->save($id, $people_dep_id, $people_id, $startdate, $enddate, $detail));
      endif;
    break;

    case "delete":
      $id = $_POST["id"];
      $acting = new Acting();
      echo Util::executeToJSON($acting->delete($id));
    break;
  }
?>