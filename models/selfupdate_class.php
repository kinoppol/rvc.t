<?php
/**
 * อัปเดตระบบจาก git: git fetch + reset --hard (ไม่ใช้ pull จึงไม่ติด merge conflict)
 * คำสั่ง git ทั้งหมดเขียนตายตัวในโค้ด ไม่รับค่าจากผู้ใช้
 */
class SelfUpdate
{
  private string $root;
  const SKIP_DIRS = [".git", "logs", "node_modules", "public/files", "public/backup"];

  function __construct()
  {
    $this->root = str_replace("\\", "/", dirname(__DIR__));
  }

  function root(): string
  {
    return $this->root;
  }

  private function git(array $args, int $timeout = 30): array
  {
    $home = getenv("HOME");
    if (!$home || !is_writable($home)) $home = $this->root . "/logs";
    return Env::run(
      ["git", "-c", "safe.directory=" . $this->root, "-c", "core.quotepath=off", ...$args],
      $timeout,
      $this->root,
      ["GIT_TERMINAL_PROMPT" => "0", "HOME" => $home, "LC_ALL" => "C"]
    );
  }

  /** เหตุผลที่ใช้ปุ่มไม่ได้ (null = ใช้ได้) */
  function unavailable(): ?string
  {
    $cfg = Database::config() ?? [];
    if (($cfg["app"]["self_update"] ?? true) === false) return "ปิดการอัปเดตผ่านหน้าเว็บไว้ใน config.php (self_update => false)";
    if (!is_dir($this->root . "/.git")) return "โฟลเดอร์นี้ไม่ได้ติดตั้งด้วย git clone (ไม่พบ .git)";
    if (!Env::canRun()) return "proc_open ถูกปิดใน php.ini (disable_functions)";
    $v = $this->git(["--version"], 10);
    if ($v["code"] !== 0) return "ไม่พบคำสั่ง git บนเซิร์ฟเวอร์ (ติดตั้งด้วย apt-get install -y git)";
    if ($this->git(["remote", "get-url", "origin"], 10)["code"] !== 0) return "repo ยังไม่ได้ตั้ง remote origin (git remote add origin <url>)";
    if ($this->git(["rev-parse", "--verify", "HEAD"], 10)["code"] !== 0) return "repo ยังไม่มี commit";
    return null;
  }

  /** ตรวจว่าบัญชีเว็บเป็นเจ้าของไฟล์ทั้งหมด (Linux) คืนข้อความแนะนำหรือ null */
  function permissionProblem(): ?string
  {
    if (DIRECTORY_SEPARATOR === "\\" || !function_exists("posix_geteuid")) {
      // Windows หรือไม่มี posix: ตรวจเฉพาะว่าเขียนได้
      foreach ([$this->root, $this->root . "/.git"] as $d) {
        if (!is_writable($d)) return "โฟลเดอร์ $d เขียนไม่ได้";
      }
      return null;
    }
    $uid = posix_geteuid();
    $user = posix_getpwuid($uid)["name"] ?? (string)$uid;
    $bad = [];
    $it = new RecursiveIteratorIterator(
      new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS),
        function ($f) {
          $rel = substr(str_replace("\\", "/", $f->getPathname()), strlen($this->root) + 1);
          foreach (["logs", "node_modules", "public/files", "public/backup"] as $s) {
            if ($rel === $s || str_starts_with($rel, $s . "/")) return false;
          }
          return true;
        }
      ),
      RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($it as $f) {
      if (@fileowner($f->getPathname()) !== $uid) {
        $bad[] = substr($f->getPathname(), strlen($this->root) + 1);
        if (count($bad) >= 5) break;
      }
    }
    if (!$bad) return null;
    return "บัญชี $user ไม่ได้เป็นเจ้าของไฟล์บางส่วน (เช่น " . implode(", ", $bad) . ")\n"
      . "แก้ครั้งเดียวด้วย root: chown -R $user:$user " . $this->root;
  }

  /** ข้อมูลรุ่นปัจจุบัน (ไม่ใช้เครือข่าย) */
  function status(): array
  {
    $log = $this->git(["log", "-1", "--format=%h|%s|%an|%ci"], 10);
    $br = $this->git(["rev-parse", "--abbrev-ref", "HEAD"], 10);
    $branch = $br["code"] === 0 ? trim($br["out"]) : "-";
    $up = $this->git(["rev-parse", "--abbrev-ref", "@{u}"], 10);
    $dirty = $this->git(["status", "--porcelain", "--untracked-files=no"], 20);
    $parts = explode("|", trim($log["out"]), 4);
    return [
      "has_commit" => $log["code"] === 0,
      "hash" => $parts[0] ?? "",
      "subject" => $parts[1] ?? "",
      "author" => $parts[2] ?? "",
      "date" => $parts[3] ?? "",
      "branch" => $branch,
      "upstream" => $up["code"] === 0 ? trim($up["out"]) : "origin/main",
      "dirty" => array_values(array_filter(array_map("rtrim", explode("\n", $dirty["out"])))),
    ];
  }

  private function fetch(): array
  {
    $r = ["code" => -1, "out" => ""];
    for ($i = 0; $i < 3; $i++) {
      $r = $this->git(["fetch", "--prune", "origin"], 120);
      if ($r["code"] === 0 || !str_contains($r["out"], "Could not resolve host")) break;
      sleep(2);
    }
    if ($r["code"] !== 0) $r["hint"] = self::explain($r["out"], $r["timeout"] ?? false);
    return $r;
  }

  /** ตรวจหา commit ใหม่ */
  function check(): array
  {
    $f = $this->fetch();
    if ($f["code"] !== 0) return ["ok" => false, "output" => $f["out"], "hint" => $f["hint"] ?? ""];
    $up = $this->status()["upstream"];
    $log = $this->git(["log", "--format=%h|%s|%an|%ci", "HEAD.." . $up], 20);
    $commits = [];
    foreach (array_filter(explode("\n", trim($log["out"]))) as $line) {
      $p = explode("|", $line, 4);
      $commits[] = ["hash" => $p[0], "subject" => $p[1] ?? "", "author" => $p[2] ?? "", "date" => $p[3] ?? ""];
    }
    return ["ok" => $log["code"] === 0, "commits" => $commits, "output" => $f["out"] . $log["out"]];
  }

  /** อัปเดต: fetch → reset --hard upstream → ล้าง OPcache */
  function update(): array
  {
    $f = $this->fetch();
    if ($f["code"] !== 0) return ["ok" => false, "output" => $f["out"], "hint" => $f["hint"] ?? ""];
    $before = trim($this->git(["rev-parse", "--short", "HEAD"], 10)["out"]);
    $up = $this->status()["upstream"];
    $r = $this->git(["reset", "--hard", $up], 120);
    if ($r["code"] !== 0) return ["ok" => false, "output" => $f["out"] . $r["out"], "hint" => self::explain($r["out"], $r["timeout"])];
    $after = trim($this->git(["rev-parse", "--short", "HEAD"], 10)["out"]);
    if (function_exists("opcache_reset")) @opcache_reset();
    return ["ok" => true, "before" => $before, "after" => $after, "output" => $f["out"] . $r["out"]];
  }

  static function explain(string $out, bool $timeout = false): string
  {
    if ($timeout) return "git ใช้เวลานานเกินกำหนด ตรวจการเชื่อมต่อเครือข่ายของเซิร์ฟเวอร์";
    if (str_contains($out, "Could not resolve host")) return "เซิร์ฟเวอร์แปลงชื่อโฮสต์ของ remote ไม่ได้ (DNS) ทดสอบด้วย getent hosts github.com ในนามบัญชีเว็บ";
    if (str_contains($out, "could not read Username") || str_contains($out, "Permission denied (publickey)") || str_contains($out, "Authentication failed"))
      return "บัญชีเว็บไม่มีสิทธิ์อ่าน repo ให้ตั้ง deploy key แบบอ่านอย่างเดียว";
    if (str_contains($out, "dubious ownership")) return "เจ้าของไฟล์ไม่ตรงกับบัญชีที่รัน git ให้ chown โฟลเดอร์โปรเจกต์";
    if (str_contains($out, "index.lock")) return "มี git อีกโปรเซสทำงานอยู่ หรือค้างจากครั้งก่อน (ลบ .git/index.lock เมื่อแน่ใจว่าไม่มี git รันอยู่)";
    if (str_contains($out, "Permission denied")) return "บัญชีเว็บเขียนไฟล์บางไฟล์ไม่ได้ ให้ chown โฟลเดอร์โปรเจกต์";
    if (str_contains($out, "unknown revision") || str_contains($out, "ambiguous argument")) return "ไม่พบ branch ปลายทาง ตั้ง upstream ด้วย git branch -u origin/main";
    return "";
  }
}
