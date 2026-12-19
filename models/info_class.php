<?php
class Info {
  private $table = 'info';
  private $pk = "id";
  private $link;
  private $fields = "id, title, detail, attach, dt, info_type, status";

  function __construct() {
    $this->link = Database::connect();
  }

  function retrieve($id = null) {
    if (is_null($id)):
      [$sql, $params] = ["select $this->fields from $this->table where status = 1", []];
    else:
      [$sql, $params] = ["select $this->fields from $this->table where $this->pk = ? and status = 1", [$id]];
    endif;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function retrieveAdmin($type_id = null) {
    if (is_null($type_id)):
      [$sql, $params] = ["select $this->fields from $this->table", []];
    else:
      [$sql, $params] = ["select $this->fields from $this->table where info_type = ?", [$type_id]];
    endif;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function retrieveByType($type) {
    [$sql, $params] = ["select $this->fields from $this->table where info_type = ? and status = 1 order by dt desc", [$type]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function active() {
    [$sql, $params] = ["select $this->fields from $this->table where status = 1", []];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function save($id, $title, $detail, $file, $type_id) {
    if (is_null($id)):
      if (is_null($file)):
        [$sql, $params] = ["insert into $this->table values(null, ?, ?, null, now(), ?, 1)", ["$title", "$detail", $type_id]];
      else:
        [$sql, $params] = ["insert into $this->table values(null, ?, ?, ?, now(), ?, 1)", ["$title", "$detail", "$file", $type_id]];
      endif;
    else:
      if (is_null($file)):
        [$sql, $params] = ["update $this->table set title=?, detail=? where $this->pk = ?", ["$title", "$detail", $id]];
      else:
        [$sql, $params] = ["update $this->table set title=?, detail=?, attach=? where $this->pk = ?", ["$title", "$detail", "$file", $id]];
      endif;
    endif;
    // echo $sql;
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }

  function chStatus($id) {
    try {
      [$sql, $params] = ["update $this->table set status = abs(status - 1) where $this->pk = ?", [$id]];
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