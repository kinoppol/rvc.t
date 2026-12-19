<?php
class System {
  private $table = 'systems';
  private $pk = "people_dep_id";
  private $link;
  private $fields = "people_dep_id, people_dep_name, has_item";

  function __construct() {
    $this->link = Database::connect();
  }

  function get($people_dep_id = null) {
    if (is_null($people_dep_id)):
      [$sql, $params] = ["select $this->fields from $this->table", []];
    else:
      [$sql, $params] = ["select $this->fields from $this->table where $this->pk = ?", [$people_dep_id]];
    endif;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function has_item($people_dep_id) {
    [$sql, $params] = ["select $this->fields from $this->table where $this->pk = ?", [$people_dep_id]];
    return Database::run($this->link, $sql, $params ?? []);
  }

  function save($people_dep_id, $people_dep_name) {
    [$sql, $params] = ["insert into $this->table values(?, ?, 1)", [$people_dep_id, "$people_dep_name"]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }

  function toggle($people_dep_id) {
    [$sql, $params] = ["update $this->table set has_item = abs(has_item - 1) where $this->pk = ?", [$people_dep_id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }

  function delete($people_dep_id) {
    [$sql, $params] = ["delete from $this->table where $this->pk = ?", [$people_dep_id]];
    try {
      return Database::run($this->link, $sql, $params ?? []);
    } catch (\Throwable $th) {
      return false;
    }
  }
}