<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {

    case "get":
      $personnel_system = new Personnel_system();
      if (is_null($_GET["people_dep_id"]))
        $result = $personnel_system->get();
      else
        $result = $personnel_system->get($_GET["people_dep_id"]);
      echo Util::queryToJSON($result);
    break;

    // สำหรับอ่านการดูแลระบบ login สำหรับดูแลระบบ
    case "get_personnel_system_admin":
      $personnel_system = new Personnel_system();
      $result = $personnel_system->get_personnel_system_admin($_POST["user"]);
      if ($result->num_rows > 0):
        $name = '';
        $_SESSION["logged_in"] = true;
        $_SESSION["sess_admin"] = true;
        $_SESSION["sess_system"] = [];
        while ($data = $result->fetch_object()):
          $name = $data->people_name." ".$data->people_surname;
          array_push($_SESSION["sess_system"], ["system_depgroup_id" => $data->people_depgroup_id, "system_id" => $data->people_dep_id, "system" => $data->people_dep_name, "has_item" => $data->has_item, "level" => 2]);
        endwhile;
        $_SESSION["sess_name"] = $name;
        echo Util::executeToJSON(true);
      else:
        echo Util::executeToJSON(false);
      endif;
    break;

    case "save":
      $pid = $_POST["pid"];
      $people_dep_id = $_POST["people_dep_id"];
      $personnel_system = new Personnel_system();
      echo Util::executeToJSON($personnel_system->save($pid, $people_dep_id));
    break;

    case "delete":
      $id = $_POST["id"];
      $personnel_system = new Personnel_system();
      echo Util::executeToJSON($personnel_system->delete($id));
    break;
  }
?>