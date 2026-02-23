<?php

function ensure_wishlist_table(PDO $pdo): void {
  static $checked = false;
  if ($checked) return;

  $pdo->exec("
    CREATE TABLE IF NOT EXISTS wishlists (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      course_id INT NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uniq_user_course (user_id, course_id),
      KEY idx_user_created (user_id, created_at),
      KEY idx_course (course_id),
      CONSTRAINT fk_wishlist_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
      CONSTRAINT fk_wishlist_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  ");

  $checked = true;
}

function add_course_to_wishlist(PDO $pdo, int $userId, int $courseId): bool {
  ensure_wishlist_table($pdo);
  $stmt = $pdo->prepare("INSERT IGNORE INTO wishlists (user_id, course_id) VALUES (?, ?)");
  $stmt->execute([$userId, $courseId]);
  return $stmt->rowCount() > 0;
}

function remove_course_from_wishlist(PDO $pdo, int $userId, int $courseId): bool {
  ensure_wishlist_table($pdo);
  $stmt = $pdo->prepare("DELETE FROM wishlists WHERE user_id = ? AND course_id = ?");
  $stmt->execute([$userId, $courseId]);
  return $stmt->rowCount() > 0;
}

function is_course_in_wishlist(PDO $pdo, int $userId, int $courseId): bool {
  ensure_wishlist_table($pdo);
  $stmt = $pdo->prepare("SELECT 1 FROM wishlists WHERE user_id = ? AND course_id = ? LIMIT 1");
  $stmt->execute([$userId, $courseId]);
  return (bool)$stmt->fetchColumn();
}

function get_user_wishlist_course_ids(PDO $pdo, int $userId): array {
  ensure_wishlist_table($pdo);
  $stmt = $pdo->prepare("SELECT course_id FROM wishlists WHERE user_id = ?");
  $stmt->execute([$userId]);
  return array_map("intval", $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function get_user_wishlist_courses(PDO $pdo, int $userId, int $limit = 50): array {
  ensure_wishlist_table($pdo);
  $limit = max(1, min(100, $limit));

  $sql = "
    SELECT c.id, c.title, c.category, c.level, c.short_desc, c.duration, w.created_at AS wished_at
    FROM wishlists w
    INNER JOIN courses c ON c.id = w.course_id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
    LIMIT $limit
  ";

  $stmt = $pdo->prepare($sql);
  $stmt->execute([$userId]);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

