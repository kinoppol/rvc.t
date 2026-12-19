<?php
class People_pro {
  private $table = 'people_pro';
  private $link;

  function __construct() {
    $this->link = Database::connect();
  }

  function truncate() {
    [$sql, $params] = ["truncate table $this->table", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // import people_pro from RMS
  function save($sql, $params = []) {
    return Database::run($this->link, $sql, $params);
  }

  //7=ครูประจำ, 9=พนักงานราชการ (สอน), 10=ครูอัตราจ้าง, 11=ลูกจ้างประจำ
  function login($username, $password) {
    [$sql, $params] = ["select p.people_id, p.people_name, p.people_surname, pp.people_stagov_id, sta.people_stagov_name from personnels p right join people_pro pp on p.people_id = pp.people_id left join people_stagov sta on pp.people_stagov_id = sta.people_stagov_id where p.people_id = ? and p.ath_pass = md5(?) and p.people_exit = 0 and pp.people_stagov_id in (1, 2, 7, 9, 10, 11)", ["$username", "$password"]];  
    return Database::run($this->link, $sql, $params ?? []);
  }

  //5=หน.แผนก, 6=หน.งาน
  function get_admin($people_id) {
    [$sql, $params] = ["select pp.people_stagov_id, p.people_id, ps.people_stagov_id, ps.people_stagov_name, pd.people_dep_id, pd.people_dep_name, s.has_item, pd.people_depgroup_id from people_pro pp left join people p on pp.people_id = p.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id left join systems s on pp.people_dep_id = s.people_dep_id where p.people_id = ? and p.people_exit = 0 and pp.people_stagov_id in (5, 6) ORDER BY `p`.`people_id` ASC", [$people_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

}