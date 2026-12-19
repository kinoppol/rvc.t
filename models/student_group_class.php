<?php
class Student_group {
  private $table = 'student_group';
  private $link;

  function __construct() {
    // $this->link = Dbrms::connect();
    $this->link = Database::connect();
  }

  function get() {
    [$sql, $params] = ["select * from $this->table order by student_group_id", []];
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