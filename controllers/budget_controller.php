<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "get":
      $budget = new budget();
      $result = $budget->get();
      echo Util::queryToJSON($result);
    break;

    case "getAdmin":
      $budget = new budget();
      $result = $budget->getAdmin();
      echo Util::queryToJSON($result);
    break;

    case "save": 
      $budget = new budget();
      $_budget = $_POST["budget"];
      if (isset($_POST["id"]))
        echo $budget->save($_POST["id"], $_budget);
      else
        echo $budget->save(null, $_budget);
    break;

    case "chStatus":
      $id = $_POST["id"];
      $budget = new budget();
      $result = $budget->chStatus($id);
      echo Util::executeToJSON($result);
    break;
  }
?>