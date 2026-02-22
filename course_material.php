<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/course_materials.php";

if (empty($_SESSION["user"])) {
  $next = "/e-learn/courses.php";
  if (isset($_GET["id"])) {
    $next = "/e-learn/course_material.php?id=" . urlencode((string)$_GET["id"]);
  }
  header("Location: /e-learn/login.php?next=" . urlencode($next));
  exit;
}

$materialId = (int)($_GET["id"] ?? 0);
if ($materialId <= 0) {
  http_response_code(404);
  exit("Material not found.");
}

$material = get_course_material($pdo, $materialId);
if (!$material) {
  http_response_code(404);
  exit("Material not found.");
}

$user = $_SESSION["user"];
$role = $user["role"] ?? "student";
$userId = (int)($user["id"] ?? 0);
$courseId = (int)$material["course_id"];

if ($role !== "admin") {
  $allowed = false;
  try {
    $allowed = is_user_enrolled($pdo, $userId, $courseId);
  } catch (Throwable $e) {
    error_log("Enrollment check for material failed: " . $e->getMessage());
  }

  if (!$allowed) {
    http_response_code(403);
    exit("Enroll in the course to access this PDF.");
  }
}

$baseDir = realpath(course_materials_storage_dir());
$relative = basename((string)$material["file_path"]);
$filePath = $baseDir ? ($baseDir . DIRECTORY_SEPARATOR . $relative) : "";
$realFile = $filePath !== "" ? realpath($filePath) : false;

if (!$baseDir || !$realFile || strpos($realFile, $baseDir) !== 0 || !is_file($realFile)) {
  http_response_code(404);
  exit("PDF file not found.");
}

$downloadName = basename((string)$material["file_name"]);
if ($downloadName === "") {
  $downloadName = "course-material.pdf";
}

header("Content-Type: application/pdf");
header("Content-Length: " . filesize($realFile));
header("Content-Disposition: inline; filename=\"" . rawurlencode($downloadName) . "\"");
header("X-Content-Type-Options: nosniff");
readfile($realFile);
exit;
