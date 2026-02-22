<?php
$host = getenv("DB_HOST") ?: "127.0.0.1";
$dbname = getenv("DB_NAME") ?: "elearn";
$user = getenv("DB_USER") ?: "root";
$pass = getenv("DB_PASS");
if ($pass === false) {
  $pass = "";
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
