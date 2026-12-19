<?php
/**
 * จัดการ migration ของฐานข้อมูล
 * - ไฟล์อยู่ใน migrations/ ชื่อ YYYYMMDD_HHMMSS_คำอธิบาย.sql เรียงตามชื่อ
 * - ในไฟล์แบ่งส่วนด้วย "-- @up" และ "-- @down" (ถ้าไม่มี @up ทั้งไฟล์ถือเป็น up)
 * - ประวัติเก็บในตาราง app_migrations (batch เดียวกัน = รันพร้อมกัน)
 */
class Migrator
{
  private mysqli $link;
  private string $dir;

  function __construct(?mysqli $link = null)
  {
    $this->link = $link ?? Database::connect();
    $this->dir = dirname(__DIR__) . "/migrations";
    $this->ensureTable();
  }

  private function ensureTable(): void
  {
    $this->link->query("CREATE TABLE IF NOT EXISTS app_migrations (
      id INT AUTO_INCREMENT PRIMARY KEY,
      migration VARCHAR(190) NOT NULL UNIQUE,
      batch INT NOT NULL,
      checksum CHAR(64) NOT NULL,
      applied_by VARCHAR(100) NOT NULL DEFAULT '',
      applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  }

  /** รายชื่อไฟล์ทั้งหมด [name => path] เรียงตามชื่อ */
  function files(): array
  {
    $out = [];
    foreach (glob($this->dir . "/*.sql") ?: [] as $f) {
      $name = basename($f, ".sql");
      if (preg_match('/^\d{8}_\d{6}_[A-Za-z0-9_\-]+$/', $name)) $out[$name] = $f;
    }
    ksort($out, SORT_STRING);
    return $out;
  }

  /** ประวัติที่รันแล้ว [name => row] */
  function applied(): array
  {
    $out = [];
    $res = $this->link->query("SELECT migration, batch, checksum, applied_by, applied_at FROM app_migrations ORDER BY migration");
    while ($r = $res->fetch_assoc()) $out[$r["migration"]] = $r;
    return $out;
  }

  /** สถานะรวมสำหรับหน้าจอ */
  function status(): array
  {
    $applied = $this->applied();
    $rows = [];
    foreach ($this->files() as $name => $path) {
      $sum = hash_file("sha256", $path);
      $a = $applied[$name] ?? null;
      $rows[] = [
        "name" => $name,
        "applied" => (bool)$a,
        "batch" => $a["batch"] ?? null,
        "applied_at" => $a["applied_at"] ?? null,
        "applied_by" => $a["applied_by"] ?? null,
        "changed" => $a && $a["checksum"] !== $sum,
        "has_down" => trim($this->section($path, "down")) !== "",
      ];
      unset($applied[$name]);
    }
    // รันแล้วแต่ไม่มีไฟล์ (ถูกลบ)
    foreach ($applied as $name => $a) {
      $rows[] = ["name" => $name, "applied" => true, "batch" => $a["batch"], "applied_at" => $a["applied_at"],
        "applied_by" => $a["applied_by"], "changed" => false, "has_down" => false, "missing" => true];
    }
    return $rows;
  }

  function pending(): array
  {
    $applied = $this->applied();
    return array_values(array_filter(array_keys($this->files()), fn($n) => !isset($applied[$n])));
  }

  function source(string $name): ?string
  {
    $files = $this->files();
    return isset($files[$name]) ? file_get_contents($files[$name]) : null;
  }

  /** รัน migration ที่ค้างทั้งหมด คืน ["ok"=>bool, "ran"=>[...], "error"=>?string, "failed"=>?string] */
  function migrate(string $actor): array
  {
    $files = $this->files();
    $pending = $this->pending();
    $ran = [];
    if (!$pending) return ["ok" => true, "ran" => [], "error" => null, "failed" => null];
    $batch = (int)($this->link->query("SELECT COALESCE(MAX(batch),0)+1 b FROM app_migrations")->fetch_assoc()["b"]);
    foreach ($pending as $name) {
      try {
        $this->execute($this->section($files[$name], "up"));
        $stmt = $this->link->prepare("INSERT INTO app_migrations (migration, batch, checksum, applied_by) VALUES (?, ?, ?, ?)");
        $sum = hash_file("sha256", $files[$name]);
        $stmt->bind_param("siss", $name, $batch, $sum, $actor);
        $stmt->execute();
        $ran[] = $name;
      } catch (Throwable $e) {
        return ["ok" => false, "ran" => $ran, "error" => $e->getMessage(), "failed" => $name];
      }
    }
    return ["ok" => true, "ran" => $ran, "error" => null, "failed" => null];
  }

  /** ย้อนกลับ batch ล่าสุด (เฉพาะไฟล์ที่มีส่วน @down) */
  function rollback(): array
  {
    $files = $this->files();
    $res = $this->link->query("SELECT migration FROM app_migrations WHERE batch = (SELECT MAX(batch) FROM app_migrations) ORDER BY migration DESC");
    $names = [];
    while ($r = $res->fetch_assoc()) $names[] = $r["migration"];
    if (!$names) return ["ok" => true, "ran" => [], "error" => null, "failed" => null];
    foreach ($names as $n) {
      if (!isset($files[$n]) || trim($this->section($files[$n], "down")) === "") {
        return ["ok" => false, "ran" => [], "error" => "migration $n ไม่มีส่วน @down จึงย้อนกลับไม่ได้", "failed" => $n];
      }
    }
    $done = [];
    foreach ($names as $n) {
      try {
        $this->execute($this->section($files[$n], "down"));
        $stmt = $this->link->prepare("DELETE FROM app_migrations WHERE migration = ?");
        $stmt->bind_param("s", $n);
        $stmt->execute();
        $done[] = $n;
      } catch (Throwable $e) {
        return ["ok" => false, "ran" => $done, "error" => $e->getMessage(), "failed" => $n];
      }
    }
    return ["ok" => true, "ran" => $done, "error" => null, "failed" => null];
  }

  /** ดึงส่วน @up / @down ของไฟล์ */
  function section(string $path, string $which): string
  {
    $sql = str_replace("\r\n", "\n", (string)file_get_contents($path));
    if (!preg_match('/^--\s*@up\s*$/mi', $sql)) {
      return $which === "up" ? $sql : "";
    }
    $parts = preg_split('/^--\s*@(up|down)\s*$/mi', $sql, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = "";
    for ($i = 1; $i < count($parts); $i += 2) {
      if (strtolower($parts[$i]) === $which) $out .= $parts[$i + 1] ?? "";
    }
    return $out;
  }

  /** รัน SQL หลายคำสั่ง (คั่นด้วย ; ที่ไม่อยู่ในเครื่องหมายคำพูด) */
  function execute(string $sql): void
  {
    foreach (self::splitSql($sql) as $stmt) {
      $this->link->query($stmt);
    }
  }

  static function splitSql(string $sql): array
  {
    $out = [];
    $buf = "";
    $len = strlen($sql);
    $quote = null;
    for ($i = 0; $i < $len; $i++) {
      $c = $sql[$i];
      if ($quote === null) {
        if ($c === "-" && substr($sql, $i, 2) === "--") { // comment บรรทัด
          $nl = strpos($sql, "\n", $i);
          $i = $nl === false ? $len : $nl;
          $buf .= "\n";
          continue;
        }
        if ($c === "/" && substr($sql, $i, 2) === "/*" && substr($sql, $i, 3) !== "/*!") {
          $end = strpos($sql, "*/", $i + 2);
          $i = $end === false ? $len : $end + 1;
          continue;
        }
        if ($c === "'" || $c === '"' || $c === "`") $quote = $c;
        if ($c === ";") {
          if (trim($buf) !== "") $out[] = trim($buf);
          $buf = "";
          continue;
        }
      } elseif ($c === "\\" && $quote !== "`") {
        $buf .= $c . ($sql[$i + 1] ?? "");
        $i++;
        continue;
      } elseif ($c === $quote) {
        if (($sql[$i + 1] ?? "") === $quote) { $buf .= $c . $c; $i++; continue; }
        $quote = null;
      }
      $buf .= $c;
    }
    if (trim($buf) !== "") $out[] = trim($buf);
    return $out;
  }
}
