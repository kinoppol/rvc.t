<?php
require_once('../auto_load.php');

$flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

switch ($flag) {
  case "get_people_late":

    $rmsOnline = Util::isRMSAvailible();
    if ($rmsOnline) {
      $people_late = new Rms();
    } else {
      $people_late = new People_late();
    }

    $is_admin = $_GET["is_admin"];
    if ($is_admin == 1):
      $result = $people_late->get_people_late();
    else:
      $people_id = $_SESSION["sess_id"];
      $result = $people_late->get_people_late($people_id);
    endif;
    echo Util::queryToJSON($result);
    break;

  case "get_people_late_dept":
    $rmsOnline = Util::isRMSAvailible();
    if ($rmsOnline) {
      $people_late = new Rms();
    } else {
      $people_late = new People_late();
    }

    $people_dep_id = $_GET["people_dep_id"];
    $result = $people_late->get_people_late_dept($people_dep_id);
    echo Util::queryToJSON($result);
    break;
}
