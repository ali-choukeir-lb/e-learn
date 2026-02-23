<?php
require __DIR__ . "/../security.php";
require_instructor();
require __DIR__ . "/../db.php";
require __DIR__ . "/../instructor_courses.php";
require __DIR__ . "/../enrollments.php";
require __DIR__ . "/../routes.php";

$userId = (int)$_SESSION["user"]["id"];
$role = (string)($_SESSION["user"]["role"] ?? "student");

$myCourses = [];
$courseCount = 0;
$enrolledLearners = 0;

try {
  ensure_enrollments_table($pdo);

  if ($role === "admin") {
    $myCourses = $pdo->query("
      SELECT id, title, category, level, duration, created_at
      FROM courses
      ORDER BY id DESC
      LIMIT 100
    ")->fetchAll(PDO::FETCH_ASSOC);
  } else {
    $myCourses = get_instructor_courses($pdo, $userId, 100);
  }

  $courseCount = count($myCourses);
  if ($courseCount > 0) {
    $ids = array_map(fn(array $row): int => (int)$row["id"], $myCourses);
    $placeholders = implode(",", array_fill(0, count($ids), "?"));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE course_id IN ($placeholders)");
    $stmt->execute($ids);
    $enrolledLearners = (int)$stmt->fetchColumn();
  }
} catch (PDOException $e) {
  error_log("Instructor dashboard load failed: " . $e->getMessage());
}

$pageTitle = "E-learn | Instructor Dashboard";
include __DIR__ . "/../header.php";
?>

<section class="section">
  <div class="container">
    <div class="dash-hero">
      <div>
        <span class="badge">Instructor Dashboard</span>
        <h1 class="dash-title">Welcome, <?= htmlspecialchars((string)$_SESSION["user"]["full_name"]) ?></h1>
        <p class="dash-subtitle">Create, manage, and track your course performance.</p>
        <div class="dash-actions">
          <a class="btn primary" href="/e-learn/instructor/builder.php">Course Builder</a>
          <a class="btn" href="/e-learn/instructor/courses.php">Course Management</a>
          <a class="btn" href="/e-learn/instructor/analytics.php">Analytics</a>
        </div>
      </div>
      <div class="dash-stats">
        <div class="stat-card">
          <b><?= $courseCount ?></b>
          <span>Courses</span>
        </div>
        <div class="stat-card">
          <b><?= $enrolledLearners ?></b>
          <span>Total enrollments</span>
        </div>
        <div class="stat-card">
          <b><?= date("Y-m-d") ?></b>
          <span>Snapshot date</span>
        </div>
      </div>
    </div>

    <div class="card" style="margin-top:14px;">
      <h2 style="margin-top:0;">Recent courses</h2>
      <div class="mini-list">
        <?php if (!$myCourses): ?>
          <div class="mini">
            <b>No instructor courses yet</b>
            <a class="btn" href="/e-learn/instructor/builder.php">Create first course</a>
          </div>
        <?php else: ?>
          <?php foreach (array_slice($myCourses, 0, 5) as $course): ?>
            <a class="mini" href="<?= htmlspecialchars(elearn_course_href($course)) ?>">
              <div>
                <b><?= htmlspecialchars((string)$course["title"]) ?></b><br>
                <span class="badge"><?= htmlspecialchars((string)$course["category"]) ?></span>
              </div>
              <span class="badge"><?= htmlspecialchars((string)$course["level"]) ?></span>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . "/../footer.php"; ?>
