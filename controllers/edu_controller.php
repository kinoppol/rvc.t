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
      $rows = [];
      foreach ($edu->getAdmin()->fetch_all(MYSQLI_ASSOC) as $r) {
        [$r["range_start"], $r["range_end"], $r["range_estimated"]] = Edu::range($r["edu"], $r["startdate"] ?? null, $r["enddate"] ?? null);
        $rows[] = $r;
      }
      echo json_encode(["success" => count($rows) > 0, "data" => $rows, "has_dates" => $edu->hasDates()]);
    break;

    case "save": 
      $edu = new Edu();
      $budget_id = $_SESSION["sess_budget_id"];
      $_edu = $_POST["edu"];
      $date = fn($k) => (isset($_POST[$k]) && preg_match('~^\d{4}-\d{2}-\d{2}$~', $_POST[$k])) ? $_POST[$k] : null;
      [$sd, $ed] = [$date("startdate"), $date("enddate")];
      if ($sd && $ed && $sd > $ed) { echo json_encode(["success" => false, "message" => "วันเริ่มต้องไม่หลังวันสิ้นสุด"]); break; }
      echo $edu->save(isset($_POST["id"]) ? $_POST["id"] : null, $_edu, $budget_id, $sd, $ed);
    break;

    case "chStatus":
      $id = $_POST["id"];
      $edu = new Edu();
      $result = $edu->chStatus($id);
      echo Util::executeToJSON($result);
    break;
  }
?>