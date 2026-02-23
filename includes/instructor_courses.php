<?php

function ensure_instructor_courses_table(PDO $pdo): void {
  static $checked = false;
  if ($checked) return;

  $pdo->exec("
    CREATE TABLE IF NOT EXISTS instructor_courses (
      id INT AUTO_INCREMENT PRIMARY KEY,
      instructor_user_id INT NOT NULL,
      course_id INT NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uniq_instructor_course (instructor_user_id, course_id),
      KEY idx_instructor_created (instructor_user_id, created_at),
      KEY idx_course (course_id),
      CONSTRAINT fk_instructor_courses_user
        FOREIGN KEY (instructor_user_id) REFERENCES users(id)
        ON DELETE CASCADE,
      CONSTRAINT fk_instructor_courses_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  ");

  $checked = true;
}

function assign_instructor_to_course(PDO $pdo, int $instructorUserId, int $courseId): bool {
  ensure_instructor_courses_table($pdo);
  $stmt = $pdo->prepare("INSERT IGNORE INTO instructor_courses (instructor_user_id, course_id) VALUES (?, ?)");
  $stmt->execute([$instructorUserId, $courseId]);
  return $stmt->rowCount() > 0;
}

function get_instructor_course_ids(PDO $pdo, int $instructorUserId): array {
  ensure_instructor_courses_table($pdo);
  $stmt = $pdo->prepare("SELECT course_id FROM instructor_courses WHERE instructor_user_id = ?");
  $stmt->execute([$instructorUserId]);
  return array_map("intval", $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function get_instructor_courses(PDO $pdo, int $instructorUserId, int $limit = 100): array {
  ensure_instructor_courses_table($pdo);
  $limit = max(1, min(200, $limit));

  $sql = "
    SELECT c.id, c.title, c.category, c.level, c.short_desc, c.duration, c.created_at
    FROM instructor_courses ic
    INNER JOIN courses c ON c.id = ic.course_id
    WHERE ic.instructor_user_id = ?
    ORDER BY c.id DESC
    LIMIT $limit
  ";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([$instructorUserId]);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function is_instructor_course(PDO $pdo, int $instructorUserId, int $courseId): bool {
  ensure_instructor_courses_table($pdo);
  $stmt = $pdo->prepare("
    SELECT 1 FROM instructor_courses
    WHERE instructor_user_id = ? AND course_id = ?
    LIMIT 1
  ");
  $stmt->execute([$instructorUserId, $courseId]);
  return (bool)$stmt->fetchColumn();
}

function unassign_instructor_from_course(PDO $pdo, int $instructorUserId, int $courseId): bool {
  ensure_instructor_courses_table($pdo);
  $stmt = $pdo->prepare("
    DELETE FROM instructor_courses
    WHERE instructor_user_id = ? AND course_id = ?
  ");
  $stmt->execute([$instructorUserId, $courseId]);
  return $stmt->rowCount() > 0;
}

