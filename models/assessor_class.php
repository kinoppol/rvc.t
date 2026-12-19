<?php
class Assessor {
  private $table = 'assessor';
  private $pk = "id";
  private $link;

  function __construct() {
    $this->link = Database::connect();
  }

  function get() {
    [$sql, $params] = ["select a.id, a.assessor, a.pwd, a.assessor_type, a.people_dep_id, a.budget_id, b.budget from $this->table a left join budget b on a.budget_id = b.budget_id", []];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // จำเป็นต้องส่งค่า ID (auto_increment) กลับด้วย
  function save($id, $assessor, $pwd, $assessor_type, $people_dep_id) {
    if (is_null($id))
      [$sql, $params] = ["insert into $this->table values(null, ?, ?, ?, ?, ?)", [$assessor, $pwd, $assessor_type, $people_dep_id, $_SESSION["sess_budget_id"]]];
    else
      [$sql, $params] = ["update $this->table set assessor = ?, pwd = ?, assessor_type = ?, people_dep_id = ? where $this->pk = ?", ["$assessor", "$pwd", "$assessor_type", "$people_dep_id", $id]];

    // echo $sql;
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

  function delete($id) {
    [$sql, $params] = ["delete from $this->table where $this->pk = ?", [$id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function login($pwd2) {
    [$sql, $params] = ["select * from $this->table where pwd = ?", ["$pwd2"]];
    return Database::run($this->link, $sql, $params ?? []);
  }

}