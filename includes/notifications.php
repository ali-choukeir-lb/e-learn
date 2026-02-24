<?php

function purge_expired_notifications(PDO $pdo): int {
  return (int)$pdo->exec("
    DELETE FROM notifications
    WHERE created_at < (NOW() - INTERVAL 48 HOUR)
  ");
}

function ensure_notifications_table(PDO $pdo): void {
  static $tableChecked = false;
  static $cleanupChecked = false;

  if (!$tableChecked) {
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(180) NOT NULL,
        body VARCHAR(500) NOT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_created (created_at),
        KEY idx_user_created (user_id, created_at),
        KEY idx_user_read (user_id, is_read),
        CONSTRAINT fk_notifications_user
          FOREIGN KEY (user_id) REFERENCES users(id)
          ON DELETE CASCADE
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $tableChecked = true;
  }

  if (!$cleanupChecked) {
    $now = time();
    $lastCleanup = 0;
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION["notifications_cleanup_at"])) {
      $lastCleanup = (int)$_SESSION["notifications_cleanup_at"];
    }

    if ($lastCleanup <= 0 || ($now - $lastCleanup) >= 3600) {
      purge_expired_notifications($pdo);
      if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION["notifications_cleanup_at"] = $now;
      }
    }

    $cleanupChecked = true;
  }
}

function add_notification(PDO $pdo, int $userId, string $title, string $body): void {
  ensure_notifications_table($pdo);

  $title = trim($title);
  $body = trim($body);
  if ($title === "" || $body === "") return;

  if (strlen($title) > 180) $title = substr($title, 0, 180);
  if (strlen($body) > 500) $body = substr($body, 0, 500);

  $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, body) VALUES (?, ?, ?)");
  $stmt->execute([$userId, $title, $body]);
}

function get_user_notifications(PDO $pdo, int $userId, int $limit = 50): array {
  ensure_notifications_table($pdo);
  $limit = max(1, min(100, $limit));

  $stmt = $pdo->prepare("
    SELECT id, title, body, is_read, created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC, id DESC
    LIMIT $limit
  ");
  $stmt->execute([$userId]);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_user_unread_notifications(PDO $pdo, int $userId, int $limit = 20): array {
  ensure_notifications_table($pdo);
  $limit = max(1, min(50, $limit));

  $stmt = $pdo->prepare("
    SELECT id, title, body, created_at
    FROM notifications
    WHERE user_id = ? AND is_read = 0
    ORDER BY id DESC
    LIMIT $limit
  ");
  $stmt->execute([$userId]);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function count_unread_notifications(PDO $pdo, int $userId): int {
  ensure_notifications_table($pdo);
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
  $stmt->execute([$userId]);
  return (int)$stmt->fetchColumn();
}

function mark_notification_read(PDO $pdo, int $userId, int $notificationId): bool {
  ensure_notifications_table($pdo);
  $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
  $stmt->execute([$notificationId, $userId]);
  return $stmt->rowCount() > 0;
}

function mark_all_notifications_read(PDO $pdo, int $userId): int {
  ensure_notifications_table($pdo);
  $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
  $stmt->execute([$userId]);
  return (int)$stmt->rowCount();
}
