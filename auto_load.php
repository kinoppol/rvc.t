<?php
ob_start();
spl_autoload_register(function ($class) {
  if (!preg_match('/^[A-Za-z0-9_]+$/', $class)) return;
  $file = __DIR__ . '/models/' . strtolower($class) . '_class.php';
  if (is_file($file)) require_once $file;
});
date_default_timezone_set("Asia/Bangkok"); // ฐานข้อมูล: Database::applyTimeZone()
ini_set('display_errors', '0');
ini_set('log_errors', '1');
Security::startSession();
Security::sendHeaders();
Security::guardController();
