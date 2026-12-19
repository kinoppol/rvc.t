<?php
require_once('../auto_load.php');

$flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

switch ($flag) {
  case "get":
    $people_dep_id = $_GET["people_dep_id"];
    $edu_id = $_GET["edu_id"];
    $item = new Item();
    $result = $item->get($people_dep_id, $edu_id);
    echo Util::queryToJSON($result);
    break;

  case "getAdmin":
    $people_dep_id = $_GET["people_dep_id"];
    $item = new Item();
    $result = $item->getAdmin($people_dep_id);
    echo Util::queryToJSON($result);
    break;

  case "save":
    $item = new Item();
    $_id = is_null($_POST["id"]) ? null : $_POST["id"];
    $_item = $_POST["item"];
    $_date_limit = $_POST["date_limit"];
    $_detail = $_POST["detail"];
    $people_dep_id = $_POST["people_dep_id"];
    echo Util::executeToJSON($item->save($_id, $_item, $_detail, $_date_limit, $people_dep_id));
    break;

  case "chStatus":
    $id = $_POST["id"];
    $item = new Item();
    $result = $item->chStatus($id);
    echo Util::executeToJSON($result);
    break;
}
