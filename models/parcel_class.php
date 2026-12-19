<?php
class Parcel {
  private $table = 'parcels';
  private $pk = "parcel_id";
  private $link;
  private $fields = "parcel_id, parcel, parcel_number, status, price_unit, price_sum, money_type_id, budget_id, people_dep_id";

  function __construct() {
    $this->link = Database::connect();
  }

  function get_all() {
    [$sql, $params] = ["select p.parcel_id, p.parcel_number, p.parcel, p.price_unit, p.price_sum, p.status, b.budget, m.money_type, pd.people_dep_id, pd.people_dep_name from $this->table p left join budget b on p.budget_id = b.budget_id left join people_dep pd on p.people_dep_id = pd.people_dep_id left join p_money_type m on p.money_type_id = m.money_type_id where p.status = 1 order by pd.people_dep_id", []];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function getAdmin() {
    [$sql, $params] = ["select p.parcel_id, p.parcel, p.parcel_number, p.detail, p.status, p.price_unit, p.price_sum, p.money_type_id, p.budget, pd.people_dep_id, pd.people_dep_name, m.money_type from $this->table p left join people_dep pd on p.people_dep_id = pd.people_dep_id left join p_money_type m on p.money_type_id = m.money_type_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function getDept($people_dept_id) {
    [$sql, $params] = ["select p.parcel_id, p.parcel_number, p.parcel, p.price_unit, p.price_sum, p.status, p.budget, m.money_type, pd.people_dep_id, pd.people_dep_name from $this->table p left join people_dep pd on p.people_dep_id = pd.people_dep_id left join p_money_type m on p.money_type_id = m.money_type_id where p.people_dep_id = ? and p.status = 1", [$people_dept_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // จำเป็นต้องส่งค่า ID (auto_increment) กลับด้วย
  // save($id, $p, $price_unit, $price_sum, $money_type, $budget_id, $people_dep_id)
  function save($id, $p, $parcel_number, $detail, $price_unit, $price_sum, $money_type_id, $budget, $people_dep_id) {
    if (is_null($id))
      [$sql, $params] = ["insert into $this->table values(null, ?, ?, ?, 1, ?, ?, ?, ?, ?)", ["$p", "$parcel_number", "$detail", $price_unit, $price_sum, $money_type_id, "$budget", $people_dep_id]];
    else
      [$sql, $params] = ["update $this->table set parcel = ?, parcel_number = ?, detail = ?, price_unit = ?, price_sum = ?, money_type_id = ?, budget = ?, people_dep_id = ? where $this->pk = ?", ["$p", "$parcel_number", "$detail", $price_unit, $price_sum, $money_type_id, "$budget", $people_dep_id, $id]];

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
    // $this->link->query("update $this->table set status = 0");
    [$sql, $params] = ["delete from $this->table where $this->pk = ?", [$id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }
}