<?php
class Doc {
  private $table = 'docs';
  private $pk = "id";
  private $link;
  private $fields = "id, title, dt, url, is_open, people_dep_id";

  function __construct() {
    $this->link = Database::connect();
  }

  function get($id, $people_dep_id) {
    if ($id == ""):
      if ($people_dep_id == ""):
        [$sql, $params] = ["select d.id, d.title, d.dt, d.url, d.is_open, pd.people_dep_id, pd.people_dep_name from $this->table d left join people_dep pd on d.people_dep_id = pd.people_dep_id order by pd.people_dep_id", []];
      else:
        [$sql, $params] = ["select d.id, d.title, d.dt, d.url, d.is_open, pd.people_dep_id, pd.people_dep_name from $this->table d left join people_dep pd on d.people_dep_id = pd.people_dep_id where d.people_dep_id = ? order by pd.people_dep_id", [$people_dep_id]];
      endif;
    else:
      if ($people_dep_id == ""):
        [$sql, $params] = ["select d.id, d.title, d.dt, d.url, d.is_open, pd.people_dep_id, pd.people_dep_name from $this->table d left join people_dep pd on d.people_dep_id = pd.people_dep_id where d.$this->pk = ? order by pd.people_dep_id", [$id]];
      else:
        [$sql, $params] = ["select d.id, d.title, d.dt, d.url, d.is_open, pd.people_dep_id, pd.people_dep_name from $this->table d left join people_dep pd on d.people_dep_id = pd.people_dep_id where d.people_dep_id = ? and $this->pk = ? order by pd.people_dep_id", [$people_dep_id, $id]];
      endif;
    endif;
    // echo "ID: $id, PD: $people_dep_id, <br>SQL: $sql";
    return Database::run($this->link, $sql, $params ?? []);
  }

  function get_open() {
    [$sql, $params] = ["select d.id, d.title, d.dt, d.url, d.is_open, pd.people_dep_id, pd.people_dep_name from $this->table d left join people_dep pd on d.people_dep_id = pd.people_dep_id where is_open = 1 order by pd.people_dep_id", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function save($id, $title, $url, $is_open, $people_dep_id) {
    if (is_null($id)):
      [$sql, $params] = ["insert into $this->table values(null, ?, now(), ?, ?, ?)", ["$title", "$url", $is_open, $people_dep_id]];
    else:
      [$sql, $params] = ["update $this->table set title=?, url=?, is_open = ? where $this->pk = ?", ["$title", "$url", $is_open, $id]];
    endif;
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }

  function delete($id) {
    [$sql, $params] = ["delete from $this->table where $this->pk = ?", [$id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }
}