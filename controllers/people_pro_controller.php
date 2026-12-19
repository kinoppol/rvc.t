<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

  switch ($flag) {

    // อ่านครู เพื่อนำไปบันทึกในการล็อกอิน
    // people_stagov_id (7=ครูประจำ, 9=พนักงานราชการ (สอน), 10=ครูอัตราจ้าง, 11=ลูกจ้างประจำ)
    case "get_teacher_pro":
      $people_pro = new People_pro();
      $people_id = $_POST["user"];
      $result = $people_pro->get_teacher_pro($people_id);
      if ($result->num_rows > 0) :
        $data = $result->fetch_object();
        $_SESSION["sess_teacher"] = true;
        echo Util::executeToJSON(true);
      else :
        echo Util::executeToJSON(false);
      endif;
    break;
  }
?>