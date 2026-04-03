<?php
require_once __DIR__ . '/bootstrap.php';

$host = getenv("DB_HOST") ?: "127.0.0.1";
$dbname = getenv("DB_NAME") ?: "elearn";
$appEnv = strtolower(trim((string)(getenv("APP_ENV") ?: "local")));
$allowInsecureDefaults = (
  ((string)(getenv("ALLOW_INSECURE_DB_DEFAULTS") ?: "")) === "1" ||
  in_array($appEnv, ["local", "development", "dev"], true)
);

$user = getenv("DB_USER");
$pass = getenv("DB_PASS");

if ($allowInsecureDefaults) {
  if ($user === false || trim((string)$user) === "") {
    $user = "root";
  }
  if ($pass === false) {
    $pass = "";
  }
}

if ($user === false || trim((string)$user) === "") {
  error_log("DB configuration missing DB_USER.");
  http_response_code(500);
  exit("Database configuration error.");
}

if ($pass === false || (!$allowInsecureDefaults && $pass === "")) {
  error_log("DB configuration missing DB_PASS (or insecure local mode not enabled).");
  http_response_code(500);
  exit("Database configuration error.");
}

try {
  $pdo = new PDO(
    "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
    $user,
    $pass,
    [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ]
  );
} catch (PDOException $e) {
  error_log("DB connection failed: " . $e->getMessage());
  http_response_code(500);
  exit("Database connection failed.");
}
