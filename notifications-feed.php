<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/notifications.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

if (empty($_SESSION["user"])) {
  http_response_code(401);
  echo json_encode(["ok" => false, "error" => "unauthenticated"], JSON_UNESCAPED_SLASHES);
  exit;
}

if (($_SESSION["user"]["role"] ?? "") === "admin") {
  echo json_encode([
    "ok" => true,
    "items" => [],
    "unread" => 0,
  ], JSON_UNESCAPED_SLASHES);
  exit;
}

$userId = (int)$_SESSION["user"]["id"];

try {
  $items = get_user_unread_notifications($pdo, $userId, 12);
  $unread = count_unread_notifications($pdo, $userId);

  echo json_encode([
    "ok" => true,
    "items" => $items,
    "unread" => $unread,
  ], JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
  error_log("Notifications feed failed: " . $e->getMessage());
  http_response_code(500);
  echo json_encode([
    "ok" => false,
    "error" => "server_error",
  ], JSON_UNESCAPED_SLASHES);
}

