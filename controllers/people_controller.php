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
    $isAdmin = $_POST["isAdmin"];

    $result = $people->login($people_id, $password);
    if ($result->num_rows > 0) :
      $data = $result->fetch_object();
      $_SESSION["logged_in"] = true;
      $_SESSION["sess_id"] = $data->people_id;
      if ($data->people_stagov_id == 1 || $data->people_stagov_id == 2):
        $_SESSION["sess_boss"] = $data->people_stagov_id;
        $_SESSION["sess_boss_name"] = $data->people_stagov_name;
      elseif ($data->people_stagov_id == 12 || $data->people_stagov_id == 70):
        $_SESSION["sess_employee"] = true;
      else:
        $_SESSION["sess_teacher"] = true;
      endif;
      $_SESSION["sess_name"] = $data->people_name . " " . $data->people_surname;


      $people_pro = new People_pro();
      $res_admin = $people_pro->get_admin($people_id);
      if ($res_admin->num_rows > 0):
        $_SESSION["sess_admin"] = true;
        $_SESSION["sess_system"] = [];
        $system = new System();
        while ($data_admin = $res_admin->fetch_object()):
          $res_system = $system->get($data_admin->people_dep_id);
          if ($res_system->num_rows > 0):
            $data_system = $res_system->fetch_object();
            array_push($_SESSION["sess_system"], ["system_depgroup_id" => $data_admin->people_depgroup_id, "system_id" => $data_admin->people_dep_id, "system" => $data_admin->people_dep_name, "has_item" => $data_system->has_item, "level" => 1]);
          else:
            array_push($_SESSION["sess_system"], ["system_depgroup_id" => $data_admin->people_depgroup_id, "system_id" => $data_admin->people_dep_id, "system" => $data_admin->people_dep_name, "has_item" => 0, "level" => 1]);
          endif;
        endwhile;
      endif;
      Role::init();
      echo Util::executeToJSON(true);
    else :
      echo Util::executeToJSON(false);
    endif;
    break;
}
