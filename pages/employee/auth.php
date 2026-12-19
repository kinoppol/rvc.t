<?php 
  require_once('../../auto_load.php'); 
  if (isset($_SESSION["employee"])) {
    require_once("../unauthorized.html");
    die;
  }
?>