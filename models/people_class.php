<?php
class People {
  private $table = 'people';
  // private $table = 'people';
  private $pk = "people_id";
  private $link;
  private $fields = "people_id, people_position_number, people_name, people_surname, people_nickname, people_birthday, position_id, position2_id, people_mobile, people_email, type_id, typebud_id, people_exit, ath_pass, people_lineid";

  function __construct() {
    // $this->link = Dbrms::connect();
    $this->link = Database::connect();
  }

  function login($username, $password) {
    [$sql, $params] = ["select p.people_id, p.people_name, p.people_surname, pp.people_stagov_id, sta.people_stagov_name from people p right join people_pro pp on p.people_id = pp.people_id left join people_stagov sta on pp.people_stagov_id = sta.people_stagov_id where p.people_id = ? and p.ath_pass = ? and p.people_exit = 0", ["$username", "$password"]]; 
    $result = Database::run($this->link, $sql, $params ?? []);
    return $result;
  }

  // ข้อมูลสำหรับเริ่ม session จากรหัสบุคลากร (ใช้ตอนเข้าสู่ระบบผ่าน RVC-ONE ซึ่งไม่มีรหัสผ่าน)
  function find_for_login($people_id) {
    [$sql, $params] = ["select p.people_id, p.people_name, p.people_surname, pp.people_stagov_id, sta.people_stagov_name from people p join people_pro pp on p.people_id = pp.people_id left join people_stagov sta on pp.people_stagov_id = sta.people_stagov_id where p.people_id = ? and p.people_exit = 0 limit 1", ["$people_id"]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ตั้งค่า session หลังเข้าสู่ระบบสำเร็จ (ใช้ร่วมกันระหว่างรหัสผ่านและ RVC-ONE)
  static function beginSession($data) {
    $_SESSION["logged_in"] = true;
    $_SESSION["sess_id"] = $data->people_id;
    if ($data->people_stagov_id == 1 || $data->people_stagov_id == 2):
      $_SESSION["sess_boss"] = $data->people_stagov_id;
      $_SESSION["sess_boss_name"] = $data->people_stagov_name;
    elseif ($data->people_stagov_id == 12 || $data->people_stagov_id == 70):
      $_SESSION["sess_employee"] = true;
    else:
      $_SESSION["sess_teacher"] = true;
    endif;
    $_SESSION["sess_name"] = $data->people_name . " " . $data->people_surname;

    $people_pro = new People_pro();
    $res_admin = $people_pro->get_admin($data->people_id);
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
    AppAdmin::applyStaffAdmin((string)$data->people_id);
    Role::init();
  }

  function get_people() {
    [$sql, $params] = ["select * from $this->table order by typebud_id asc", []];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ผู้อำนวยการ, รองฯ
  function get_people_pro1_2() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (1, 2) order by pp.people_stagov_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // หน.แผนก, งาน
  function get_people_pro5_6() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (5, 6, 16) order by pp.people_stagov_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ครูประจำ
  function get_people_pro57_15() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (5, 7, 15) order by pp.people_stagov_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }
  // ครูประจำ
  function get_people_pro7() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (7) order by pp.people_stagov_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // พนักงานราชการ, ลูกจ้างประจำ
  function get_people_pro9_11() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (9, 11) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ครูอัตราจ้าง
  function get_people_pro10() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (10) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ลูกจ้างอัตราจ้าง
  function get_people_pro12() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (12) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

    // ครูประจำ/อัตราจ้าง
    function get_people_pro7_10($people_dep_id = null) {
      if ($people_dep_id) {
        [$sql, $params] = ["select distinct(pp.people_stagov_id), pp.people_dep_id, pd.people_dep_name, p.people_id, p.people_name, p.people_surname, ps.people_stagov_name from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (7, 9, 10)  and pp.people_dep_id in (" . Database::intList($people_dep_id) . ") order by pp.people_dep_id", []];
      } else {
        [$sql, $params] = ["select distinct(pp.people_stagov_id), pp.people_dep_id, pd.people_dep_name, p.people_id, p.people_name, p.people_surname, ps.people_stagov_name from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (7, 9, 10) order by pp.people_dep_id", []];
      }
      // echo $sql;
      return Database::run($this->link, $sql, $params ?? []);
    }

    // อ่านบุคลากร ครูประจำ/อัตราจ้าง ตามแผนก สำหรับ PA
    // pople_item_controller.php case "get_pa"
    function get_people_pa($people_dep_id) {
      [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (7, 10)  and people_dep_id = ? order by pp.people_dep_id", [$people_dep_id]];
      return Database::run($this->link, $sql, $params ?? []);
    }

  function truncate() {
    [$sql, $params] = ["truncate table $this->table", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // import from people-RMS
  function save($sql, $params = []) {
    return Database::run($this->link, $sql, $params);
  }
}