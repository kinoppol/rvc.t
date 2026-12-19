<?php
class People_late {
  private $table = 'people_late';
  private $pk = "people_late_id";
  private $link;
  private $fields = "people_late_id, people_id, startdate, enddate, sumdays, detail1, detail2";

  function __construct() {
    $this->link = Database::connect();
  }

  function saveImport($sql, $params = []) {
    return Database::run($this->link, $sql, $params);
  }

  function get_people_late($people_id = null) {
    if (is_null($people_id)):
      [$sql, $params] = ["select pl.people_late_id, pl.people_id, p.people_name, p.people_surname, r.rar_name, pl.startdate, pl.enddate, pl.sumdays, pl.detail1, pl.detail2 from $this->table pl left join people p on pl.people_id = p.people_id left join rar r on pl.rar_id = r.rar_id order by pl.startdate desc", []];
    else:
      [$sql, $params] = ["select pl.people_late_id, pl.people_id, p.people_name, p.people_surname, r.rar_name, pl.startdate, pl.enddate, pl.sumdays, pl.detail1, pl.detail2 from $this->table pl left join people p on pl.people_id = p.people_id left join rar r on pl.rar_id = r.rar_id where pl.people_id = ? order by pl.startdate desc", ["$people_id"]];
    endif;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_people_late_dept($people_dep_id = null) {
    [$sql, $params] = ["select pl.people_late_id, pl.people_id, p.people_name, p.people_surname, r.rar_name, pl.startdate, pl.enddate, pl.sumdays, pl.detail1, pl.detail2 from $this->table pl left join people p on pl.people_id = p.people_id left join people_pro pp on p.people_id = pp.people_id left join rar r on pl.rar_id = r.rar_id where pp.people_stagov_id in (7, 9, 10, 11, 18) and pp.people_dep_id = ? order by pl.startdate desc", ["$people_dep_id"]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_last() {
    [$sql, $params] = ["select people_late_id from $this->table order by people_late_id desc limit 1", []];
    return Database::run($this->link, $sql, $params ?? [])->fetch_object()->people_late_id; 
  }
}