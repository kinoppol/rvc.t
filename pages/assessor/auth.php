<?php 
  require_once("../../auto_load.php");

  function auth($people_dep_id) {
    $authorized = (isset($_SESSION["logged_in"]) && isset($_SESSION["sess_assessor_type"]));
  
    if (!$authorized) {
      require_once("../unauthorized.html");
      die;
    }
  }
?>