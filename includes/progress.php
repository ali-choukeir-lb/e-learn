<?php

function ensure_course_progress_table(PDO $pdo): void {
  static $checked = false;
  if ($checked) return;

  $pdo->exec("
    CREATE TABLE IF NOT EXISTS course_progress (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      course_id INT NOT NULL,
      progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
      completed_at TIMESTAMP NULL DEFAULT NULL,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uniq_user_course (user_id, course_id),
      KEY idx_user_updated (user_id, updated_at),
      CONSTRAINT fk_progress_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
      CONSTRAINT fk_progress_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  ");

  $checked = true;
}

function set_course_progress(PDO $pdo, int $userId, int $courseId, int $percent): bool {
  ensure_course_progress_table($pdo);

  $percent = max(0, min(100, $percent));
  $completedAt = ($percent >= 100) ? date("Y-m-d H:i:s") : null;

  $stmt = $pdo->prepare("
    INSERT INTO course_progress (user_id, course_id, progress_percent, completed_at)
    VALUES (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
      progress_percent = VALUES(progress_percent),
      completed_at = VALUES(completed_at)
  ");

  $stmt->execute([$userId, $courseId, $percent, $completedAt]);
  return true;
}

function get_user_progress_map(PDO $pdo, int $userId): array {
  ensure_course_progress_table($pdo);
  $stmt = $pdo->prepare("
    SELECT course_id, progress_percent, completed_at, updated_at
    FROM course_progress
    WHERE user_id = ?
  ");
  $stmt->execute([$userId]);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $map = [];
  foreach ($rows as $row) {
    $map[(int)$row["course_id"]] = [
      "progress_percent" => (int)$row["progress_percent"],
      "completed_at" => $row["completed_at"],
      "updated_at" => $row["updated_at"],
    ];
  }

  return $map;
}

