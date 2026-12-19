<?php
require_once __DIR__ . "/auto_load.php";
// ผู้ดูแลที่สวมสิทธิ์อยู่: ออกจากผู้ใช้ที่สวมสิทธิ์แล้วกลับเป็นผู้ดูแล
if (Impersonate::stop("logout")) {
  header("location: system/?p=impersonate");
  exit;
}
$_SESSION = [];
session_destroy();
header("location: .");
