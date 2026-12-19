<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "get":
      $assessor = new Assessor();
      echo Util::queryToJSON($assessor->get());
    break;

    case "save":
      $db = new Assessor();
      $id = isset($_POST["id"]) ? $_POST["id"] : null;
      $assessor = $_POST["assessor"];
      $pwd = $_POST["pwd"];
      $assessor_type = $_POST["assessor_type"];
      $people_dep_id = $_POST["people_dep_id"];

      // echo "$id, $assessor, $pwd, $assessor_type";
      if (is_null($id)): 
        echo Util::executeToJSON($db->save(null, $assessor, $pwd, $assessor_type, $people_dep_id));
      else:
        echo Util::executeToJSON($db->save($id, $assessor, $pwd, $assessor_type, $people_dep_id));
      endif;
    break;

    case "delete":
      $id = $_POST["id"];
      $assessor = new Assessor();
      echo Util::executeToJSON($assessor->delete($id));
    break;

    case "login":
      $pwd2 = $_POST["pwd2"];
      $assessor = new Assessor();
      $result = $assessor->login($pwd2);
      if ($result->num_rows > 0):
        $data = $result->fetch_object();
        $_SESSION["logged_in"] = true;
        $_SESSION["sess_name"] = $data->assessor;
        $_SESSION["sess_assessor_type"] = $data->assessor_type;
        $_SESSION["sess_people_dep_id"] = $data->people_dep_id;
        echo Util::executeToJSON(true);
      else :
        echo Util::executeToJSON(false);
      endif;
    break;
  }
?>