<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "get":
      $system = new System();
      echo Util::queryToJSON($system->get());
    break;

    case "save": 
      $system = new System();
      $people_dep_id = $_POST["people_dep_id"];
      $people_dep_name = $_POST["people_dep_name"];
      echo Util::executeToJSON($system->save($people_dep_id, $people_dep_name));
    break;

    case "toggle":
      $id = $_POST["id"];
      $system = new System();
      echo Util::executeToJSON($system->toggle($id));
    break;

    case "delete":
      $id = $_POST["id"];
      $system = new System();
      echo Util::executeToJSON($system->delete($id));
    break;
  }
?>