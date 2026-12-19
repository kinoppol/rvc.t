<?php
class Util {
  /** แปลง < > เป็น entity กันสคริปต์แฝงในข้อมูล (หน้าเว็บนำค่าไปแสดงเป็น HTML) */
  static function escapeRow(array $row): array {
    foreach ($row as $k => $v) {
      if (is_string($v)) $row[$k] = str_replace(["<", ">"], ["&lt;", "&gt;"], $v);
    }
    return $row;
  }

  static function queryToJSON($result) {
    $json = ["success" => false];
    if ($result && $result->num_rows != 0):
      $json = ["success" => true, "data" => []];
      while ($data = $result->fetch_assoc()):
          array_push($json["data"], self::escapeRow($data));
      endwhile;
    endif;
    return json_encode($json, JSON_NUMERIC_CHECK);
  }

  
  static function queryToJSONMenu($result) {
    $json = [];
    if ($result && $result->num_rows != 0):
      while ($data = $result->fetch_assoc()):
        array_push($json, self::escapeRow($data));
      endwhile;
    endif;
    return json_encode($json, JSON_NUMERIC_CHECK);
  }
  
  static function executeToJSON($result) {
    return json_encode($result ? ["success" => true] : ["success" => false]);
  }

  static function jsonFalse() {
    echo json_encode(["success" => false]);
  }


  // Example
  // $b = array(array("Mac", "NT"), array("Irix", "Linux"));
  // echo in_array_r("Irix", $b) ? 'found' : 'not found';
  /** ผู้ใช้ดูแลระบบ (แผนก/งาน) รหัสนี้หรือไม่ — เทียบเฉพาะ system_id (ห้ามเทียบทุกค่าในรายการ เพราะ has_item/level = 0/1 จะตรงกับรหัสระบบโดยบังเอิญ) */
  static function sessAdmin($job_id, $arr_job, $strict = false) {
    foreach ((array)$arr_job as $item) {
      $id = is_array($item) ? ($item["system_id"] ?? null) : $item;
      if ($id === null) continue;
      if ($strict ? $id === $job_id : (string)$id === (string)$job_id) return true;
    }
    return false;
  }

  static function checkAuth($people_dep_id) {
    $authorized = (isset($_SESSION["logged_in"]) && Util::sessAdmin($people_dep_id, $_SESSION["sess_system"]));
  
    if (!$authorized) {
      require_once("./unauthorized.html");
      die;
    }
  }

  static function DateThai($strDate) {
    $strYear = date("Y", strtotime($strDate))+543;
    $strMonth= date("n", strtotime($strDate));
    $strDay= date("j", strtotime($strDate));
    $strHour= date("H", strtotime($strDate));
    $strMinute= date("i", strtotime($strDate));
    $strSeconds= date("s", strtotime($strDate));
    $strMonthCut = Array("ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค.");
    $strMonthThai=$strMonthCut[$strMonth - 1];
    return "$strDay $strMonthThai $strYear";
    // return "$strDay $strMonthThai $strYear, $strHour:$strMinute";
  }

  static function isRMSAvailible(){
     return false;
    // Check, if a valid url is provided
    if(!filter_var("https://rms.rvc.ac.th", FILTER_VALIDATE_URL)){
        return false;
    }

    // Initialize cURL
    $curlInit = curl_init("https://rms.rvc.ac.th");
    
    // Set options
    curl_setopt($curlInit, CURLOPT_CONNECTTIMEOUT, 1);
    curl_setopt($curlInit, CURLOPT_HEADER, true);
    curl_setopt($curlInit, CURLOPT_NOBODY, true);
    curl_setopt($curlInit, CURLOPT_RETURNTRANSFER, true);

    // Get response
    $response = curl_exec($curlInit);
    
    // Close a cURL session
    curl_close($curlInit);

    return $response?true:false;
  }
}
?>
