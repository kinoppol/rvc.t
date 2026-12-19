<?php
require_once('../auto_load.php');

$flag = !empty($_GET['flag']) ? $_GET['flag'] : 'get';

switch ($flag) {
  case "login":
    $rms = new Rms();
    $people_id = $_POST["user"];
    $password = $_POST["pass"];
    $isAdmin = $_POST["isAdmin"] ?? "";
    $result = $rms->login($people_id, $password);
    if ($result->num_rows > 0) :
      $data = $result->fetch_object();
      $_SESSION["logged_in"] = true;
      $_SESSION["sess_id"] = $data->people_id;
      if ($data->people_stagov_id == 1 || $data->people_stagov_id == 2):
        $_SESSION["sess_boss"] = $data->people_stagov_id;
        $_SESSION["sess_boss_name"] = $data->people_stagov_name;
        $_SESSION["sess_boss_dep_id"] = $data->people_dep_id;
      elseif ($data->people_stagov_id == 12 || $data->people_stagov_id == 70):
        $_SESSION["sess_employee"] = true;
      else:
        $_SESSION["sess_teacher"] = true;
      endif;
      $_SESSION["sess_name"] = $data->people_name . " " . $data->people_surname;

      $res_admin = $rms->get_admin($people_id);
      if ($res_admin->num_rows > 0):
        $_SESSION["sess_admin"] = true;
        $_SESSION["sess_system"] = [];
        $system = new System();
        while ($data_admin = $res_admin->fetch_object()):
          $res_system = $system->get($data_admin->people_dep_id);
          if ($res_system->num_rows > 0):
            $data_system = $res_system->fetch_object();
            array_push($_SESSION["sess_system"], ["system_depgroup_id" => $data_admin->people_depgroup_id, "system_id" => $data_admin->people_dep_id, "system" => $data_admin->people_dep_name, "has_item" => $data_system->has_item, "level" => 1]);
          else:
            array_push($_SESSION["sess_system"], ["system_depgroup_id" => $data_admin->people_depgroup_id, "system_id" => $data_admin->people_dep_id, "system" => $data_admin->people_dep_name, "has_item" => 0, "level" => 1]);
          endif;
        endwhile;
      endif;
      Role::init();
      echo Util::executeToJSON(true);
    else :
      echo Util::executeToJSON(false);
    endif;
    break;

  case "importPeople":
    // ดึงจาก RMS ผ่าน RVC-ONE (ไม่ต่อฐานข้อมูล RMS ตรงแล้ว) — upsert ไม่ล้างตาราง
    if (RvcOne::configured()):
      $st = (new RmsSync())->run(true, "people:" . ($_SESSION["sess_id"] ?? ""), ["lookups", "people"]);
      echo json_encode(["success" => $st["ok"], "message" => $st["ok"] ? "" : trim(($st["error"] ?? "") . " " . implode(" ", array_column($st["resources"], "error")))], JSON_UNESCAPED_UNICODE);
      break;
    endif;
    $personnel = new People();
    if ($personnel->truncate()):
      $rms = new Rms();
      $res_people = $rms->importPeople();
      // echo $res_people->fetch_object();

      $insert_row = 0;
      while ($data = $res_people->fetch_object()):
        $sql = "insert into people(people_id, people_position_number, people_name, people_surname, people_nickname, people_birthday, position_id, position2_id, people_mobile, people_email, type_id, typebud_id, people_exit, ath_pass, people_lineid) values(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $params = [$data->people_id, $data->people_position_number, $data->people_name, $data->people_surname, $data->people_nickname, $data->people_birthday, $data->position_id, $data->position2_id, $data->people_mobile, $data->people_email, $data->type_id, $data->typebud_id, $data->people_exit, $data->ath_pass, $data->people_lineid];
        if ($personnel->save($sql, $params)):
          $insert_row++;
        endif;
      endwhile;
      echo Util::executeToJSON(true);
    endif;
    break;

  case "importPeoplePro":
    if (RvcOne::configured()):
      $st = (new RmsSync())->run(true, "people:" . ($_SESSION["sess_id"] ?? ""), ["people_pro"]);
      echo json_encode(["success" => $st["ok"], "message" => $st["ok"] ? "" : trim(($st["error"] ?? "") . " " . implode(" ", array_column($st["resources"], "error")))], JSON_UNESCAPED_UNICODE);
      break;
    endif;
    $people_pro = new People_pro();
    if ($people_pro->truncate()):
      $rms = new Rms();
      $res_people_pro = $rms->importPeoplePro();

      $insert_row = 0;
      while ($data = $res_people_pro->fetch_object()):
        $sql = "insert into people_pro values(?, ?, ?, ?, ?)";
        if ($people_pro->save($sql, [$data->people_id, $data->people_stagov_id, $data->people_dep_id, $data->school_id, $data->people_id_update])):
          $insert_row++;
        endif;
      endwhile;
      echo Util::executeToJSON(true);
    else:
      echo 'Not truncate';
    endif;
    break;

  case "get_student_group":
    $rms = new Rms();
    $res_student_group = $rms->get_student_group();
    echo Util::queryToJSON($res_student_group);
    break;

  case "importStudentGroup":
    $student_group = new Student_group();
    if ($student_group->truncate()):
      $edu = substr(explode("/", $_SESSION["sess_edu"])[1], 2, 2);

      $grps = [$edu . "4", ($edu - 1) . "4", $edu . "3", ($edu - 1) . "3", $edu . "2", ($edu - 1) . "2", ($edu - 2) . "2"];
      $rms = new Rms();
      $res_student_group = $rms->importStudentGroup($grps);
      if ($res_student_group->num_rows > 0):
        $insert_row = 0;
        $rows = [];
        $params = [];
        while ($data = $res_student_group->fetch_object()):
          $rows[] = "(" . Database::placeholders(20) . ")";
          array_push($params, $data->student_group_id, $data->school_id, $data->student_group_no, $data->student_group_name, $data->teacher_id1, $data->teacher_id2, $data->teacher_id3, $data->student_group_year, $data->major_name, $data->minor_name, $data->student_group_hidden, $data->level_name, $data->dept_name, $data->grade_name, $data->student_group_color_id, $data->student_group_color_name, $data->student_group_short_name, $data->student_group_long_name, $data->student_group_line_other, $data->student_group_line_student);
        endwhile;
        $sql = "insert into student_group values " . implode(",", $rows);
        echo Util::executeToJSON($student_group->save($sql, $params));
      else:
        echo Util::executeToJSON(false);
      endif;
    endif;
}
