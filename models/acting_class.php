<?php
class Acting {
  private $table = 'acting';
  private $pk = "id";
  private $link;
  private $fields = "id, people_dep_id, people_id, startdate, enddate, detail";

  function __construct() {
    $this->link = Database::connect();
  }

  function get() {
    [$sql, $params] = ["select a.id, a.people_dep_id, a.startdate, a.enddate, a.detail, p.people_name, p.people_surname, pd.people_dep_name from $this->table a left join people p on a.people_id = p.people_id left join people_dep pd on a.people_dep_id = pd.people_dep_id order by a.startdate desc", []];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_limit($limit) {
    [$sql, $params] = ["select a.id, a.people_dep_id, a.startdate, a.enddate, a.detail, p.people_name, p.people_surname, pd.people_dep_name from $this->table a left join people p on a.people_id = p.people_id left join people_dep pd on a.people_dep_id = pd.people_dep_id order by a.startdate desc limit " . max(0, (int)$limit), []];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // จำเป็นต้องส่งค่า ID (auto_increment) กลับด้วย
  function save($id, $people_dep_id, $people_id, $startdate, $enddate, $detail) {
    if (is_null($id))
      [$sql, $params] = ["insert into $this->table values(null, ?, ?, ?, ?, ?)", [$people_dep_id, "$people_id", "$startdate", "$enddate", "$detail"]];
    else
      [$sql, $params] = ["update $this->table set people_dep_id = ?, people_id = ?, startdate = ?, enddate = ?, detail = ? where $this->pk = ?", [$people_dep_id, "$people_id", "$startdate", "$enddate", "$detail", $id]];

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

}