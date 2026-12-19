<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "get":
      $id = isset($_GET["id"]) ? $_GET["id"] : null;
      $people_dep_id = isset($_GET["people_dep_id"]) ? $_GET["people_dep_id"] : null;
      $is_open = isset($_GET["is_open"]) ? $_GET["is_open"] : null;
      $doc = new Doc();
      if ($is_open)
        echo Util::queryToJSON($doc->get_open());
      else
        echo Util::queryToJSON($doc->get($id, $people_dep_id));
    break;

    // case "get_admin":
    //   $id = isset($_GET["id"]) ? $_GET["id"] : null;
    //   $people_dep_id = isset($_GET["people_dep_id"]) ? $_GET["people_dep_id"] : null;
    //   $doc = new Doc();
    //   echo Util::queryToJSON($doc->get_admin($id, $people_dep_id));
    // break;

    case "save": 
      $doc = new Doc();
      $id = isset($_POST["id"]) ? $_POST["id"] : null;
      $title = $_POST["title"];
      $url = $_POST["url"];
      $is_open = $_POST["is_open"];
      $people_dep_id = $_POST["people_dep_id"];

      echo Util::executeToJSON($doc->save($id, $title, $url, $is_open, $people_dep_id));
    break;

    case "delete":
      $id = $_POST["id"];
      $doc = new Doc();
      $result = $doc->delete($id);
      echo Util::executeToJSON($result);
    break;
  }
?>