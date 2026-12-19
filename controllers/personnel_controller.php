<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "get_people":
      $personnel = new Personnel();
      echo Util::queryToJSON($personnel->get_people());
    break;

    // pages/personnel/personnel.php
    case "get_prople_pro":
      $type = $_GET["type"];
      // if (Util::isRMSAvailible()):
      //   $db = new Rms();
      // else:
      // endif;
      $db = new Personnel();

      switch ($type):
        case 1:
          echo Util::queryToJSON($db->get_people_pro1_2());
          break;
        case 2:
          echo Util::queryToJSON($db->get_people_pro5_6());
          break;
        case 3:
          echo Util::queryToJSON($db->get_people_pro7());
          break;
        case 4:
          echo Util::queryToJSON($db->get_people_pro9_11());
          break;
        case 5:
          echo Util::queryToJSON($db->get_people_pro10());
          break;
        case 6:
          echo Util::queryToJSON($db->get_people_pro12());
          break;
      endswitch;
    break;

    case "login":
      $people_pro = new People_pro();
      $people_id = $_POST["user"];
      $result = $people_pro->login($people_id, $_POST["pass"]);
      if ($result->num_rows > 0) :
        $data = $result->fetch_object();
        $_SESSION["logged_in"] = true;
        $_SESSION["sess_id"] = $data->people_id;
        if ($data->people_stagov_id == 1 || $data->people_stagov_id == 2):
          $_SESSION["sess_boss"] = $data->people_stagov_id;
          $_SESSION["sess_boss_name"] = $data->people_stagov_name;
        else:
          $_SESSION["sess_teacher"] = true;
        endif;
        $_SESSION["sess_name"] = $data->people_name." ".$data->people_surname;
        
        $res_pp = $people_pro->get_admin($people_id);
        if ($res_pp->num_rows > 0):
          $_SESSION["sess_admin"] = true;
          $_SESSION["sess_system"] = [];
          while ($data_pro = $res_pp->fetch_object()):
            array_push($_SESSION["sess_system"], ["system_depgroup_id" => $data_pro->people_depgroup_id, "system_id" => $data_pro->people_dep_id, "system" => $data_pro->people_dep_name, "has_item" => $data_pro->has_item, "level" => 1]);
          endwhile;
        endif;
        echo Util::executeToJSON(true);
      else :
        echo Util::executeToJSON(false);
      endif;
    break;
  }
?>