<?php
require __DIR__ . "/../security.php";
require_instructor();
require __DIR__ . "/../db.php";
require __DIR__ . "/../instructor_courses.php";
require __DIR__ . "/../progress.php";
require __DIR__ . "/../enrollments.php";

$userId = (int)$_SESSION["user"]["id"];
$role = (string)($_SESSION["user"]["role"] ?? "student");

$rows = [];
$totals = [
  "courses" => 0,
  "enrollments" => 0,
  "avg_progress" => 0.0,
  "completed" => 0,
];

try {
  ensure_enrollments_table($pdo);
  ensure_course_progress_table($pdo);

  if ($role === "admin") {
    $rows = $pdo->query("
      SELECT
        c.id,
        c.title,
        c.category,
        c.level,
        COUNT(DISTINCT e.id) AS enrollment_count,
        AVG(COALESCE(cp.progress_percent, 0)) AS avg_progress,
        SUM(CASE WHEN cp.progress_percent >= 100 THEN 1 ELSE 0 END) AS completed_count
      FROM courses c
      LEFT JOIN enrollments e ON e.course_id = c.id
      LEFT JOIN course_progress cp ON cp.course_id = c.id AND cp.user_id = e.user_id
      GROUP BY c.id, c.title, c.category, c.level
      ORDER BY enrollment_count DESC, c.id DESC
      LIMIT 100
    ")->fetchAll(PDO::FETCH_ASSOC);
  } else {
    $rows = $pdo->prepare("
      SELECT
        c.id,
        c.title,
        c.category,
        c.level,
        COUNT(DISTINCT e.id) AS enrollment_count,
        AVG(COALESCE(cp.progress_percent, 0)) AS avg_progress,
        SUM(CASE WHEN cp.progress_percent >= 100 THEN 1 ELSE 0 END) AS completed_count
      FROM instructor_courses ic
      INNER JOIN courses c ON c.id = ic.course_id
      LEFT JOIN enrollments e ON e.course_id = c.id
      LEFT JOIN course_progress cp ON cp.course_id = c.id AND cp.user_id = e.user_id
      WHERE ic.instructor_user_id = ?
      GROUP BY c.id, c.title, c.category, c.level
      ORDER BY enrollment_count DESC, c.id DESC
      LIMIT 100
    ");
    $rows->execute([$userId]);
    $rows = $rows->fetchAll(PDO::FETCH_ASSOC);
  }
} catch (PDOException $e) {
  error_log("Instructor analytics load failed: " . $e->getMessage());
  $rows = [];
}

foreach ($rows as $row) {
  $totals["courses"]++;
  $totals["enrollments"] += (int)$row["enrollment_count"];
  $totals["avg_progress"] += (float)$row["avg_progress"];
  $totals["completed"] += (int)$row["completed_count"];
}

if ($totals["courses"] > 0) {
  $totals["avg_progress"] = $totals["avg_progress"] / $totals["courses"];
}

$pageTitle = "E-learn | Instructor Analytics";
include __DIR__ . "/../header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Instructor Analytics</h2>
      <a class="btn" href="/e-learn/instructor/courses.php">Manage courses</a>
    </div>

    <div class="grid" style="margin-top:14px;">
      <div class="stat-card">
        <b><?= (int)$totals["courses"] ?></b>
        <span>Courses tracked</span>
      </div>
      <div class="stat-card">
        <b><?= (int)$totals["enrollments"] ?></b>
        <span>Total enrollments</span>
      </div>
      <div class="stat-card">
        <b><?= number_format((float)$totals["avg_progress"], 1) ?>%</b>
        <span>Average progress</span>
      </div>
    </div>

    <div class="table-wrap" style="margin-top:14px;">
      <table class="table">
        <thead>
          <tr>
            <th>Course</th>
            <th>Category</th>
            <th>Level</th>
            <th>Enrollments</th>
            <th>Avg progress</th>
            <th>Completed learners</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><?= htmlspecialchars((string)$row["title"]) ?></td>
              <td><?= htmlspecialchars((string)$row["category"]) ?></td>
              <td><?= htmlspecialchars((string)$row["level"]) ?></td>
              <td><?= (int)$row["enrollment_count"] ?></td>
              <td><?= number_format((float)$row["avg_progress"], 1) ?>%</td>
              <td><?= (int)$row["completed_count"] ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?>
            <tr><td colspan="6" style="color:var(--muted);">No analytics data yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include __DIR__ . "/../footer.php"; ?>
