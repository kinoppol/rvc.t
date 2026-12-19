<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {
    case "getDepJob":
      $people_dep = new People_dep();
      echo Util::queryToJSON($people_dep->getDepJob());
    break;

    case "getJob":
      $people_dep = new People_dep();
      echo Util::queryToJSON($people_dep->getJob());
    break;

    case "getDept":
      $people_dep = new People_dep();
      echo Util::queryToJSON($people_dep->getDept());
    break;
  }
?>