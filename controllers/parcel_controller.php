<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "getAdmin":
      $parcel = new Parcel();
      $result = $parcel->getAdmin();
      echo Util::queryToJSON($result);
    break;

    case "getDept":
      $people_dep_id = $_GET["people_dep_id"];
      $parcel = new Parcel();
      $result = $parcel->getDept($people_dep_id);
      echo Util::queryToJSON($result);
    break;

    case "save":
      $parcel = new Parcel();
      $id = isset($_POST["id"]) ? $_POST["id"] : null;
      $p = $_POST["parcel"];
      $detail = $_POST["detail"];
      $parcel_number = $_POST["parcel_number"];
      $price_unit = $_POST["price_unit"];
      $price_sum = $_POST["price_sum"];
      $money_type_id = $_POST["money_type_id"];
      $budget = $_POST["budget"];
      $people_dep_id = $_POST["pd_id"];
      if (is_null($id)) {
        echo Util::executeToJSON($parcel->save(null, $p, $parcel_number, $detail, $price_unit, $price_sum, $money_type_id, $budget, $people_dep_id));
      }
      else {
        echo Util::executeToJSON($parcel->save($id, $p, $parcel_number, $detail, $price_unit, $price_sum, $money_type_id, $budget, $people_dep_id));
      }
    break;

    case "delete":
      $parcel = new Parcel();
      $id = $_POST["id"];
      $result = $parcel->delete($id);
      echo Util::executeToJSON($result);
    break;
  }
?>