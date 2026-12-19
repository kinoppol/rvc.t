<?php
require_once('../auto_load.php');
$dept_id = 313;

$flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

switch ($flag) {

  case "get":
    $research = new Research();
    $result = $research->get();
    echo Util::queryToJSON($result);
    break;

  case "save":
    $auth = (isset($_SESSION["logged_in"]) && $_SESSION["sess_admin"]);
    if (!$auth) {
      return Util::jsonFalse();
    }

    $research = new Research();
    $id = isset($_POST["id"]) ? $_POST["id"] : null;
    $edu = $_POST["edu"];
    $level = $_POST["level"];
    $title = $_POST["title"];
    $author = $_POST["author"];
    $advisor = $_POST["advisor"];
    $abstract = $_POST["abstract"];
    $url = $_POST["url"];
    $people_dep_id = $_POST["people_dep_id"];

    if (is_null($id)):
      echo Util::executeToJSON($research->save(null, $edu, $level, $title, $author, $advisor, $abstract, $url, $people_dep_id));
    else:
      echo Util::executeToJSON($research->save($id, $edu, $level, $title, $author, $advisor, $abstract, $url, $people_dep_id));
    endif;
    break;

  case "delete":
    $auth = (isset($_SESSION["logged_in"]) && $_SESSION["sess_admin"]);
    if (!$auth) {
      return Util::jsonFalse();
    }
    $research = new Research();
    $id = $_POST["id"];

    echo Util::executeToJSON($research->delete($id));
    break;
}
