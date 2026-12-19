<?php
class Research
{
  private $table = 'research';
  private $pk = "r_id";
  private $link;
  private $fields = "r_id, title, author, advisor, abstract, url, status, level, grp_name, edu_id, people_dep_id";

  function __construct()
  {
    $this->link = Database::connect();
  }

  function get()
  {
    [$sql, $params] = ["select r.r_id, r.edu, r.level, r.title, r.author, r.advisor, r.abstract, r.url, r.status, pd.people_dep_id, pd.people_dep_name from $this->table r left join people_dep pd on r.people_dep_id = pd.people_dep_id where r.status = 1 order by r.edu, r.level", []];
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  // null, $edu, $level, $title, $author, $advisor, $abstract, $url, $people_dep_id)
  function save($id, $edu, $level, $title, $author, $advisor, $abstract, $url, $people_dep_id)
  {
    if (is_null($id)) {
      [$sql, $params] = ["INSERT INTO $this->table VALUES (null, ?, ?, ?, ?, ?, ?, ?, 1, ?)", ["$edu", $level, "$title", "$author", "$advisor", "$abstract", "$url", $people_dep_id]];
    } else {
      [$sql, $params] = ["UPDATE $this->table SET edu = ?, level = ?, title = ?, author = ?, advisor = ?, abstract = ?, url = ?, people_dep_id = ? WHERE $this->pk = ?", ["$edu", $level, "$title", "$author", "$advisor", "$abstract", "$url", $people_dep_id, $id]];
    }
    // echo $sql;
    return Database::run($this->link, $sql, $params ?? []);
  }

  function delete($id)
  {
    [$sql, $params] = ["DELETE from $this->table WHERE $this->pk = ?", [$id]];
    return Database::run($this->link, $sql, $params ?? []);
  }
}
