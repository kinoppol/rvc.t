<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "get":
      $edu = new Edu();
      $result = $edu->get();
      echo Util::queryToJSON($result);
    break;

    case "getAdmin":
      $edu = new Edu();
      $result = $edu->getAdmin();
      echo Util::queryToJSON($result);
    break;

    case "save": 
      $edu = new Edu();
      $budget_id = $_SESSION["sess_budget_id"];
      $_edu = $_POST["edu"];
      if (isset($_POST["id"]))
        echo $edu->save($_POST["id"], $_edu, $budget_id);
      else
        echo $edu->save(null, $_edu, $budget_id);
    break;

    case "chStatus":
      $id = $_POST["id"];
      $edu = new Edu();
      $result = $edu->chStatus($id);
      echo Util::executeToJSON($result);
    break;
  }
?>