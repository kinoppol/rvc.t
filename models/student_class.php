<?php
class Student {
  private $table = 'student';
  private $pk = "student_id";
  private $link;

  function __construct() {
    // $this->link = Dbrms::connect();
    $this->link = Database::connect();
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