<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/progress.php";
require __DIR__ . "/includes/notifications.php";
require __DIR__ . "/includes/routes.php";

if (empty($_SESSION["user"])) {
  header("Location: /e-learn/login.php?next=" . urlencode("/e-learn/progress.php"));
  exit;
}

if (($_SESSION["user"]["role"] ?? "") === "admin") {
  header("Location: /e-learn/admin/index.php");
  exit;
}

$userId = (int)$_SESSION["user"]["id"];
$status = trim($_GET["status"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $courseId = (int)($_POST["course_id"] ?? 0);
  $progressPercent = (int)($_POST["progress_percent"] ?? -1);
  $flag = "action_failed";

  if ($courseId > 0 && $progressPercent >= 0 && $progressPercent <= 100) {
    try {
      if (is_user_enrolled($pdo, $userId, $courseId)) {
        set_course_progress($pdo, $userId, $courseId, $progressPercent);
        $flag = "updated";
        if ($progressPercent >= 100) {
          add_notification($pdo, $userId, "Course completed", "You completed a course and unlocked a certificate.");
        }
      } else {
        $flag = "not_enrolled";
      }
    } catch (PDOException $e) {
      error_log("Progress update failed: " . $e->getMessage());
    }
  }

  header("Location: /e-learn/progress.php?status=" . urlencode($flag));
  exit;
}

$courses = [];
$progressMap = [];
$completedCount = 0;
try {
  $courses = get_user_enrolled_courses($pdo, $userId, 100);
  $progressMap = get_user_progress_map($pdo, $userId);
} catch (PDOException $e) {
  error_log("Progress page load failed: " . $e->getMessage());
}

foreach ($progressMap as $row) {
  if ((int)($row["progress_percent"] ?? 0) >= 100) $completedCount++;
}

$statusMessages = [
  "updated" => "Progress updated successfully.",
  "not_enrolled" => "Enroll in the course before updating progress.",
  "action_failed" => "Could not update progress right now.",
];

$pageTitle = "E-learn | Progress & Certificates";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Progress & Certificates</h2>
      <span class="badge"><?= $completedCount ?> completed</span>
    </div>

    <?php if (isset($statusMessages[$status])): ?>
      <div class="alert <?= $status === "updated" ? "success" : "error" ?>" style="margin-top:12px;">
        <?= htmlspecialchars($statusMessages[$status]) ?>
      </div>
    <?php endif; ?>

    <div class="grid" style="margin-top:14px;">
      <?php if (!$courses): ?>
        <div class="card">
          <h3 style="margin-top:0;">No enrolled courses yet</h3>
          <p style="color:var(--muted);">Enroll in a course to start tracking progress and certificates.</p>
          <a class="btn" href="/e-learn/courses">Browse courses</a>
        </div>
      <?php else: ?>
        <?php foreach ($courses as $course): ?>
          <?php $cid = (int)$course["id"]; ?>
          <?php $progress = (int)($progressMap[$cid]["progress_percent"] ?? 0); ?>
          <?php $completed = $progress >= 100; ?>
          <div class="card">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <span class="badge"><?= htmlspecialchars((string)$course["category"]) ?></span>
              <span class="badge"><?= htmlspecialchars((string)$course["level"]) ?></span>
              <?php if ($completed): ?>
                <span class="badge">Certificate unlocked</span>
              <?php endif; ?>
            </div>

            <h3 style="margin:10px 0 0;"><?= htmlspecialchars((string)$course["title"]) ?></h3>
            <p style="margin-top:8px; color:var(--muted);">Current progress: <?= $progress ?>%</p>

            <div style="height:8px; border-radius:999px; background:rgba(255,255,255,.08); margin-top:10px;">
              <div style="height:100%; border-radius:999px; width:<?= $progress ?>%; background:linear-gradient(90deg, rgba(124,92,255,.65), rgba(35,247,214,.7));"></div>
            </div>

            <?php if ($completed): ?>
              <div class="card" style="margin-top:12px; background:rgba(124,92,255,.09); border-color:rgba(124,92,255,.35);">
                <b>Certificate available</b>
                <p style="margin-top:8px;">Completion certificate is available for this course.</p>
              </div>
            <?php endif; ?>

            <form method="post" style="margin-top:12px; display:grid; gap:8px;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
              <input type="hidden" name="course_id" value="<?= $cid ?>">
              <label>
                <span class="badge">Update progress (%)</span>
                <input class="input" type="number" min="0" max="100" name="progress_percent" value="<?= $progress ?>" required>
              </label>
              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button class="btn primary" type="submit" style="cursor:pointer;">Save progress</button>
                <a class="btn" href="<?= htmlspecialchars(elearn_course_href($course)) ?>">Open course</a>
              </div>
            </form>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>


