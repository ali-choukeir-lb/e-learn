<?php
require_once __DIR__ . '/email.php';

function ensure_reset_columns(PDO $pdo): void {
  static $done = false;
  if ($done) return;

  $stmt = $pdo->prepare("
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'reset_token'
  ");
  $stmt->execute();

  if ((int)$stmt->fetchColumn() === 0) {
    $pdo->exec("
      ALTER TABLE users
      ADD COLUMN reset_token VARCHAR(64) DEFAULT NULL,
      ADD COLUMN reset_token_expires DATETIME DEFAULT NULL
    ");
  }

  $done = true;
}
