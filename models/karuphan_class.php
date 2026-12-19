<?php
class Karuphan {
  private $table = 'p_karuphan';
  private $pk = "id";
  private $link;
  private $fields = "id, karuphan, money, money_approve, money_use, people_dep_id, budget_id";

  function __construct() {
    $this->link = Database::connect();
  }

    // จำเป็นต้องส่งค่า ID (auto_increment) กลับด้วย
  function save($id, $karuphan, $money, $money_approve, $money_use, $people_dep_id, $budget_id) {
    if ($id == "")
      [$sql, $params] = ["insert into $this->table values(null, ?, ?, ?, ?, ?, ?)", ["$karuphan", $money, $money_approve, $money_use, $people_dep_id, $budget_id]];
    else
      [$sql, $params] = ["update $this->table set karuphan = ?, money = ?, money_approve = ?, money_use = ? where $this->pk = ?", ["$karuphan", $money, $money_approve, $money_use, $id]];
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

  function get_one($id) {
    [$sql, $params] = ["select $this->fields from $this->table where id = ?", [$id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get($budget_id) {
    [$sql, $params] = ["select p.*, pd.people_dep_name, bg.budget from $this->table p left join people_dep pd on p.people_dep_id = pd.people_dep_id left join budget bg on p.budget_id = bg.budget_id where p.budget_id = ? order by p.id", [$budget_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_dept($people_dep_id, $budget_id) {
    [$sql, $params] = ["select p.*, pd.people_dep_name, bg.budget from $this->table p left join people_dep pd on p.people_dep_id = pd.people_dep_id left join budget bg on p.budget_id = bg.budget_id where p.budget_id = ? and p.people_dep_id = ? order by p.id", [$budget_id, $people_dep_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function delete($id) {
    // $this->link->query("update $this->table set status = 0");
    [$sql, $params] = ["delete from $this->table where $this->pk = ?", [$id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }
}