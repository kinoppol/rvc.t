<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {

    case "get":
      $student_group = new Student_group();
      $result = $student_group->get();
      echo Util::queryToJSON($result);
    break;

  }
?>