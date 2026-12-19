<?php
class Rms
{
  private $link;
  private $pk = "people_id";
  private $people_fields = "people_position_number, people_name, people_surname, people_nickname, people_birthday, position_id, position2_id, people_mobile, people_email, type_id, typebud_id, people_exit, ath_pass, people_lineid";

  function __construct()
  {
    $this->link = Dbrms::connect();
  }

  function get_people($people_id = null)
  {
    if (is_null($people_id)):
      [$sql, $params] = ["select $this->people_fields from people where people_exit = 0 order by typebud_id asc", []];
    else:
      [$sql, $params] = ["select $this->people_fields from people where people_exit = 0 and $this->pk = ? order by typebud_id asc", [$people_id]];
    endif;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ผู้อำนวยการ, รองฯ
  function get_people_pro1_2()
  {
    [$sql, $params] = ["select pp.people_stagov_id, p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (1, 2) order by pp.people_stagov_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // หน.แผนก, งาน
  function get_people_pro5_6()
  {
    [$sql, $params] = ["select pp.people_stagov_id, p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (5, 6, 16) order by pp.people_stagov_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ครูประจำ
  function get_people_pro7()
  {
    [$sql, $params] = ["select pp.people_stagov_id, p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id = 7 order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // พนักงานราชการ, ลูกจ้างประจำ
  function get_people_pro9_11()
  {
    [$sql, $params] = ["select pp.people_stagov_id, p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (9, 11) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ครูอัตราจ้าง
  function get_people_pro10()
  {
    [$sql, $params] = ["select pp.people_stagov_id, p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (10) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ลูกจ้างอัตราจ้าง
  function get_people_pro12()
  {
    [$sql, $params] = ["select pp.people_stagov_id, p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (12) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // ครูประจำ/อัตราจ้าง
  function get_people_pro7_10()
  {
    [$sql, $params] = ["select pp.people_stagov_id, p.people_name, p.people_surname, ps.people_stagov_name, pd.people_dep_name, pp.people_dep_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_exit = 0 and pp.people_stagov_id in (7, 10) order by pp.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_people_late($people_id = null)
  {
    if (is_null($people_id)):
      [$sql, $params] = ["select pl.people_late_id, pl.people_id, p.people_name, p.people_surname, r.rar_name, pl.startdate, pl.enddate, pl.sumdays, pl.detail1, pl.detail2 from people_late pl left join people p on pl.people_id = p.people_id left join rar r on pl.rar_id = r.rar_id order by pl.startdate desc", []];
    else:
      [$sql, $params] = ["select pl.people_late_id, pl.people_id, p.people_name, p.people_surname, r.rar_name, pl.startdate, pl.enddate, pl.sumdays, pl.detail1, pl.detail2 from people_late pl left join people p on pl.people_id = p.people_id left join rar r on pl.rar_id = r.rar_id where pl.people_id = ? order by pl.startdate desc", ["$people_id"]];
    endif;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_people_late_dept($people_dep_id)
  {
    [$sql, $params] = ["select pl.people_late_id, pl.people_id, p.people_name, p.people_surname, r.rar_name, pl.startdate, pl.enddate, pl.sumdays, pl.detail1, pl.detail2 from people_late pl left join people p on pl.people_id = p.people_id left join people_pro pp on p.people_id = pp.people_id left join rar r on pl.rar_id = r.rar_id where pp.people_stagov_id in (5, 7, 9, 10, 11, 15, 18) and pp.people_dep_id = ? and p.people_exit = 0 order by pl.startdate desc", ["$people_dep_id"]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function login($username, $password)
  {
    [$sql, $params] = ["select p.people_id, p.people_name, p.people_surname, pd.people_dep_id, pp.people_stagov_id, sta.people_stagov_name from people p right join people_pro pp on p.people_id = pp.people_id left join people_stagov sta on pp.people_stagov_id = sta.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_id = ? and p.people_pass = md5(?) and p.people_exit = 0", ["$username", "$password"]];
    // $sql = "select p.people_id, p.people_name, p.people_surname, pp.people_stagov_id, sta.people_stagov_name from people p right join people_pro pp on p.people_id = pp.people_id left join people_stagov sta on pp.people_stagov_id = sta.people_stagov_id where p.people_id = '$username' and p.people_pass = md5('$password') and p.people_exit = 0 and pp.people_stagov_id in (1, 2, 5, 7, 8, 9, 10)"; 
    $result = Database::run($this->link, $sql, $params ?? []);
    return $result;
  }

  function get_admin($people_id)
  {
    [$sql, $params] = ["select pp.people_stagov_id, p.people_id, ps.people_stagov_id, ps.people_stagov_name, pd.people_dep_id, pd.people_dep_name, pd.people_depgroup_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where p.people_id = ? and p.people_exit = 0 and pp.people_stagov_id in (5, 6, 16) ORDER BY p.people_id ASC", ["$people_id"]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // อ่านบุคลากรเพื่อ import ไปยัง people
  function importPeople()
  {
    [$sql, $params] = ["select people_id, people_position_number, people_name, people_surname, people_nickname, people_birthday, position_id, position2_id, people_mobile, people_email, type_id, typebud_id, people_exit, ath_pass, people_lineid from people where people_exit = 0 and people_id <> '9999999999999'", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function importPeopleLate($people_late_id)
  {
    [$sql, $params] = ["select pl.* from people_late pl left join people p on pl.people_id = p.people_id where p.people_exit = 0 and people_late_id > ?", [$people_late_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function importPeoplePro()
  {
    [$sql, $params] = ["select * from people_pro", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // student_group
  function get_student_group()
  {
    [$sql, $params] = ["select sg.student_group_id, sg.teacher_id1, sg.student_group_year, sg.major_name, sg.minor_name, p.people_name, p.people_surname from student_group sg left join people p on sg.teacher_id1 = p.people_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function importStudentGroup($grps)
  {
    $grp_text = "";
    foreach ($grps as $grp):
      $grp_text = $grp_text . $grp . ",";
    endforeach;
    $grp_text = rtrim($grp_text, ",");
    [$sql, $params] = ["select * from student_group where substr(student_group_id, 1,3) in (" . Database::placeholders(count(array_filter(explode(",", $grp_text), "strlen"))) . ")", array_values(array_filter(explode(",", $grp_text), "strlen"))];
    return Database::run($this->link, $sql, $params ?? []);
  }
}
