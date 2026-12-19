<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "get_one":
      $id = $_GET["id"];
      $project = new Project();
      $result = $project->get_one($id);
      echo Util::queryToJSON($result);
    break;

    case "get":
      $project = new Project();
      $budget_id = isset($_GET["budget_id"]) ? $_GET["budget_id"] : $_SESSION["sess_budget_id"];
      $result = $project->get($budget_id);
      echo Util::queryToJSON($result);
    break;

    case "get_dept":
      $project = new Project();
      $budget_id = isset($_GET["budget_id"]) ? $_GET["budget_id"] : $_SESSION["sess_budget_id"];
      $people_dep_id = $_GET["people_dep_id"];
      $result = $project->get_dept($people_dep_id, $budget_id);
      echo Util::queryToJSON($result);
    break;

    case "delete":
      $project = new Project();
      $id = $_POST["id"];
      $result = $project->delete($id);
      echo Util::executeToJSON($result);
    break;

    case "save":
        // id, project, money, money_use, people_dep_id, budget_id, project_type_id, project_relative_id, budget_type_id, status
      $project = new Project();
      $id = $_POST["id"];
      $p = $_POST["project"];
      $money = $_POST["money"];
      $money_use = $_POST["money_use"];
      $people_dep_id = $_POST["pd_id"];
      $budget_id = $_SESSION["sess_budget_id"];
      $status = $_POST["status"];
      if (is_null($id)) {
        echo Util::executeToJSON($project->save(null, $p, $money, $money_use, $people_dep_id, $budget_id, $status));
      }
      else {
        echo Util::executeToJSON($project->save($id, $p, $money, $money_use, $people_dep_id, $budget_id, $status));
      }
    break;
  }
?>