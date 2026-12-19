<?php
/**
 * Client ของ RVC-ONE (SSO gateway + User-sync API)
 * ค่าการเชื่อมต่อทั้งหมดอยู่ที่ config.php คีย์ "oa" ที่เดียว — client_secret อ่านจาก env OA_CLIENT_SECRET ได้ด้วย
 * ห้าม log secret / token_id / token_key
 */
class RvcOne
{
  const DEFAULT_BASE = "https://workspace.rvc.ac.th/oa";
  const DEFAULT_CLIENT_ID = "t";
  const DEFAULT_REDIRECT = "https://t.rvc.ac.th/auth/callback.php";

  static function settings(): array
  {
    $c = (Database::config() ?? [])["oa"] ?? [];
    $envSecret = getenv("OA_CLIENT_SECRET");
    return [
      "base" => rtrim((string)($c["base"] ?? self::DEFAULT_BASE), "/"),
      "client_id" => (string)($c["client_id"] ?? self::DEFAULT_CLIENT_ID),
      "client_secret" => $envSecret !== false && $envSecret !== "" ? $envSecret : (string)($c["client_secret"] ?? ""),
      "secret_source" => $envSecret !== false && $envSecret !== "" ? "env" : (!empty($c["client_secret"]) ? "config" : ""),
      "redirect_uri" => (string)($c["redirect_uri"] ?? self::DEFAULT_REDIRECT),
      "sso_enabled" => (bool)($c["sso_enabled"] ?? true),
      "login_mode" => ($c["login_mode"] ?? "both") === "sso_only" ? "sso_only" : "both",
      "sync_types" => in_array($c["sync_types"] ?? "all", ["all", "staff", "student"], true) ? ($c["sync_types"] ?? "all") : "all",
    ];
  }

  static function configured(): bool
  {
    $s = self::settings();
    return $s["client_secret"] !== "" && $s["client_id"] !== "" && $s["base"] !== "";
  }

  static function ssoAvailable(): bool
  {
    return self::configured() && self::settings()["sso_enabled"];
  }

  /** ครูและบุคลากรลงชื่อเข้าใช้ด้วยชื่อผู้ใช้/รหัสผ่านได้หรือไม่ (โหมด "SSO เท่านั้น" มีผลเมื่อ SSO พร้อมใช้งานเท่านั้น) */
  static function passwordLoginAllowed(): bool
  {
    return !(self::ssoAvailable() && self::settings()["login_mode"] === "sso_only");
  }

  static function authorizeUrl(string $state): string
  {
    $s = self::settings();
    return $s["base"] . "/index.php?" . http_build_query([
      "client_id" => $s["client_id"],
      "redirect_uri" => $s["redirect_uri"],
      "state" => $state,
    ], "", "&", PHP_QUERY_RFC3986);
  }

  /**
   * เรียก API ฝั่ง server พร้อม HTTP Basic (client_id:client_secret)
   * คืน ["status" => int, "json" => ?array, "error" => ?string] — status 0 = เชื่อมต่อไม่ได้/timeout
   */
  static function request(string $method, string $path, array $fields = [], int $timeout = 20): array
  {
    $s = self::settings();
    $url = $s["base"] . $path;
    $body = http_build_query($fields);
    if ($method === "GET" && $fields) {
      $url .= (str_contains($url, "?") ? "&" : "?") . $body;
      $body = "";
    }
    $auth = "Authorization: Basic " . base64_encode($s["client_id"] . ":" . $s["client_secret"]);
    $headers = [$auth, "Accept: application/json", "User-Agent: teacher-rvc/1.0"];

    if (function_exists("curl_init")) {
      $ch = curl_init($url);
      $opt = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_FOLLOWLOCATION => false,
      ];
      if ($method === "POST") {
        $opt[CURLOPT_POST] = true;
        $opt[CURLOPT_POSTFIELDS] = $body;
        $opt[CURLOPT_HTTPHEADER][] = "Content-Type: application/x-www-form-urlencoded";
      }
      curl_setopt_array($ch, $opt);
      $raw = curl_exec($ch);
      $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
      $err = $raw === false ? curl_error($ch) : null;
      curl_close($ch);
      if ($raw === false) return ["status" => 0, "json" => null, "error" => "เชื่อมต่อ RVC-ONE ไม่ได้: " . $err];
    } else {
      $ctx = stream_context_create(["http" => [
        "method" => $method,
        "header" => implode("\r\n", array_merge($headers, $method === "POST" ? ["Content-Type: application/x-www-form-urlencoded"] : [])),
        "content" => $method === "POST" ? $body : "",
        "timeout" => $timeout,
        "ignore_errors" => true,
        "follow_location" => 0,
      ]]);
      $raw = @file_get_contents($url, false, $ctx);
      if ($raw === false) return ["status" => 0, "json" => null, "error" => "เชื่อมต่อ RVC-ONE ไม่ได้"];
      $status = 0;
      foreach ($http_response_header ?? [] as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) $status = (int)$m[1];
      }
    }
    $json = json_decode((string)$raw, true);
    return ["status" => $status, "json" => is_array($json) ? $json : null,
      "error" => is_array($json) ? null : "RVC-ONE ตอบกลับไม่ใช่ JSON (HTTP $status)"];
  }

  /** ตรวจโทเคน SSO ฝั่ง server — คืน ["valid" => bool, "user" => ?array, "error" => string] */
  static function verifyToken(string $tokenId, string $tokenKey): array
  {
    $r = self::request("POST", "/api/verify_token.php", ["token_id" => $tokenId, "token_key" => $tokenKey], 15);
    if ($r["status"] === 0 || $r["json"] === null) {
      return ["valid" => false, "user" => null, "error" => "unavailable", "detail" => $r["error"]];
    }
    $j = $r["json"];
    if ($r["status"] === 200 && ($j["valid"] ?? false) === true && isset($j["user"]["id"])) {
      return ["valid" => true, "user" => $j["user"], "org" => $j["org"] ?? null, "error" => ""];
    }
    return ["valid" => false, "user" => null, "error" => (string)($j["error"] ?? "HTTP " . $r["status"])];
  }

  /** ดึงผู้ใช้หนึ่งหน้า (retry เมื่อเครือข่ายล่ม / 5xx / 429 สูงสุด 3 ครั้ง) */
  static function fetchUsers(array $params): array
  {
    $last = null;
    for ($i = 0; $i < 3; $i++) {
      if ($i > 0) sleep(2 ** $i);
      $r = self::request("GET", "/api/users.php", $params, 60);
      $last = $r;
      if ($r["status"] === 0 || $r["status"] === 429 || $r["status"] >= 500) continue;
      return $r;
    }
    return $last;
  }

  /** อ่านข้อมูล RMS ที่ RVC-ONE ส่งต่อให้ (/api/rms.php) — ลองซ้ำเมื่อเครือข่ายขัดข้อง/5xx (ยกเว้น 502 rms_unavailable, 503 not_migrated) */
  static function fetchRms(array $params): array
  {
    $last = null;
    for ($i = 0; $i < 3; $i++) {
      if ($i > 0) sleep(2 ** $i);
      $r = self::request("GET", "/api/rms.php", $params, 90);
      $last = $r;
      $code = is_array($r["json"]) ? (string)($r["json"]["error"] ?? "") : "";
      if (in_array($code, ["rms_unavailable", "not_migrated"], true)) return $r;
      if ($r["status"] === 0 || $r["status"] === 429 || $r["status"] >= 500) continue;
      return $r;
    }
    return $last;
  }
}
