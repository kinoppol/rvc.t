<?php
class Personnel {
  private $table = 'personnels';
  // private $table = 'people';
  private $pk = "people_id";
  private $link;
  private $fields = "people_id, people_position_number, people_name, people_surname, people_nickname, people_birthday, position_id, position2_id, people_mobile, people_email, type_id, typebud_id, people_exit, ath_pass, people_lineid";

  function __construct() {
    // $this->link = Dbrms::connect();
    $this->link = Database::connect();
  }

  function get_people() {
    [$sql, $params] = ["select * from personnels order by typebud_id asc", []];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ผู้อำนวยการ, รองฯ
  function get_people_pro1_2() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name from people_pro pp left join personnels p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (1, 2) order by pp.people_stagov_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // หน.แผนก, งาน
  function get_people_pro5_6() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name from people_pro pp left join personnels p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (5, 6, 16) order by pp.people_stagov_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ครูประจำ
  function get_people_pro7() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join personnels p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (7) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // พนักงานราชการ, ลูกจ้างประจำ
  function get_people_pro9_11() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join personnels p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (9, 11) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ครูอัตราจ้าง
  function get_people_pro10() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join personnels p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (10) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ลูกจ้างอัตราจ้าง
  function get_people_pro12() {
    [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join personnels p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (12) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

    // ครูประจำ/อัตราจ้าง
    function get_people_pro7_10() {
      [$sql, $params] = ["select distinct(pp.people_stagov_id), p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join personnels p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (7, 10) order by pp.people_dep_id", []];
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