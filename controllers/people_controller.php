<?php
require_once('../auto_load.php');

$flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

switch ($flag) {
  case "get_people":
    $personnel = new People();
    echo Util::queryToJSON($personnel->get_people());
    break;

  // pages/personnel/personnel.php
  case "get_prople_pro":
    $type = $_GET["type"];
    $db = new People();

    switch ($type):
      case 1:
        echo Util::queryToJSON($db->get_people_pro1_2());
        break;
      case 2:
        echo Util::queryToJSON($db->get_people_pro5_6());
        break;
      case 3:
        echo Util::queryToJSON($db->get_people_pro57_15());
        break;
      case 4:
        echo Util::queryToJSON($db->get_people_pro7());
        break;
      case 5:
        echo Util::queryToJSON($db->get_people_pro9_11());
        break;
      case 6:
        echo Util::queryToJSON($db->get_people_pro10());
        break;
      case 7:
        echo Util::queryToJSON($db->get_people_pro12());
        break;
    endswitch;
    break;

  case "login":
    $people = new People();

    $people_id = $_POST["user"];
    $password = $_POST["pass"];
    $isAdmin = $_POST["isAdmin"] ?? "";

    $result = $people->login($people_id, $password);
    if ($result->num_rows > 0) :
      People::beginSession($result->fetch_object());
      echo Util::executeToJSON(true);
    else :
      echo Util::executeToJSON(false);
    endif;
    break;
}
