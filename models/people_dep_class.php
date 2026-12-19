<?php
class People_dep {
  private $table = 'people_dep';
  private $link;

  function __construct() {
    $this->link = Database::connect();
  }

  function getDepJob() {
    [$sql, $params] = ["select * from $this->table where people_depgroup_id in (3, 4) order by people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function getDept() {
    [$sql, $params] = ["select * from $this->table where people_depgroup_id = 3 order by people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // get for select system
  function getJob() {
    [$sql, $params] = ["select * from $this->table where people_depgroup_id = 4 order by people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }
}