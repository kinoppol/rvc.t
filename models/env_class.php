<?php
/**
 * รันคำสั่งภายนอกแบบ array ผ่าน proc_open (ไม่ผ่าน shell จึงไม่มี shell injection) พร้อม timeout
 */
class Env
{
  static function canRun(): bool
  {
    if (!function_exists("proc_open")) return false;
    $disabled = array_map("trim", explode(",", (string)ini_get("disable_functions")));
    return !in_array("proc_open", $disabled, true);
  }

  static function run(array $argv, int $timeout, string $cwd, array $env = []): array
  {
    $tmp = tempnam(sys_get_temp_dir(), "upd");
    $proc = @proc_open($argv, [0 => ["pipe", "r"], 1 => ["file", $tmp, "w"], 2 => ["redirect", 1]],
      $pipes, $cwd, array_merge(getenv(), $env));
    if (!is_resource($proc)) {
      @unlink($tmp);
      return ["code" => -1, "out" => "start failed", "timeout" => false];
    }
    fclose($pipes[0]);
    $deadline = microtime(true) + $timeout;
    $exit = -1;
    $timedOut = false;
    while (true) {
      $st = proc_get_status($proc);
      if (!$st["running"]) { $exit = (int)$st["exitcode"]; break; }
      if (microtime(true) > $deadline) { $timedOut = true; proc_terminate($proc); break; }
      usleep(50000);
    }
    proc_close($proc);
    $out = (string)@file_get_contents($tmp);
    @unlink($tmp);
    return ["code" => $timedOut ? -1 : $exit, "out" => $out, "timeout" => $timedOut];
  }
}
