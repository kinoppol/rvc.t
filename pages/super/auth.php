<?php 
  require_once("../../auto_load.php");
  $authorized = Security::isAppAdmin() || (isset($_SESSION["logged_in"]) && Util::sessAdmin(0, $_SESSION["sess_system"] ?? []));

  if (!$authorized) {
    require_once("../unauthorized.html");
    die;
  }
?>