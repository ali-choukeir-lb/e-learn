<?php
require_once __DIR__ . "/course_materials.php";
require_once __DIR__ . "/enrollments.php";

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

function ensure_material_progress_table(PDO $pdo): void {
  static $checked = false;
  if ($checked) return;

  ensure_course_materials_table($pdo);

  $pdo->exec("
    CREATE TABLE IF NOT EXISTS material_progress (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      course_id INT NOT NULL,
      material_id INT NOT NULL,
      is_completed TINYINT(1) NOT NULL DEFAULT 1,
      completed_at TIMESTAMP NULL DEFAULT NULL,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uniq_user_material (user_id, material_id),
      KEY idx_user_course (user_id, course_id),
      KEY idx_course_material (course_id, material_id),
      CONSTRAINT fk_material_progress_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
      CONSTRAINT fk_material_progress_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE CASCADE,
      CONSTRAINT fk_material_progress_material
        FOREIGN KEY (material_id) REFERENCES course_materials(id)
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

function get_course_progress_percent(PDO $pdo, int $userId, int $courseId): int {
  ensure_course_progress_table($pdo);
  $stmt = $pdo->prepare("
    SELECT progress_percent
    FROM course_progress
    WHERE user_id = ? AND course_id = ?
    LIMIT 1
  ");
  $stmt->execute([$userId, $courseId]);
  return (int)($stmt->fetchColumn() ?: 0);
}

function set_material_completion(PDO $pdo, int $userId, int $courseId, int $materialId, bool $isCompleted): bool {
  ensure_material_progress_table($pdo);
  $completedAt = $isCompleted ? date("Y-m-d H:i:s") : null;

  $stmt = $pdo->prepare("
    INSERT INTO material_progress (user_id, course_id, material_id, is_completed, completed_at)
    VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
      course_id = VALUES(course_id),
      is_completed = VALUES(is_completed),
      completed_at = VALUES(completed_at)
  ");
  $stmt->execute([$userId, $courseId, $materialId, $isCompleted ? 1 : 0, $completedAt]);
  return true;
}

function get_course_material_completion_map(PDO $pdo, int $userId, int $courseId): array {
  ensure_material_progress_table($pdo);
  $stmt = $pdo->prepare("
    SELECT material_id
    FROM material_progress
    WHERE user_id = ? AND course_id = ? AND is_completed = 1
  ");
  $stmt->execute([$userId, $courseId]);
  $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

  $map = [];
  foreach ($rows as $materialId) {
    $map[(int)$materialId] = true;
  }

  return $map;
}

function recalculate_course_progress(PDO $pdo, int $userId, int $courseId): int {
  ensure_course_progress_table($pdo);
  ensure_material_progress_table($pdo);

  $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM course_materials WHERE course_id = ?");
  $totalStmt->execute([$courseId]);
  $totalMaterials = (int)$totalStmt->fetchColumn();

  if ($totalMaterials <= 0) {
    set_course_progress($pdo, $userId, $courseId, 0);
    return 0;
  }

  $completedStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM course_materials cm
    INNER JOIN material_progress mp
      ON mp.material_id = cm.id
    WHERE cm.course_id = ?
      AND mp.user_id = ?
      AND mp.course_id = ?
      AND mp.is_completed = 1
  ");
  $completedStmt->execute([$courseId, $userId, $courseId]);
  $completedMaterials = (int)$completedStmt->fetchColumn();

  $percent = (int)floor(($completedMaterials * 100) / $totalMaterials);
  $percent = max(0, min(100, $percent));
  set_course_progress($pdo, $userId, $courseId, $percent);
  return $percent;
}

function recalculate_progress_for_course_enrollments(PDO $pdo, int $courseId): void {
  ensure_enrollments_table($pdo);
  $stmt = $pdo->prepare("SELECT user_id FROM enrollments WHERE course_id = ?");
  $stmt->execute([$courseId]);

  foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $userId) {
    recalculate_course_progress($pdo, (int)$userId, $courseId);
  }
}

function get_user_progress_map(PDO $pdo, int $userId): array {
  ensure_course_progress_table($pdo);
  ensure_enrollments_table($pdo);

  $courseIds = get_user_enrolled_course_ids($pdo, $userId);
  foreach ($courseIds as $courseId) {
    recalculate_course_progress($pdo, $userId, (int)$courseId);
  }

  $stmt = $pdo->prepare("
    SELECT cp.course_id, cp.progress_percent, cp.completed_at, cp.updated_at
    FROM course_progress cp
    INNER JOIN enrollments e
      ON e.user_id = cp.user_id
      AND e.course_id = cp.course_id
    WHERE cp.user_id = ?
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
