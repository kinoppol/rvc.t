<?php
class People_item
{
  private $link;
  private $table = 'people_item';
  private $pk = 'id';
  private $fields = "id, edu_id, item_id, title, url, dt, step";

  function __construct()
  {
    $this->link = Database::connect();
  }

  // get item for pa
  function get_item_pa($people_id, $item_id)
  {
    [$sql, $params] = ["select id, title, url, dt, step from $this->table where people_id = ? and item_id = ?", ["$people_id", $item_id]];
    return Database::run($this->link, $sql, $params ?? []);
    // $item_id = '7, 22';
    // $items = $_SESSION["sess_people_dep_id"];
    // if ($_SESSION["sess_assessor_type"] == 0):
    //   $sql = "select distinct pi.id, pi.title, pi.url, pi.dt, p.people_id, p.people_name, p.people_surname, pd.people_dep_id, pd.people_dep_name from $this->table pi left join people p on pi.people_id = p.people_id left join people_pro pp on p.people_id = pp.people_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where pi.item_id = $item_id and pd.people_depgroup_id = 3 and pd.people_dep_id not in (218, 219, 220, 221) order by pd.people_dep_id, p.people_name";
    // else:
    //   $sql = "select distinct pi.id, pi.title, pi.url, pi.dt, p.people_id, p.people_name, p.people_surname, pd.people_dep_id, pd.people_dep_name from $this->table pi left join people p on pi.people_id = p.people_id left join people_pro pp on p.people_id = pp.people_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where pi.item_id = $item_id and pd.people_dep_id in ($items) order by pd.people_dep_id, p.people_name";
    // endif;
    // echo $sql;
  }

  function get_item_dept($item_id, $people_dep_id)
  {
    [$sql, $params] = ["select distinct(pi.id), pi.item_id, pi.title, pi.url, pi.dt, pi.step, e.edu, p.people_name, p.people_surname from people_item pi left join edus e on pi.edu_id = e.edu_id left join people p on pi.people_id = p.people_id left join people_pro pp on pi.people_id = pp.people_id  where pi.item_id = ? and pp.people_dep_id = ? order by p.people_name", [$item_id, $people_dep_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_item_job($item_id, $people_dep_id)
  {
    // $sql = "select p.people_id, p.people_name, p.people_surname, pd.people_dep_id from people p left join people_pro pp on p.people_id = pp.people_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where pp.people_stagov_id = 12 and pd.people_dep_id = $people_dep_id order by p.people_name";
    // $res = Database::run($this->link, $sql, $params ?? []);

    [$sql, $params] = ["select pi.id, pi.item_id, pi.title, pi.url, pi.dt, pi.step, e.edu, p.people_id, p.people_name, p.people_surname, pp.people_dep_id from people_item pi left join people p on pi.people_id = p.people_id left join edus e on pi.edu_id = e.edu_id left join people_pro pp on p.people_id = pp.people_id where pi.item_id = ? and pp.people_stagov_id = 12 and pp.people_dep_id = ? order by p.people_name", [$item_id, $people_dep_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_item_head_dept($item_id)
  {
    [$sql, $params] = ["select pi.id, pi.item_id, pi.title, pi.url, pi.dt, pi.step, e.edu, p.people_name, p.people_surname, pd.people_dep_name from people_item pi left join edus e on pi.edu_id = e.edu_id left join people p on pi.people_id = p.people_id left join people_pro pp on pi.people_id = pp.people_id left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id left join people_dep pd on pp.people_dep_id = pd.people_dep_id where pi.item_id = ? and pp.people_stagov_id = 5 order by p.people_name", [$item_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // get for select system
  function get_item_personnel($people_id, $item_id = null)
  {
    if (empty($item_id)):
      [$sql, $params] = ["select pi.id, pi.edu_id, i.item as i_item, pi.item_id, pi.people_id, pi.title, pi.url, pi.dt, pi.step, e.edu from $this->table pi left join edus e on pi.edu_id = e.edu_id left join items i on pi.item_id = i.item_id where pi.people_id = ?", [$people_id]];
    else:
      [$sql, $params] = ["select pi.id, pi.edu_id, i.item as i_item, pi.item_id, pi.people_id, pi.title, pi.url, pi.dt, pi.step, e.edu from $this->table pi left join edus e on pi.edu_id = e.edu_id left join items i on pi.item_id = i.item_id where pi.item_id = ? and pi.people_id = ?", [$item_id, $people_id]];
    endif;
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // อ่านเอกสารตามข้อสำหรับครู 
  // teacher/personnel_item_report.php
  function get_item_personnel_report($people_id, $item_id)
  {
    [$sql, $params] = ["select i.item, pd.people_dep_name, pi.id, pi.item_id, pi.title, pi.url, pi.dt, pi.step, e.edu, p.people_name, p.people_surname from $this->table pi left join edus e on pi.edu_id = e.edu_id left join items i on pi.item_id = i.item_id left join people_dep pd on pd.people_dep_id = i.people_dep_id left join people p on pi.people_id = p.people_id where pi.item_id = ? and pi.people_id = ? order by pd.people_dep_id, i.item_id", [$item_id, $people_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // get for personnel_item
  function get_all($people_id, $item_id)
  {
    if (is_null($item_id))
      [$sql, $params] = ["select i.item_id, e.edu, i.item, pd.people_dep_name, pi.id, pi.edu_id, pi.title, pi.url, pi.dt, pi.step from items i left join personnel_item pi on i.item_id = pi.item_id left join edus e on pi.edu_id = e.edu_id left join people_dep pd on i.people_dep_id = pd.people_dep_id where pi.people_id = ? and i.status = 1 order by i.people_dep_id", ["$people_id"]];
    else
      [$sql, $params] = ["select i.item_id, e.edu, i.item, pd.people_dep_name, pi.id, pi.edu_id, pi.title, pi.url, pi.dt, pi.step from items i left join personnel_item pi on i.item_id = pi.item_id left join edus e on pi.edu_id = e.edu_id left join people_dep pd on i.people_dep_id = pd.people_dep_id where pi.people_id = ? and i.status = 1 and pi.item_id = ? order by i.people_dep_id", ["$people_id", $item_id]];

    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_personnel_item2($people_id, $edu_id, $item_id = null)
  {
    if (is_null($item_id))
      [$sql, $params] = ["select i.item_id, e.edu, i.item, pd.people_dep_name, pi.id, pi.edu_id, pi.title, pi.url, pi.dt, pi.step from items i left join personnel_item pi on i.item_id = pi.item_id left join edus e on pi.edu_id = e.edu_id left join people_dep pd on i.people_dep_id = pd.people_dep_id where pi.people_id = ? and i.status = 1 and pi.edu_id = ? order by i.people_dep_id", ["$people_id", $edu_id]];
    else
      [$sql, $params] = ["select i.item_id, e.edu, i.item, pd.people_dep_name, pi.id, pi.edu_id, pi.title, pi.url, pi.dt, pi.step from items i left join personnel_item pi on i.item_id = pi.item_id left join edus e on pi.edu_id = e.edu_id left join people_dep pd on i.people_dep_id = pd.people_dep_id where pi.people_id = ? and i.status = 1 and pi.edu_id = ? and pi.item_id = ? order by i.people_dep_id", ["$people_id", $edu_id, $item_id]];

    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // อ่านข้อมูลการส่งเอกสารของผู้ดูแลระบบงาน โดยรหัสข้อประเมิน
  // admin/personnel_item.php
  function get_personnel_item_admin($item_id)
  {
    [$sql, $params] = ["
      select i.item_id, i.item, pd.people_dep_id, pd.people_dep_name, p.people_name, p.people_surname, pi.id, pi.title, pi.url, pi.dt, pi.step 
      from people_item pi 
        left join items i on pi.item_id = i.item_id
        left join people p on pi.people_id = p.people_id
        left join people_pro pp on p.people_id = pp.people_id
        left join people_stagov ps on pp.people_stagov_id = ps.people_stagov_id
        left join people_dep pd on pp.people_dep_id = pd.people_dep_id
      where pi.item_id = ? and pp.people_stagov_id in (7,9,10,11)", [$item_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // อ่านข้อมูลการส่งเอกสารของผู้ดูแลระบบงาน โดยแผนกวิชา
  // admin/people_item_summary.php
  // owner = เจ้าของระบบ
  function get_personnel_item_per_dept_admin($people_dep_id, $owner)
  {
    [$sql, $params] = ["
    select i.item_id, i.item, p.people_id, p.people_name, p.people_surname, pp.people_dep_id, pi.item_id, pi.title, pi.url, pi.dt, i.people_dep_id from people p 
      left join people_pro pp on p.people_id = pp.people_id
      left join people_item pi on p.people_id = pi.people_id 
      left join items i on pi.item_id = i.item_id 
      where i.people_dep_id = ? and pp.people_stagov_id in (7, 9, 10, 11) and pp.people_dep_id = ?
      order by i.item_id", [$owner, $people_dep_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // อ่านเอกสารสำหรับผู้ประเมินประเภทที่ 2 (เจ้าหน้าที่)
  // pages/assessor/assess_type2.php
  function get_employee_item($item_id)
  {
    $sql = "
      select i.item_id, i.item, p.people_id, p.people_name, p.people_surname, pp.people_dep_id, pd.people_dep_name, pi.id, pi.title, pi.url, pi.dt, pi.step, i.people_dep_id from people p 
        left join people_pro pp on p.people_id = pp.people_id
        left join people_item pi on p.people_id = pi.people_id 
        left join people_dep pd on pp.people_dep_id = pd.people_dep_id
        left join items i on pi.item_id = i.item_id 
        where pp.people_stagov_id = 12 and pi.item_id = ?  and pi.people_id = ?
        order by i.item_id";
    $params = [$item_id, $_SESSION["sess_id"] ?? ""];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // อ่านเอกสารสำหรับผู้ประเมินประเภทที่ 2 (Admin กลุ่ม เจ้าหน้าที่)
  // pages/assessor/
  function get_employee_item_admin($item_id)
  {
    [$sql, $params] = ["
      select i.item_id, i.item, e.edu, p.people_id, p.people_name, p.people_surname, pp.people_dep_id, pd.people_dep_name, pi.id, pi.title, pi.url, pi.dt, pi.step, i.people_dep_id from people p 
        left join people_pro pp on p.people_id = pp.people_id
        left join people_item pi on p.people_id = pi.people_id 
        left join people_dep pd on pp.people_dep_id = pd.people_dep_id
        left join items i on pi.item_id = i.item_id 
        left join edus e on pi.edu_id = e.edu_id 
        where pp.people_stagov_id = 12 and pi.item_id = ? 
        order by i.item_id", [$item_id]];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }


  function ch_stepUp($id)
  {
    [$sql, $params] = ["update $this->table set step = 2 where $this->pk=?", [$id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      error_log((string)$th);
      return false;
    }
  }

  function ch_stepDown($id)
  {
    [$sql, $params] = ["update $this->table set step = 1 where $this->pk=?", [$id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      error_log((string)$th);
      return false;
    }
  }

  function save($id, $edu_id, $item_id, $people_id, $title, $url)
  {
    if (is_null($id))
      [$sql, $params] = ["insert into $this->table values(null, ?, ?, ?, ?, ?, now(), 1)", [$edu_id, $item_id, "$people_id", "$title", "$url"]];
    else
      [$sql, $params] = ["update $this->table set title=?, url=? where $this->pk = ? and people_id = ?", ["$title", "$url", $id, "$people_id"]];

    // echo $sql;
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      error_log((string)$th);
      return false;
    }
  }

  function delete($id, $people_id = null)
  {
    if ($people_id === null)
      [$sql, $params] = ["delete from $this->table where id = ?", [$id]];
    else
      [$sql, $params] = ["delete from $this->table where id = ? and people_id = ?", [$id, $people_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }
}
