<?php

function ensure_course_materials_table(PDO $pdo): void {
  static $checked = false;
  if ($checked) return;

  $pdo->exec("
    CREATE TABLE IF NOT EXISTS course_materials (
      id INT AUTO_INCREMENT PRIMARY KEY,
      course_id INT NOT NULL,
      title VARCHAR(255) NOT NULL,
      file_path VARCHAR(255) NOT NULL,
      file_name VARCHAR(255) NOT NULL,
      file_size INT UNSIGNED NOT NULL DEFAULT 0,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_course_created (course_id, created_at),
      CONSTRAINT fk_course_materials_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  ");

  $checked = true;
}

function course_materials_storage_dir(): string {
  $custom = trim((string)(getenv("COURSE_PDF_STORAGE_DIR") ?: ""));
  if ($custom !== "") {
    return rtrim($custom, "\\/");
  }

  // Keep uploads outside web root by default (e.g. C:\xampp\elearn_private\course_pdfs).
  return dirname(dirname(dirname(__DIR__))) . DIRECTORY_SEPARATOR . "elearn_private" . DIRECTORY_SEPARATOR . "course_pdfs";
}

function legacy_course_materials_storage_dir(): string {
  return dirname(__DIR__) . DIRECTORY_SEPARATOR . "storage" . DIRECTORY_SEPARATOR . "course_pdfs";
}

function course_materials_storage_dirs(): array {
  $dirs = [course_materials_storage_dir()];
  $legacy = legacy_course_materials_storage_dir();

  if (!in_array($legacy, $dirs, true)) {
    $dirs[] = $legacy;
  }

  return $dirs;
}

function ensure_course_materials_storage_dir(): void {
  $dir = course_materials_storage_dir();
  if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
    throw new RuntimeException("Could not create PDF storage directory.");
  }
}

function resolve_course_material_path(string $storedName): ?string {
  $relative = basename($storedName);
  if ($relative === "") return null;

  foreach (course_materials_storage_dirs() as $dir) {
    $baseDir = realpath($dir);
    if (!$baseDir) continue;

    $fullPath = $baseDir . DIRECTORY_SEPARATOR . $relative;
    $realFile = realpath($fullPath);
    if (!$realFile || !is_file($realFile)) continue;

    $prefix = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (strpos($realFile, $prefix) !== 0) continue;

    return $realFile;
  }

  return null;
}

function sanitize_material_title(string $value, string $fallback = "Course PDF"): string {
  $value = trim($value);
  if ($value === "") $value = $fallback;
  if (strlen($value) > 255) $value = substr($value, 0, 255);
  return $value;
}

function get_course_materials(PDO $pdo, int $courseId): array {
  ensure_course_materials_table($pdo);
  $stmt = $pdo->prepare("
    SELECT id, course_id, title, file_path, file_name, file_size, created_at
    FROM course_materials
    WHERE course_id = ?
    ORDER BY created_at DESC, id DESC
  ");
  $stmt->execute([$courseId]);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_course_material(PDO $pdo, int $materialId): ?array {
  ensure_course_materials_table($pdo);
  $stmt = $pdo->prepare("
    SELECT id, course_id, title, file_path, file_name, file_size, created_at
    FROM course_materials
    WHERE id = ?
    LIMIT 1
  ");
  $stmt->execute([$materialId]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  return $row ?: null;
}

function upload_course_pdf(PDO $pdo, int $courseId, array $file, string $customTitle = ""): array {
  ensure_course_materials_table($pdo);
  ensure_course_materials_storage_dir();

  if (($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    throw new RuntimeException("Please choose a PDF file to upload.");
  }

  $tmp = (string)($file["tmp_name"] ?? "");
  if ($tmp === "" || !is_uploaded_file($tmp)) {
    throw new RuntimeException("Invalid upload payload.");
  }

  $size = (int)($file["size"] ?? 0);
  $maxBytes = 20 * 1024 * 1024;
  if ($size <= 0 || $size > $maxBytes) {
    throw new RuntimeException("PDF must be between 1 byte and 20MB.");
  }

  $originalName = (string)($file["name"] ?? "material.pdf");
  $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
  if ($ext !== "pdf") {
    throw new RuntimeException("Only PDF files are allowed.");
  }

  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime = (string)$finfo->file($tmp);
  if (!in_array($mime, ["application/pdf", "application/x-pdf"], true)) {
    throw new RuntimeException("Uploaded file is not a valid PDF.");
  }

  $storedName = bin2hex(random_bytes(16)) . ".pdf";
  $targetPath = course_materials_storage_dir() . DIRECTORY_SEPARATOR . $storedName;
  if (!move_uploaded_file($tmp, $targetPath)) {
    throw new RuntimeException("Failed to save PDF file.");
  }

  $titleFallback = pathinfo($originalName, PATHINFO_FILENAME);
  $title = sanitize_material_title($customTitle, $titleFallback !== "" ? $titleFallback : "Course PDF");
  $safeOriginal = basename($originalName);
  if (strlen($safeOriginal) > 255) $safeOriginal = substr($safeOriginal, 0, 255);

  $stmt = $pdo->prepare("
    INSERT INTO course_materials (course_id, title, file_path, file_name, file_size)
    VALUES (?, ?, ?, ?, ?)
  ");
  $stmt->execute([$courseId, $title, $storedName, $safeOriginal, $size]);

  return [
    "id" => (int)$pdo->lastInsertId(),
    "course_id" => $courseId,
    "title" => $title,
    "file_path" => $storedName,
    "file_name" => $safeOriginal,
    "file_size" => $size,
  ];
}

function delete_course_material(PDO $pdo, int $materialId): bool {
  ensure_course_materials_table($pdo);
  $material = get_course_material($pdo, $materialId);
  if (!$material) return false;

  $stmt = $pdo->prepare("DELETE FROM course_materials WHERE id = ?");
  $stmt->execute([$materialId]);
  if ($stmt->rowCount() <= 0) return false;

  $realFile = resolve_course_material_path((string)$material["file_path"]);
  if ($realFile !== null && is_file($realFile)) {
    @unlink($realFile);
  }

  return true;
}
