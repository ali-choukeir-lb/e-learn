<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/progress.php";
require __DIR__ . "/includes/routes.php";

if (empty($_SESSION["user"])) {
  header("Location: /e-learn/login.php?next=" . urlencode("/e-learn/assessments.php"));
  exit;
}

if (($_SESSION["user"]["role"] ?? "") === "admin") {
  header("Location: /e-learn/admin/index.php");
  exit;
}

$userId = (int)$_SESSION["user"]["id"];
$courses = [];
$progressMap = [];

try {
  $courses = get_user_enrolled_courses($pdo, $userId, 50);
  $progressMap = get_user_progress_map($pdo, $userId);
} catch (PDOException $e) {
  error_log("Assessments load failed: " . $e->getMessage());
}

$pageTitle = "E-learn | Assessments";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Assessments</h2>
      <span class="badge">Quizzes and assignments</span>
    </div>

    <div class="card" style="margin-top:12px;">
      <p style="margin:0; color:var(--muted);">
        Assessment builder is prepared in the interface. Course-level quizzes/assignments can be attached in the next iteration.
      </p>
    </div>

    <div class="grid" style="margin-top:14px;">
      <?php if (!$courses): ?>
        <div class="card">
          <h3 style="margin-top:0;">No courses to assess</h3>
          <p style="color:var(--muted);">Enroll in a course first. Assessments will appear here per course.</p>
          <a class="btn" href="/e-learn/courses">Browse courses</a>
        </div>
      <?php else: ?>
        <?php foreach ($courses as $course): ?>
          <?php $cid = (int)$course["id"]; ?>
          <?php $progress = (int)($progressMap[$cid]["progress_percent"] ?? 0); ?>
          <div class="card">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <span class="badge"><?= htmlspecialchars((string)$course["category"]) ?></span>
              <span class="badge"><?= htmlspecialchars((string)$course["level"]) ?></span>
            </div>
            <h3 style="margin:10px 0 0;"><?= htmlspecialchars((string)$course["title"]) ?></h3>
            <p style="margin-top:8px; color:var(--muted);">Progress: <?= $progress ?>%</p>

            <div class="mini-list">
              <div class="mini">
                <b>Module quiz</b>
                <span class="badge"><?= $progress >= 20 ? "Ready" : "Locked" ?></span>
              </div>
              <div class="mini">
                <b>Assignment submission</b>
                <span class="badge"><?= $progress >= 60 ? "Ready" : "Locked" ?></span>
              </div>
              <div class="mini">
                <b>Final assessment</b>
                <span class="badge"><?= $progress >= 90 ? "Ready" : "Locked" ?></span>
              </div>
            </div>

            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:12px;">
              <a class="btn" href="<?= htmlspecialchars(elearn_course_href($course)) ?>">Open course</a>
              <a class="btn" href="/e-learn/progress.php">Update progress</a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>


