<?php
class People_system {
  private $table = 'people_system';
  private $pk = "id";
  private $link;
  private $fields = "id, people_id, people_dep_id";

  function __construct() {
    $this->link = Database::connect();
  }

  // อ่านชื่อบุคลากรสำหรับเพิ่มผู้ใช้งาน
  // pages/people_system.php
  function get($people_dep_id = null) {
    if ($people_dep_id == null)
      [$sql, $params] = ["select ps.id, p.people_id, p.people_name, p.people_surname from $this->table ps left join people p on ps.people_id = p.people_id", []];
    else
      [$sql, $params] = ["select ps.id, p.people_id, p.people_name, p.people_surname from $this->table ps left join people p on ps.people_id = p.people_id where ps.people_dep_id = ?", [$people_dep_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // สำหรับอ่านการดูแลระบบ login สำหรับดูแลระบบ
  function get_people_system_admin($people_id) {
    [$sql, $params] = ["select p.people_id, p.people_name, p.people_surname, ps.people_dep_id, coalesce(s.has_item, 0) has_item, coalesce(nullif(s.people_dep_name, ''), pd.people_dep_name) people_dep_name, pd.people_depgroup_id from people_system ps left join systems s on ps.people_dep_id = s.people_dep_id left join people_dep pd on ps.people_dep_id = pd.people_dep_id left join people p on ps.people_id = p.people_id where ps.people_id = ? order by s.people_dep_id asc", ["$people_id"]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function save($people_id, $people_dep_id) {
    try {
      return Database::run($this->link, "insert into people_system values(null, ?, ?)", [$people_id, $people_dep_id]);
    } catch (\Throwable $th) {
      return false;
    }
  }

  function delete($id) {
    try {
      $result = Database::run($this->link, "delete from people_system where $this->pk = ?", [$id]);
      return json_encode($result ? ["success" => true] : ["success" => false]);
    } catch (\Throwable $th) {
      return false;
    }
  }
}