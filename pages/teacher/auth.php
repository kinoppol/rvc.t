<?php 
  require_once('../../auto_load.php'); 
  if (isset($_SESSION["teacher"])) {
    require_once("../unauthorized.html");
    die;
  }
?>