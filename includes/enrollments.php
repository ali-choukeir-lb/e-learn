<?php

function ensure_enrollments_table(PDO $pdo): void {
  static $checked = false;
  if ($checked) return;

  $pdo->exec("
    CREATE TABLE IF NOT EXISTS enrollments (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      course_id INT NOT NULL,
      enrolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uniq_user_course (user_id, course_id),
      KEY idx_user_enrolled (user_id, enrolled_at),
      KEY idx_course (course_id),
      CONSTRAINT fk_enrollments_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
      CONSTRAINT fk_enrollments_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  ");

  $checked = true;
}

function is_user_enrolled(PDO $pdo, int $userId, int $courseId): bool {
  ensure_enrollments_table($pdo);
  $stmt = $pdo->prepare("SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ? LIMIT 1");
  $stmt->execute([$userId, $courseId]);
  return (bool)$stmt->fetchColumn();
}

function enroll_user_in_course(PDO $pdo, int $userId, int $courseId): bool {
  ensure_enrollments_table($pdo);
  $stmt = $pdo->prepare("INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (?, ?)");
  $stmt->execute([$userId, $courseId]);
  return $stmt->rowCount() > 0;
}

function unenroll_user_from_course(PDO $pdo, int $userId, int $courseId): bool {
  ensure_enrollments_table($pdo);
  $stmt = $pdo->prepare("DELETE FROM enrollments WHERE user_id = ? AND course_id = ?");
  $stmt->execute([$userId, $courseId]);
  return $stmt->rowCount() > 0;
}

function count_user_enrollments(PDO $pdo, int $userId): int {
  ensure_enrollments_table($pdo);
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ?");
  $stmt->execute([$userId]);
  return (int)$stmt->fetchColumn();
}

function get_user_enrolled_course_ids(PDO $pdo, int $userId): array {
  ensure_enrollments_table($pdo);
  $stmt = $pdo->prepare("SELECT course_id FROM enrollments WHERE user_id = ?");
  $stmt->execute([$userId]);
  return array_map("intval", $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function get_user_enrolled_courses(PDO $pdo, int $userId, int $limit = 5): array {
  ensure_enrollments_table($pdo);

  $limit = max(1, min(50, $limit));
  $sql = "
    SELECT c.id, c.title, c.level, c.category, c.duration, e.enrolled_at
    FROM enrollments e
    INNER JOIN courses c ON c.id = e.course_id
    WHERE e.user_id = ?
    ORDER BY e.enrolled_at DESC
    LIMIT $limit
  ";

  $stmt = $pdo->prepare($sql);
  $stmt->execute([$userId]);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
