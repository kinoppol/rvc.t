<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "getAdmin":
      $plan = new Plan();
      $plan_id = isset($_GET["plan_id"]) ? $_GET["plan_id"] : null;
      $budget_id = isset($_GET["budget_id"]) ? $_GET["budget_id"] : $_SESSION["sess_budget_id"];
      $result = $plan->getAdmin($budget_id, $plan_id);
      echo Util::queryToJSON($result);
    break;

    case "getDept":
      $people_dep_id = $_GET["people_dep_id"];
      $plan = new Plan();
      $result = $plan->getDept($people_dep_id);
      echo Util::queryToJSON($result);
    break;
  }
?>