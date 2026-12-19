<?php 

  function getAdminAuth($dept_id) {
    $authorized = (isset($_SESSION["logged_in"]) && Util::sessAdmin($dept_id, $_SESSION["sess_system"]));
    $success = false;
  
    if ($authorized)
      $success = true;

    return $success;
  }

  function getJobAuth($dept_id) {
    $authorized = (isset($_SESSION["logged_in"]) && Util::sessAdmin($dept_id, $_SESSION["sess_system"]));
    $success = false;
  
    if ($authorized)
      $success = true;

    return $success;
  }

?>