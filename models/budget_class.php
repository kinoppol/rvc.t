<?php
class Budget {
  private $table = 'budget';
  private $pk = "budget_id";
  private $link;
  private $fields = "budget_id, budget, startdate, enddate, status";

  function __construct() {
    $this->link = Database::connect();
  }

  function get($id = null) {
    if (is_null($id)):
      [$sql, $params] = ["select $this->fields from $this->table where status = 1", []];
    else:
      [$sql, $params] = ["select $this->fields from $this->table where $this->pk = ? and status = 1", [$id]];
    endif;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function getAdmin() {
    [$sql, $params] = ["select $this->fields from $this->table order by budget", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // จำเป็นต้องส่งค่า ID (auto_increment) กลับด้วย
  function save($id, $budget) {
    $y = $budget - 543;
    $startdate = ($y - 1) . "-10-1";
    $enddate = "$y-10-1";
    if (is_null($id))
      [$sql, $params] = ["insert into $this->table values(null, ?, ?, ?, 0)", ["$budget", "$startdate", "$enddate"]];
    else
      [$sql, $params] = ["update $this->table set budget = ?, startdate = ?, enddate = ? where $this->pk = ?", ["$budget", "$startdate", "$enddate", $id]];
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