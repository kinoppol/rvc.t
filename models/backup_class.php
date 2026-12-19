<?php
/**
 * ส่งออก/นำเข้าข้อมูลทั้งระบบ เพื่อย้ายไปเซิร์ฟเวอร์ใหม่
 * - ส่งออก: ไฟล์ .zip (database.sql + manifest.json + files/ ไฟล์แนบ) หรือ .sql.gz ถ้าไม่มี ZipArchive
 * - นำเข้า: รับ .zip / .sql.gz / .sql (รวมไฟล์ที่ส่งออกจาก Adminer/phpMyAdmin/mysqldump)
 * ไม่ต้องใช้ mysqldump บนเซิร์ฟเวอร์
 */
class Backup
{
  const FORMAT = "teacher-rvc-backup/1";
  private mysqli $link;
  private string $root;

  function __construct(?mysqli $link = null)
  {
    $this->link = $link ?? Database::connect();
    $this->root = dirname(__DIR__);
  }

  static function workDir(string $sub = "backups"): string
  {
    $d = dirname(__DIR__) . "/logs/" . $sub;
    if (!is_dir($d)) @mkdir($d, 0770, true);
    return $d;
  }

  /** ตาราง (ไม่รวม view) พร้อมจำนวนแถวโดยประมาณ */
  function tables(): array
  {
    $res = $this->link->query("SELECT table_name AS t, table_rows AS r, data_length + index_length AS s
      FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name");
    return $res->fetch_all(MYSQLI_ASSOC);
  }

  private static function q(string $name): string
  {
    return "`" . str_replace("`", "``", $name) . "`";
  }

  // ---------------------------------------------------------------- export
  /** เขียน SQL ของทุกตารางลงไฟล์ คืน manifest */
  function exportSql(string $file, array $exclude = []): array
  {
    @set_time_limit(0);
    $fh = fopen($file, "wb");
    if (!$fh) throw new RuntimeException("สร้างไฟล์ส่งออกไม่ได้");
    $server = $this->link->server_info;
    $db = $this->link->query("SELECT DATABASE() d")->fetch_assoc()["d"];
    fwrite($fh, "-- teacher@RVC backup (" . self::FORMAT . ")\n-- database: $db\n-- server: $server\n-- created: " . date("c") . "\n\n");
    fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET time_zone='+00:00';\n\n");
    $this->link->query("SET time_zone='+00:00'");
    $counts = [];
    foreach ($this->tables() as $t) {
      $name = $t["t"];
      if (in_array($name, $exclude, true)) continue;
      $create = $this->link->query("SHOW CREATE TABLE " . self::q($name))->fetch_row()[1];
      $create = preg_replace('/ AUTO_INCREMENT=\d+/', "", $create);
      fwrite($fh, "DROP TABLE IF EXISTS " . self::q($name) . ";\n$create;\n\n");
      $res = $this->link->query("SELECT * FROM " . self::q($name), MYSQLI_USE_RESULT);
      $fields = $res->fetch_fields();
      $binary = [];
      foreach ($fields as $i => $f) {
        $binary[$i] = $f->charsetnr == 63 && in_array($f->type, [MYSQLI_TYPE_BLOB, MYSQLI_TYPE_TINY_BLOB, MYSQLI_TYPE_MEDIUM_BLOB,
          MYSQLI_TYPE_LONG_BLOB, MYSQLI_TYPE_STRING, MYSQLI_TYPE_VAR_STRING], true);
      }
      $cols = "(" . implode(", ", array_map(fn($f) => self::q($f->name), $fields)) . ")";
      $batch = [];
      $n = 0;
      while ($row = $res->fetch_row()) {
        $vals = [];
        foreach ($row as $i => $v) {
          if ($v === null) $vals[] = "NULL";
          elseif ($binary[$i]) $vals[] = $v === "" ? "''" : "0x" . bin2hex($v);
          else $vals[] = "'" . $this->link->real_escape_string($v) . "'";
        }
        $batch[] = "(" . implode(",", $vals) . ")";
        $n++;
        if (count($batch) >= 200) {
          fwrite($fh, "INSERT INTO " . self::q($name) . " $cols VALUES\n" . implode(",\n", $batch) . ";\n");
          $batch = [];
        }
      }
      if ($batch) fwrite($fh, "INSERT INTO " . self::q($name) . " $cols VALUES\n" . implode(",\n", $batch) . ";\n");
      $res->free();
      fwrite($fh, "\n");
      $counts[$name] = $n;
    }
    fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($fh);
    Database::applyTimeZone($this->link);
    $migrations = [];
    try {
      $r = $this->link->query("SELECT migration FROM app_migrations ORDER BY migration");
      while ($m = $r->fetch_row()) $migrations[] = $m[0];
    } catch (Throwable $e) {
    }
    return [
      "format" => self::FORMAT,
      "created_at" => date("c"),
      "source_db" => $db,
      "source_server" => $server,
      "php" => PHP_VERSION,
      "tables" => $counts,
      "migrations" => $migrations,
    ];
  }

  /** สร้างไฟล์สำรองพร้อมดาวน์โหลด คืน [path, filename, manifest] */
  function export(bool $withFiles = true, bool $withAdmins = true): array
  {
    $dir = self::workDir();
    $stamp = date("Ymd-His");
    $sql = "$dir/teacher-$stamp.sql";
    $exclude = $withAdmins ? [] : ["app_admins"];
    $manifest = $this->exportSql($sql, $exclude);
    $manifest["with_admins"] = $withAdmins;
    $files = $withFiles ? $this->uploadedFiles() : [];
    $manifest["files"] = count($files);

    if (class_exists("ZipArchive")) {
      $zipPath = "$dir/teacher-backup-$stamp.zip";
      $zip = new ZipArchive();
      if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException("สร้างไฟล์ zip ไม่ได้");
      $zip->addFile($sql, "database.sql");
      foreach ($files as $rel => $abs) $zip->addFile($abs, "files/" . $rel);
      $zip->addFromString("manifest.json", json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
      $zip->close();
      @unlink($sql);
      return [$zipPath, basename($zipPath), $manifest];
    }
    // ไม่มี ZipArchive: ส่งเฉพาะฐานข้อมูลแบบ gzip
    $gz = "$sql.gz";
    $in = fopen($sql, "rb");
    $out = gzopen($gz, "wb6");
    while (!feof($in)) gzwrite($out, fread($in, 1 << 20));
    fclose($in);
    gzclose($out);
    @unlink($sql);
    $manifest["files"] = 0;
    return [$gz, basename($gz), $manifest];
  }

  /** ไฟล์แนบใน public/files [ชื่อ => path] */
  function uploadedFiles(): array
  {
    $out = [];
    foreach (glob($this->root . "/public/files/*") ?: [] as $f) {
      $b = basename($f);
      if (is_file($f) && $b[0] !== "." && Security::safeFileName($b) !== "") $out[$b] = $f;
    }
    return $out;
  }

  /** ลบไฟล์สำรองเก่าในเครื่อง เก็บไว้ $keep ไฟล์ล่าสุด */
  static function prune(int $keep = 10): void
  {
    $files = glob(self::workDir() . "/teacher-*") ?: [];
    usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
    foreach (array_slice($files, $keep) as $f) @unlink($f);
  }

  // ---------------------------------------------------------------- import
  /**
   * เตรียมไฟล์นำเข้า: แตก zip/gz ให้เหลือ SQL
   * คืน ["sql" => path, "manifest" => ?array, "files_dir" => ?string, "cleanup" => [paths]]
   */
  static function prepare(string $path, string $originalName): array
  {
    $name = strtolower($originalName);
    $work = self::workDir("import") . "/" . bin2hex(random_bytes(6));
    @mkdir($work, 0770, true);
    $out = ["sql" => null, "manifest" => null, "files_dir" => null, "cleanup" => [$work]];

    if (str_ends_with($name, ".zip")) {
      if (!class_exists("ZipArchive")) throw new RuntimeException("เซิร์ฟเวอร์นี้ไม่มีส่วนขยาย zip (ZipArchive)");
      $zip = new ZipArchive();
      if ($zip->open($path) !== true) throw new RuntimeException("เปิดไฟล์ zip ไม่ได้");
      $sqlEntry = $zip->locateName("database.sql") !== false ? "database.sql" : null;
      for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = $zip->getNameIndex($i);
        if ($entry === "manifest.json") {
          $out["manifest"] = json_decode((string)$zip->getFromIndex($i), true);
        } elseif ($sqlEntry === null && preg_match('/\.sql$/i', $entry) && !str_contains($entry, "/")) {
          $sqlEntry = $entry;
        } elseif (preg_match('#^files/([^/]+)$#', $entry, $m) && Security::safeFileName($m[1]) !== "") {
          if (!is_dir("$work/files")) mkdir("$work/files", 0770, true);
          file_put_contents("$work/files/" . $m[1], $zip->getFromIndex($i));
          $out["files_dir"] = "$work/files";
        }
      }
      if ($sqlEntry === null) throw new RuntimeException("ไม่พบไฟล์ .sql ใน zip");
      file_put_contents("$work/database.sql", $zip->getFromName($sqlEntry));
      $zip->close();
      $out["sql"] = "$work/database.sql";
    } elseif (str_ends_with($name, ".gz")) {
      $in = gzopen($path, "rb");
      if (!$in) throw new RuntimeException("เปิดไฟล์ .gz ไม่ได้");
      $fo = fopen("$work/database.sql", "wb");
      while (!gzeof($in)) fwrite($fo, gzread($in, 1 << 20));
      gzclose($in);
      fclose($fo);
      $out["sql"] = "$work/database.sql";
    } elseif (str_ends_with($name, ".sql")) {
      $out["sql"] = $path;
    } else {
      throw new RuntimeException("รองรับเฉพาะไฟล์ .zip, .sql.gz และ .sql");
    }
    return $out;
  }

  /** นำเข้า SQL ลงฐานข้อมูลปัจจุบัน แล้วคัดลอกไฟล์แนบ */
  function import(array $prepared): array
  {
    @set_time_limit(0);
    $sql = (string)file_get_contents($prepared["sql"]);
    if (str_starts_with($sql, "\xEF\xBB\xBF")) $sql = substr($sql, 3);
    if (!preg_match('/CREATE\s+TABLE/i', $sql)) throw new RuntimeException("ไฟล์นี้ไม่มีคำสั่งสร้างตาราง (CREATE TABLE) จึงไม่ใช่ไฟล์สำรองทั้งระบบ");
    $isMaria = stripos($this->link->server_info, "mariadb") !== false;
    $count = 0;
    $tables = [];
    $this->link->query("SET FOREIGN_KEY_CHECKS=0");
    foreach (Migrator::splitSql($sql) as $stmt) {
      // ข้ามคำสั่งที่เปลี่ยนฐานข้อมูลปลายทาง
      if (preg_match('/^(CREATE\s+DATABASE|USE\s|DROP\s+DATABASE)/i', $stmt)) continue;
      if ($isMaria) {
        // collation ของ MySQL 8 ที่ MariaDB บางรุ่นไม่รู้จัก
        $stmt = preg_replace('/utf8mb4_0900_[a-z_]+/i', "utf8mb4_unicode_ci", $stmt);
        // MariaDB รันคอมเมนต์ /*!80xxx ... */ ของ MySQL 8 ด้วย ทำให้ error จึงตัดทิ้ง
        $stmt = preg_replace('#/\*!80\d{3}\s.*?\*/#s', "", $stmt);
        if (trim($stmt) === "") continue;
      }
      if (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([^`\s(]+)`?/i', $stmt, $m)) {
        $tables[] = $m[1];
        // ไฟล์บางแบบไม่มี DROP TABLE ก่อน CREATE
        $this->link->query("DROP TABLE IF EXISTS " . self::q($m[1]));
      }
      try {
        $this->link->query($stmt);
      } catch (Throwable $e) {
        $this->link->query("SET FOREIGN_KEY_CHECKS=1");
        throw new RuntimeException("คำสั่งที่ " . ($count + 1) . " ผิดพลาด: " . $e->getMessage() . "\n" . mb_substr($stmt, 0, 300));
      }
      $count++;
    }
    $this->link->query("SET FOREIGN_KEY_CHECKS=1");

    $copied = 0;
    if (!empty($prepared["files_dir"])) {
      $dest = $this->root . "/public/files";
      if (!is_dir($dest)) @mkdir($dest, 0775, true);
      foreach (glob($prepared["files_dir"] . "/*") ?: [] as $f) {
        if (@copy($f, $dest . "/" . basename($f))) $copied++;
      }
    }
    Database::applyTimeZone($this->link);  // ไฟล์สำรองตั้ง time_zone เป็น +00:00
    return ["statements" => $count, "tables" => array_values(array_unique($tables)), "files" => $copied];
  }

  static function cleanup(array $prepared): void
  {
    foreach ($prepared["cleanup"] ?? [] as $dir) self::rrmdir($dir);
  }

  private static function rrmdir(string $dir): void
  {
    if (!is_dir($dir)) return;
    foreach (scandir($dir) as $f) {
      if ($f === "." || $f === "..") continue;
      $p = "$dir/$f";
      is_dir($p) ? self::rrmdir($p) : @unlink($p);
    }
    @rmdir($dir);
  }

  /** ขนาดอัปโหลดสูงสุดที่ PHP รับได้ (ไบต์) */
  static function maxUpload(): int
  {
    $toBytes = function ($v) {
      $v = trim((string)$v);
      $n = (float)$v;
      switch (strtolower(substr($v, -1))) {
        case "g": $n *= 1024;
        case "m": $n *= 1024;
        case "k": $n *= 1024;
      }
      return (int)$n;
    };
    $a = $toBytes(ini_get("upload_max_filesize"));
    $b = $toBytes(ini_get("post_max_size"));
    return min($a ?: PHP_INT_MAX, $b ?: PHP_INT_MAX);
  }

  /** ไฟล์ที่ผู้ดูแลวางไว้บนเซิร์ฟเวอร์เอง (กรณีไฟล์ใหญ่เกินขนาดอัปโหลด) */
  static function serverFiles(): array
  {
    $out = [];
    foreach (glob(self::workDir("import") . "/*.{zip,gz,sql}", GLOB_BRACE) ?: [] as $f) {
      if (is_file($f)) $out[basename($f)] = $f;
    }
    return $out;
  }

  static function humanSize(int $bytes): string
  {
    $u = ["B", "KB", "MB", "GB"];
    $i = 0;
    $n = $bytes;
    while ($n >= 1024 && $i < 3) { $n /= 1024; $i++; }
    return round($n, 1) . " " . $u[$i];
  }
}
