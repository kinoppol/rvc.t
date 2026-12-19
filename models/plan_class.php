<?php
class Plan {
  private $table = 'plans';
  private $pk = "plan_id";
  private $link;
  private $fields = "plan_id, plan, status, budget_id, people_dep_id";

  function __construct() {
    $this->link = Database::connect();
  }

  function getAdmin($budget_id, $id = null) {
    if (is_null($id)):
      if ($budget_id == 0)
        [$sql, $params] = ["select p.plan_id, p.plan, p.status, b.budget, pd.people_dep_name from $this->table p left join budget b on p.budget_id = b.budget_id left join people_dep pd on p.people_dep_id = pd.people_dep_id where p.status = 1", []];
      else
        [$sql, $params] = ["select p.plan_id, p.plan, p.status, b.budget, pd.people_dep_name from $this->table p left join budget b on p.budget_id = b.budget_id left join people_dep pd on p.people_dep_id = pd.people_dep_id where p.budget_id = ? and p.status = 1", [$budget_id]];
    else:
      [$sql, $params] = ["select plan_id, plan, status from $this->table where $this->pk = ? and budget_id = ? and status = 1", [$id, $budget_id]];
    endif;
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function getDept($people_dept_id) {
    [$sql, $params] = ["select p.plan_id, p.plan, p.status, b.budget, pd.people_dep_name from $this->table p left join budget b on p.budget_id = b.budget_id left join people_dep pd on p.people_dep_id = pd.people_dep_id where p.people_dep_id = ? and p.status = 1", [$people_dept_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // จำเป็นต้องส่งค่า ID (auto_increment) กลับด้วย
  function save($id, $budget) {
    if (is_null($id))
      [$sql, $params] = ["insert into $this->table values(null, ?, 0)", ["$budget"]];
    else
      [$sql, $params] = ["update $this->table set budget = ? where $this->pk = ?", ["$budget", $id]];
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