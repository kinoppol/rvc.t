<?php
  require_once('../auto_load.php');

  $flag = !empty($_GET['flag']) ? $_GET['flag'] : 'retrieve';

  switch ($flag) {
    case "retrieve":
      $info = new Info();
      $result = $info->retrieve();
      echo Util::queryToJSON($result);
    break;
    case "retrieveAdmin":
      $info = new Info();
      $type_id = $_GET["type_id"];
      $result = $info->retrieveAdmin($type_id);
      echo Util::queryToJSON($result);
      break;
      case "retrieveByType":
        $info_type = $_GET["info_type"];
        $info = new Info();
        $result = $info->retrieveByType($info_type);
        echo Util::queryToJSON($result);
      break;
    case "save": 
      $info = new Info();
      $_id = $_POST["id"];
      $_title = $_POST["title"];
      $_detail = $_POST["detail"];
      $_type_id = $_POST["type_id"];
      $_filename = $_POST["filename"];
     
      // Save New
      if ($_id == "") {
        if (isset($_FILES["attach"])) {
          $file = Security::storeUpload($_FILES["attach"], "../public/files");
          if ($file !== null) :
            $result = $info->save(null, $_title, $_detail, $file, $_type_id);
            if ($result)
              echo 1;
            else
              echo "## บันทึกผิดพลาด ##";
          else:
            echo "## ไฟล์ไม่ถูกต้อง (อนุญาต: " . implode(", ", Security::UPLOAD_EXT) . " ขนาดไม่เกิน 20MB) ##";
          endif;
        } else {
          $result = $info->save(null, $_title, $_detail, null, $_type_id);
          if ($result)
              echo 1;
          else
            echo "## บันทึกผิดพลาด ##";
        }
      }
      else { // Update
        if (isset($_FILES["attach"])) {
          $file = Security::storeUpload($_FILES["attach"], "../public/files");
          if ($file !== null) :
            $old = Security::safeFileName($_filename);
            if ($old !== "" && is_file("../public/files/" . $old)) {
              unlink("../public/files/" . $old);
            }
            $result = $info->save($_id, $_title, $_detail, $file, $_type_id);
            if ($result)
              echo 1;
            else
              echo "## บันทึกผิดพลาด ##";
          else:
            echo "## ไฟล์ไม่ถูกต้อง (อนุญาต: " . implode(", ", Security::UPLOAD_EXT) . " ขนาดไม่เกิน 20MB) ##";
          endif;
        } else {
          $result = $info->save($_id, $_title, $_detail, null, $_type_id);
          if ($result)
            echo 1;
          else
            echo "## บันทึกผิดพลาด ##";
        }
      } // Update

    break;
    case "chStatus":
      $id = $_POST["id"];
      $info = new Info();
      $result = $info->chStatus($id);
      echo Util::executeToJSON($result);
    break;
    case "delete":
      $id = $_POST["id"];
      $attach = $_POST["attach"];
      if ($attach != "") {
        unlink("../public/files/" . DIRECTORY_SEPARATOR . $attach);
      }
      $info = new Info();
      $result = $info->delete($id);
      echo Util::executeToJSON($result);
    break;
  }
?>