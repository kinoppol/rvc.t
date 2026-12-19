<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "get_one":
      $id = $_GET["id"];
      $karuphan = new Karuphan();
      $result = $karuphan->get_one($id);
      echo Util::queryToJSON($result);
    break;

    case "get":
      $karuphan = new Karuphan();
      $budget_id = isset($_GET["budget_id"]) ? $_GET["budget_id"] : $_SESSION["sess_budget_id"];
      $result = $karuphan->get($budget_id);
      echo Util::queryToJSON($result);
    break;

    case "get_dept":
      $karuphan = new Karuphan();
      $budget_id = isset($_GET["budget_id"]) ? $_GET["budget_id"] : $_SESSION["sess_budget_id"];
      $people_dep_id = $_GET["people_dep_id"];
      $result = $karuphan->get_dept($people_dep_id, $budget_id);
      echo Util::queryToJSON($result);
    break;

    case "delete":
      $karuphan = new Karuphan();
      $id = $_POST["id"];
      $result = $karuphan->delete($id);
      echo Util::executeToJSON($result);
    break;

    case "save":
      $karuphan = new Karuphan();
      $id = $_POST["id"];
      $k = $_POST["karuphan"];
      $money = $_POST["money"];
      $money_approve = $_POST["money_approve"];
      $money_use = $_POST["money_use"];
      $people_dep_id = $_POST["pd_id"];
      $budget_id = $_SESSION["sess_budget_id"];
      if (is_null($id)) {
        echo Util::executeToJSON($karuphan->save(null, $k, $money, $money_approve, $money_use, $people_dep_id, $budget_id));
      }
      else {
        echo Util::executeToJSON($karuphan->save($id, $k, $money, $money_approve, $money_use, $people_dep_id, $budget_id));
      }
    break;
  }
?>