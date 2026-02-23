<?php
require __DIR__ . "/../security.php";
require_instructor();
require __DIR__ . "/../db.php";
require __DIR__ . "/../instructor_courses.php";
require __DIR__ . "/../routes.php";

$userId = (int)$_SESSION["user"]["id"];
$role = (string)($_SESSION["user"]["role"] ?? "student");
$status = trim($_GET["status"] ?? "");
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $action = $_POST["action"] ?? "";
  $courseId = (int)($_POST["course_id"] ?? 0);
  $flag = "action_failed";

  try {
    if ($action === "claim" && $courseId > 0) {
      $claimed = assign_instructor_to_course($pdo, $userId, $courseId);
      $flag = $claimed ? "claimed" : "already_claimed";
    }

    if ($action === "unassign" && $courseId > 0) {
      $removed = unassign_instructor_from_course($pdo, $userId, $courseId);
      $flag = $removed ? "unassigned" : "not_assigned";
    }

    if ($action === "update" && $courseId > 0) {
      $allowed = ($role === "admin") || is_instructor_course($pdo, $userId, $courseId);
      if ($allowed) {
        $title = trim($_POST["title"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $level = trim($_POST["level"] ?? "");
        $shortDesc = trim($_POST["short_desc"] ?? "");
        $details = trim($_POST["details"] ?? "");
        $duration = trim($_POST["duration"] ?? "");

        if ($title === "" || $category === "" || $level === "" || $shortDesc === "" || $details === "" || $duration === "") {
          $flag = "invalid";
        } else {
          $upd = $pdo->prepare("
            UPDATE courses
            SET title = ?, category = ?, level = ?, short_desc = ?, details = ?, duration = ?
            WHERE id = ?
          ");
          $upd->execute([$title, $category, $level, $shortDesc, $details, $duration, $courseId]);
          $flag = "updated";
        }
      } else {
        $flag = "forbidden";
      }
    }
  } catch (PDOException $e) {
    error_log("Instructor course management failed: " . $e->getMessage());
    $flag = "action_failed";
  }

  header("Location: /e-learn/instructor/courses.php?status=" . urlencode($flag));
  exit;
}

$myCourses = [];
$allCourses = [];
try {
  $myCourses = ($role === "admin")
    ? $pdo->query("SELECT id, title, category, level, short_desc, details, duration, created_at FROM courses ORDER BY id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC)
    : get_instructor_courses($pdo, $userId, 100);

  $allCourses = $pdo->query("
    SELECT id, title, category, level, duration
    FROM courses
    ORDER BY id DESC
    LIMIT 100
  ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  error_log("Instructor courses list failed: " . $e->getMessage());
  $errors[] = "Could not load course data right now.";
}

$statusMessages = [
  "claimed" => "Course added to your instructor list.",
  "already_claimed" => "Course is already in your instructor list.",
  "unassigned" => "Course removed from your instructor list.",
  "not_assigned" => "Course was not assigned to you.",
  "updated" => "Course updated successfully.",
  "invalid" => "All course fields are required.",
  "forbidden" => "You can update only your assigned courses.",
  "action_failed" => "Could not update course data right now.",
];

$myMap = [];
foreach ($myCourses as $course) {
  $myMap[(int)$course["id"]] = true;
}

$pageTitle = "E-learn | Instructor Course Management";
include __DIR__ . "/../header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Course Management</h2>
      <a class="btn" href="/e-learn/instructor/builder.php">Create new course</a>
    </div>

    <?php if (isset($statusMessages[$status])): ?>
      <div class="alert <?= in_array($status, ["updated", "claimed", "unassigned"], true) ? "success" : "error" ?>" style="margin-top:12px;">
        <?= htmlspecialchars($statusMessages[$status]) ?>
      </div>
    <?php endif; ?>
    <?php if ($errors): ?>
      <div class="alert error" style="margin-top:12px;">
        <ul style="margin:0; padding-left:18px;">
          <?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="card" style="margin-top:14px;">
      <h3 style="margin-top:0;">My assigned courses</h3>
      <div class="mini-list">
        <?php if (!$myCourses): ?>
          <div class="mini">
            <b>No assigned courses yet</b>
            <span class="badge">Use claim or builder</span>
          </div>
        <?php else: ?>
          <?php foreach ($myCourses as $course): ?>
            <details class="card">
              <summary style="cursor:pointer;">
                <b><?= htmlspecialchars((string)$course["title"]) ?></b>
                <span class="badge"><?= htmlspecialchars((string)$course["category"]) ?></span>
              </summary>
              <form method="post" class="form-grid" style="margin-top:12px;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="course_id" value="<?= (int)$course["id"] ?>">

                <label>
                  <span class="badge">Title</span>
                  <input class="input" name="title" value="<?= htmlspecialchars((string)$course["title"]) ?>" required>
                </label>
                <label>
                  <span class="badge">Category</span>
                  <input class="input" name="category" value="<?= htmlspecialchars((string)$course["category"]) ?>" required>
                </label>
                <label>
                  <span class="badge">Level</span>
                  <input class="input" name="level" value="<?= htmlspecialchars((string)$course["level"]) ?>" required>
                </label>
                <label>
                  <span class="badge">Duration</span>
                  <input class="input" name="duration" value="<?= htmlspecialchars((string)$course["duration"]) ?>" required>
                </label>
                <label style="grid-column:1/-1;">
                  <span class="badge">Short description</span>
                  <input class="input" name="short_desc" value="<?= htmlspecialchars((string)$course["short_desc"]) ?>" required>
                </label>
                <label style="grid-column:1/-1;">
                  <span class="badge">Details</span>
                  <textarea class="input" name="details" rows="5" required><?= htmlspecialchars((string)$course["details"]) ?></textarea>
                </label>
                <div style="grid-column:1/-1; display:flex; gap:8px; flex-wrap:wrap;">
                  <button class="btn primary" type="submit" style="cursor:pointer;">Save</button>
                  <a class="btn" href="<?= htmlspecialchars(elearn_course_href($course)) ?>">Preview</a>
                </div>
              </form>

              <?php if ($role !== "admin"): ?>
                <form method="post" style="margin-top:10px;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="action" value="unassign">
                  <input type="hidden" name="course_id" value="<?= (int)$course["id"] ?>">
                  <button class="btn" type="submit" style="cursor:pointer;">Remove from my courses</button>
                </form>
              <?php endif; ?>
            </details>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($role !== "admin"): ?>
      <div class="card" style="margin-top:14px;">
        <h3 style="margin-top:0;">Claim existing course</h3>
        <div class="mini-list">
          <?php foreach ($allCourses as $course): ?>
            <?php $cid = (int)$course["id"]; ?>
            <?php if (isset($myMap[$cid])) continue; ?>
            <div class="mini">
              <div>
                <b><?= htmlspecialchars((string)$course["title"]) ?></b><br>
                <span class="badge"><?= htmlspecialchars((string)$course["category"]) ?></span>
              </div>
              <form method="post" style="margin:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="claim">
                <input type="hidden" name="course_id" value="<?= $cid ?>">
                <button class="btn" type="submit" style="cursor:pointer;">Claim</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . "/../footer.php"; ?>
