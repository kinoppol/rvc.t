<?php
class Item
{
  private $table = 'items';
  private $pk = "item_id";
  private $link;
  private $fields = "item_id, item, detail, date_limit, status, edu_id, people_dep_id, site_system";

  function __construct()
  {
    $this->link = Database::connect();
  }

  // อ่านรหัสรายการ PA ของปีงบประมาณนี้
  function get_PA() {
    $sql = "select i.item_id, e.edu from items i left join edus e on i.edu_id = e.edu_id where i.status = 1 and site_system = 1 and i.edu_id = ?";
    $params = [$_SESSION["sess_edu_id"]];
    return Database::run($this->link, $sql, $params ?? [])->fetch_object()->item_id;
  }

  // อ่านรหัส ของระบบสำหรับภาคเรียนนี้
  // system_type [0=ทั่วไป, 1=ระบบ PA, 2=ระบบรายงานการปฏิบัติงานครู, 3=ระบบ รายงานการปฏิบัติงาน]
  function get_site_system_id($site_system) {
    $sql = "select item_id from $this->table where status = 1 and edu_id = ? and site_system = ?";
    $params = [$_SESSION["sess_edu_id"], $site_system];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? [])->fetch_object()->item_id;
  }

  // get Item (หัวข้อเอกสาร)
  function get_item($item_id)
  {
    [$sql, $params] = ["select item from $this->table where status = 1 and $this->pk = ?", [$item_id]];
    return Database::run($this->link, $sql, $params ?? [])->fetch_object()->item;
  }

  function get_detail($item_id)
  {
    [$sql, $params] = ["select detail from $this->table where status = 1 and $this->pk = ?", [$item_id]];
    return Database::run($this->link, $sql, $params ?? [])->fetch_object()->detail;
  }

  function get($people_dep_id = null, $edu_id = null)
  {
    if (empty($people_dep_id) && empty($edu_id)):
      [$sql, $params] = ["select i.item_id, i.item, i.detail, i.date_limit, i.status, i.edu_id, i.people_dep_id, e.edu, pd.people_dep_name from $this->table i left join people_dep pd on i.people_dep_id = pd.people_dep_id left join edus e on i.edu_id = e.edu_id where i.status = 1", []];
    elseif (empty($people_dep_id)):
      [$sql, $params] = ["select i.item_id, i.item, i.detail, i.date_limit, i.status, i.edu_id, i.people_dep_id, e.edu, pd.people_dep_name from $this->table i left join people_dep pd on i.people_dep_id = pd.people_dep_id left join edus e on i.edu_id = e.edu_id where i.edu_id = ? and i.status = 1", [$edu_id]];
    elseif (empty($edu_id)):
      [$sql, $params] = ["select i.item_id, i.item, i.detail, i.date_limit, i.status, i.edu_id, i.people_dep_id, e.edu, pd.people_dep_name from $this->table i left join people_dep pd on i.people_dep_id = pd.people_dep_id left join edus e on i.edu_id = e.edu_id where i.people_dep_id = ? and i.status = 1", [$people_dep_id]];
    else:
      [$sql, $params] = ["select i.item_id, i.item, i.detail, i.date_limit, i.status, i.edu_id, i.people_dep_id, e.edu, pd.people_dep_name from $this->table i left join people_dep pd on i.people_dep_id = pd.people_dep_id left join edus e on i.edu_id = e.edu_id where i.people_dep_id = ? and i.edu_id = ? and i.status = 1", [$people_dep_id, $edu_id]];
    endif;
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function getAdmin($people_dep_id = null)
  {
    [$sql, $params] = ["select i.item_id, i.item, i.detail, i.date_limit, i.status, e.edu, site_system from items i left join edus e on i.edu_id = e.edu_id where i.status = 1 and i.people_dep_id = ? order by i.item_id desc", [$people_dep_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  // จำเป็นต้องส่งค่า ID (auto_increment) กลับด้วย
  function save($id, $item, $detail, $date_limit, $people_dep_id)
  {
    if (strlen($id) == 0) {
      [$sql, $params] = ["insert into $this->table values(null, ?, ?, ?, 1, ?, ?, 0)", [$item, $detail, $date_limit, $_SESSION["sess_edu_id"], $people_dep_id]];
    } else {
      [$sql, $params] = ["update $this->table set item = ?, detail = ?, date_limit = ?  where $this->pk = ?", ["$item", "$detail", "$date_limit", $id]];
    }
    // echo $sql;
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return $th;
    }
  }

  function chStatus($id)
  {
    [$sql, $params] = ["update $this->table set status = abs(status - 1) where $this->pk = ?", [$id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }

  // สิ่งที่ครูยังต้องส่งในภาคเรียนนี้ (ยังไม่ส่ง) เรียงตามกำหนดส่ง ไม่มีกำหนดอยู่ท้าย
  function todo($people_id, $edu_id)
  {
    $sql = "select i.item_id, i.item, i.date_limit, pd.people_dep_name
      from $this->table i left join people_dep pd on i.people_dep_id = pd.people_dep_id
      where i.edu_id = ? and i.status = 1
        and not exists (select 1 from people_item pi where pi.item_id = i.item_id and pi.people_id = ?)
      order by i.date_limit is null, i.date_limit, i.item";
    return Database::run($this->link, $sql, [$edu_id, $people_id]);
  }
}
