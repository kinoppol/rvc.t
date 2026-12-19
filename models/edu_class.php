<?php
class Edu {
  private $table = 'edus';
  private $pk = "edu_id";
  private $link;
  private $fields = "edu_id, edu, status";

  function __construct() {
    $this->link = Database::connect();
  }

  function get($id = null) {
    if (is_null($id)):
      [$sql, $params] = ["select e.edu_id, e.edu, e.status, b.budget from edus e left join budget b on e.budget_id = b.budget_id where e.status = 1", []];
    else:
      [$sql, $params] = ["select e.edu_id, e.edu, e.status, b.budget from edus e left join budget b on e.budget_id = b.budget_id where e.edu_id = ? and e.status = 1", [$id]];
    endif;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function getAdmin() {
    [$sql, $params] = ["select e.edu_id, e.edu, e.status, b.budget from edus e left join budget b on e.budget_id = b.budget_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  //bootstrap.php
  function getActive() {
    [$sql, $params] = ["select $this->fields from $this->table where status = 1", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_all() {
    [$sql, $params] = ["select $this->fields from $this->table", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // จำเป็นต้องส่งค่า ID (auto_increment) กลับด้วย
  function save($id, $_edu, $budget_id) {
    if (is_null($id))
      [$sql, $params] = ["insert into $this->table values(null, ?, ?, 0)", ["$_edu", $budget_id]];
    else
      [$sql, $params] = ["update $this->table set edu = ?, budget_id = ? where $this->pk = ?", ["$_edu", $budget_id, $id]];
    try {
      $result = Database::run($this->link, $sql, $params ?? []);
      if (is_null($id))
        return json_encode($result ? ["success" => true, "insert_id" => $this->link->insert_id] : ["success" => false]);
      else
        return json_encode($result ? ["success" => true] : ["success" => false]);
    } catch (\Throwable $th) {
      return false;
    }
  }

  function chStatus($id) {
    // $this->link->query("update $this->table set status = 0");
    [$sql, $params] = ["update $this->table set status = abs(status - 1) where $this->pk = ?", [$id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }
}