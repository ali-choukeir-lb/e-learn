<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/progress.php";
require __DIR__ . "/includes/routes.php";

if (empty($_SESSION["user"])) {
  header("Location: /e-learn/login.php?next=" . urlencode("/e-learn/my-courses.php"));
  exit;
}

if (($_SESSION["user"]["role"] ?? "") === "admin") {
  header("Location: /e-learn/admin/index.php");
  exit;
}

$userId = (int)$_SESSION["user"]["id"];
$status = trim($_GET["status"] ?? "");
$query = substr(trim($_GET["q"] ?? ""), 0, 120);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $action = $_POST["action"] ?? "";
  $courseId = (int)($_POST["course_id"] ?? 0);
  $flag = "action_failed";

  try {
    if ($action === "unenroll" && $courseId > 0) {
      $removed = unenroll_user_from_course($pdo, $userId, $courseId);
      $flag = $removed ? "unenrolled" : "not_enrolled";
    }
  } catch (PDOException $e) {
    error_log("My courses action failed: " . $e->getMessage());
    $flag = "action_failed";
  }

  header("Location: /e-learn/my-courses.php?status=" . urlencode($flag));
  exit;
}

$courses = [];
$progressMap = [];
try {
  $courses = get_user_enrolled_courses($pdo, $userId, 100);
  $progressMap = get_user_progress_map($pdo, $userId);
} catch (PDOException $e) {
  error_log("My courses load failed: " . $e->getMessage());
}

if ($query !== "") {
  $courses = array_values(array_filter($courses, function (array $row) use ($query): bool {
    $q = strtolower($query);
    return strpos(strtolower((string)$row["title"]), $q) !== false
      || strpos(strtolower((string)$row["category"]), $q) !== false
      || strpos(strtolower((string)$row["level"]), $q) !== false;
  }));
}

$statusMessages = [
  "unenrolled" => "Course removed from your enrolled list.",
  "not_enrolled" => "Course was not in your enrolled list.",
  "action_failed" => "Could not update your courses right now.",
];

$pageTitle = "E-learn | My Courses";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>My Courses</h2>
      <a class="btn" href="/e-learn/courses">Browse Catalog</a>
    </div>

    <?php if (isset($statusMessages[$status])): ?>
      <div class="alert <?= $status === "action_failed" ? "error" : "success" ?>" style="margin-top:12px;">
        <?= htmlspecialchars($statusMessages[$status]) ?>
      </div>
    <?php endif; ?>

    <div class="card" style="margin-top:12px;">
      <form method="get" class="form-grid">
        <label style="grid-column:1/-1;">
          <span class="badge">Search enrolled courses</span>
          <input class="input" name="q" value="<?= htmlspecialchars($query) ?>" placeholder="Search by title, level, category">
        </label>
        <div style="grid-column:1/-1; display:flex; gap:10px; flex-wrap:wrap;">
          <button class="btn primary" type="submit" style="cursor:pointer;">Search</button>
          <a class="btn" href="/e-learn/my-courses.php">Reset</a>
        </div>
      </form>
    </div>

    <div class="grid" style="margin-top:14px;">
      <?php if (!$courses): ?>
        <div class="card">
          <h3 style="margin-top:0;">No enrolled courses</h3>
          <p style="color:var(--muted);">Enroll from catalog to start learning.</p>
          <a class="btn" href="/e-learn/courses">Explore courses</a>
        </div>
      <?php else: ?>
        <?php foreach ($courses as $course): ?>
          <?php $cid = (int)$course["id"]; ?>
          <?php $progress = (int)($progressMap[$cid]["progress_percent"] ?? 0); ?>
          <div class="card">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <span class="badge"><?= htmlspecialchars((string)$course["category"]) ?></span>
              <span class="badge"><?= htmlspecialchars((string)$course["level"]) ?></span>
              <span class="badge">Progress <?= $progress ?>%</span>
            </div>
            <h3 style="margin:10px 0 0;"><?= htmlspecialchars((string)$course["title"]) ?></h3>
            <p style="margin-top:8px; color:var(--muted);">Duration: <?= htmlspecialchars((string)$course["duration"]) ?></p>
            <div style="height:8px; border-radius:999px; background:rgba(255,255,255,.08); margin-top:10px;">
              <div style="height:100%; border-radius:999px; width:<?= $progress ?>%; background:linear-gradient(90deg, rgba(124,92,255,.65), rgba(35,247,214,.7));"></div>
            </div>

            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:12px;">
              <a class="btn" href="<?= htmlspecialchars(elearn_course_href($course)) ?>">Go to course</a>
              <a class="btn" href="/e-learn/progress.php">Update progress</a>
              <form method="post" style="margin:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="unenroll">
                <input type="hidden" name="course_id" value="<?= $cid ?>">
                <button class="btn" type="submit" style="cursor:pointer;">Unenroll</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>

