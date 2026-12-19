<?php
class Personnel_item {
  private $link;
  private $table = 'personnel_item';
  private $pk = 'id';
  private $fields = "id, edu_id, item_id, title, url, dt, step";

  function __construct() {
    $this->link = Database::connect();
  }

  // get for select system
  function get_item_personnel($people_id, $item_id = null) {
    [$sql, $params] = ["select pi.id, pi.edu_id, pi.item_id, pi.people_id, pi.title, pi.url, pi.dt, pi.step, e.edu from $this->table pi left join edus e on pi.edu_id = e.edu_id where pi.item_id = ? and pi.people_id = ?", [$item_id, $people_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // อ่านเอกสารตามข้อสำหรับครู 
  // teacher/personnel_item_summary.php
  function get_item_personnel_summary($people_id, $item_id) {
    [$sql, $params] = ["select i.item, pd.people_dep_name, pi.id, pi.item_id, pi.title, pi.url, pi.dt, pi.step, e.edu, p.people_name, p.people_surname from $this->table pi left join edus e on pi.edu_id = e.edu_id left join items i on pi.item_id = i.item_id left join people_dep pd on pd.people_dep_id = i.people_dep_id left join personnels p on pi.people_id = p.people_id where pi.item_id = ? and pi.people_id = ? order by pd.people_dep_id, i.item_id", [$item_id, $people_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // get for personnel_item
  function get_all($people_id, $edu_id) {
    if (is_null($item_id))
      [$sql, $params] = ["select i.item_id, e.edu, i.item, pd.people_dep_name, pi.id, pi.edu_id, pi.title, pi.url, pi.dt, pi.step from items i left join personnel_item pi on i.item_id = pi.item_id left join edus e on pi.edu_id = e.edu_id left join people_dep pd on i.people_dep_id = pd.people_dep_id where pi.people_id = ? and i.status = 1 order by i.people_dep_id", ["$people_id"]];
    else
      [$sql, $params] = ["select i.item_id, e.edu, i.item, pd.people_dep_name, pi.id, pi.edu_id, pi.title, pi.url, pi.dt, pi.step from items i left join personnel_item pi on i.item_id = pi.item_id left join edus e on pi.edu_id = e.edu_id left join people_dep pd on i.people_dep_id = pd.people_dep_id where pi.people_id = ? and i.status = 1 and pi.item_id = ? order by i.people_dep_id", ["$people_id", $item_id]];

    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_personnel_item2($people_id, $edu_id, $item_id = null) {
    if (is_null($item_id))
      [$sql, $params] = ["select i.item_id, e.edu, i.item, pd.people_dep_name, pi.id, pi.edu_id, pi.title, pi.url, pi.dt, pi.step from items i left join personnel_item pi on i.item_id = pi.item_id left join edus e on pi.edu_id = e.edu_id left join people_dep pd on i.people_dep_id = pd.people_dep_id where pi.people_id = ? and i.status = 1 and pi.edu_id = ? order by i.people_dep_id", ["$people_id", $edu_id]];
    else
      [$sql, $params] = ["select i.item_id, e.edu, i.item, pd.people_dep_name, pi.id, pi.edu_id, pi.title, pi.url, pi.dt, pi.step from items i left join personnel_item pi on i.item_id = pi.item_id left join edus e on pi.edu_id = e.edu_id left join people_dep pd on i.people_dep_id = pd.people_dep_id where pi.people_id = ? and i.status = 1 and pi.edu_id = ? and pi.item_id = ? order by i.people_dep_id", ["$people_id", $edu_id, $item_id]];

    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // อ่านข้อมูลการส่งเอกสารของผู้ดูแลระบบงาน โดยรหัสข้อประเมิน
  // admin/personnel_item.php
  function get_personnel_item_admin($item_id, $edu_id) {
      [$sql, $params] = ["
      select i.item_id, i.item, pd.people_dep_id, pd.people_dep_name, p.people_name, p.people_surname, pi.id, pi.title, pi.url, pi.dt, pi.step 
      from personnel_item pi 
        left join items i on pi.item_id = i.item_id
        left join personnels p on pi.people_id = p.people_id
        left join people_pro pp on p.people_id = pp.people_id
        left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id
        left join people_dep pd on pp.people_dep_id = pd.people_dep_id
      where pi.edu_id = ? and pi.item_id = ? and pp.people_stagov_id in (7,9,10,11)", [$edu_id, $item_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // อ่านข้อมูลการส่งเอกสารของผู้ดูแลระบบงาน โดยแผนกวิชา
  // admin/personnel_item.php
  function get_personnel_item_per_dept_admin($people_dep_id, $edu_id) {
      [$sql, $params] = ["
      select distinct(p.people_id), p.people_name, p.people_surname, pp.* from personnels p left join people_pro pp on p.people_id = pp.people_id
      where pp.people_stagov_id in (7, 9, 10, 11, 18) and pp.people_dep_id = ?", [$people_dep_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function ch_stepUp($id) {
    [$sql, $params] = ["update $this->table set step = 2 where $this->pk=?", [$id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      echo $th;
    }
  }

  function ch_stepDown($id) {
    [$sql, $params] = ["update $this->table set step = 1 where $this->pk=?", [$id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      echo $th;
    }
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