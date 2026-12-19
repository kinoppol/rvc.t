<?php 
  require_once("../../auto_load.php");
  $authorized = (isset($_SESSION["logged_in"]) && Util::sessAdmin(313, $_SESSION["sess_system"]));

  if (!$authorized) {
    require_once("../unauthorized.html");
    die;
  }
?>