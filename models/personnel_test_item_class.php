<?php
class Personnel_test_item {
  private $link;
  private $table = 'personnel_test_items';
  private $pk = 'id';

  function __construct() {
    $this->link = Database::connect();
  }

  // get for select system
  function get_item_personnel($people_id) {
    [$sql, $params] = ["select * from $this->table where personnel_id = ?", ["$people_id"]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // อ่านเอกสารตามข้อสำหรับครู 
  // teacher/personnel_item_summary.php
  function get_item_personnel_summary($people_id, $item_id) {
    [$sql, $params] = ["select i.item, pd.people_dep_name, pi.id, pi.item_id, pi.title, pi.url, pi.dt, pi.step, e.edu, p.people_name, p.people_surname from $this->table pi left join edus e on pi.edu_id = e.edu_id left join items i on pi.item_id = i.item_id left join people_dep pd on pd.people_dep_id = i.people_dep_id left join personnels p on pi.people_id = p.people_id where pi.item_id = ? and pi.people_id = ? order by pd.people_dep_id, i.item_id", [$item_id, $people_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function save($id, $edu_id, $item_id, $people_id, $title, $url) {
    if (is_null($id))
      [$sql, $params] = ["insert into $this->table values(null, ?, ?, ?, ?, ?, now(), 1)", [$edu_id, $item_id, "$people_id", "$title", "$url"]];
    else
      [$sql, $params] = ["update $this->table set title=?, url=? where $this->pk = ?", ["$title", "$url", $id]];

    // echo $sql;
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      echo $th;
    }
  }

  function delete($id) {
    [$sql, $params] = ["delete from $this->table where id = ?", [$id]];
    return Database::run($this->link, $sql, $params ?? []);
  }
}