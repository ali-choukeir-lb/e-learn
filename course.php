<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/course_materials.php";
require __DIR__ . "/includes/progress.php";
require __DIR__ . "/includes/notifications.php";
require __DIR__ . "/includes/routes.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$slug = strtolower(trim($_GET["slug"] ?? ""));
if (!$id) {
  $path = parse_url($_SERVER["REQUEST_URI"] ?? "", PHP_URL_PATH);
  $id = elearn_extract_course_id(is_string($path) ? $path : "");
  if ($slug === "") {
    $slug = elearn_extract_course_slug(is_string($path) ? $path : "");
  }
}

if (!$id && $slug !== "") {
  $stmtSlug = $pdo->query("SELECT id, title FROM courses ORDER BY id DESC");
  foreach ($stmtSlug->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (elearn_slugify((string)$row["title"]) === $slug) {
      $id = (int)$row["id"];
      break;
    }
  }
}
$status = trim($_GET["status"] ?? "");
$statusMessages = [
  "enrolled" => "You are now enrolled in this course.",
  "unenrolled" => "You have been unenrolled from this course.",
  "already_enrolled" => "You are already enrolled in this course.",
  "not_enrolled" => "You were not enrolled in this course.",
  "material_completed" => "Material marked as completed.",
  "material_uncompleted" => "Material marked as not completed.",
  "course_missing" => "Course not found.",
  "action_failed" => "Could not update this action. Please try again.",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();

  $action = $_POST["action"] ?? "";
  $courseId = (int)($_POST["course_id"] ?? 0);
  if ($courseId <= 0) $courseId = (int)$id;

  if (empty($_SESSION["user"])) {
    $next = "/e-learn/course.php?id=" . $courseId;
    header("Location: /e-learn/login.php?next=" . urlencode($next));
    exit;
  }

  $user = $_SESSION["user"];
  if (($user["role"] ?? "student") === "admin") {
    header("Location: /e-learn/course.php?id=" . $courseId);
    exit;
  }

  $courseExistsStmt = $pdo->prepare("SELECT 1 FROM courses WHERE id = ? LIMIT 1");
  $courseExistsStmt->execute([$courseId]);
  if (!$courseExistsStmt->fetchColumn()) {
    header("Location: /e-learn/course.php?id=" . $courseId . "&status=course_missing");
    exit;
  }

  try {
    $userId = (int)$user["id"];

    if ($action === "enroll") {
      $added = enroll_user_in_course($pdo, $userId, $courseId);
      $flag = $added ? "enrolled" : "already_enrolled";
      if ($added) {
        add_notification($pdo, $userId, "Enrollment confirmed", "You enrolled in a course from the details page.");
      }
      header("Location: /e-learn/course.php?id=" . $courseId . "&status=" . $flag);
      exit;
    }

    if ($action === "unenroll") {
      $removed = unenroll_user_from_course($pdo, $userId, $courseId);
      $flag = $removed ? "unenrolled" : "not_enrolled";
      if ($removed) {
        add_notification($pdo, $userId, "Enrollment removed", "A course was removed from your enrollments.");
      }
      header("Location: /e-learn/course.php?id=" . $courseId . "&status=" . $flag);
      exit;
    }

    if ($action === "toggle_material_completion") {
      if (!is_user_enrolled($pdo, $userId, $courseId)) {
        header("Location: /e-learn/course.php?id=" . $courseId . "&status=not_enrolled");
        exit;
      }

      $materialId = (int)($_POST["material_id"] ?? 0);
      $markCompleted = (int)($_POST["is_completed"] ?? 0) === 1;
      $material = get_course_material($pdo, $materialId);

      if (!$material || (int)$material["course_id"] !== $courseId) {
        header("Location: /e-learn/course.php?id=" . $courseId . "&status=action_failed");
        exit;
      }

      $previousProgress = get_course_progress_percent($pdo, $userId, $courseId);
      set_material_completion($pdo, $userId, $courseId, $materialId, $markCompleted);
      $updatedProgress = recalculate_course_progress($pdo, $userId, $courseId);

      if ($previousProgress < 100 && $updatedProgress >= 100) {
        add_notification($pdo, $userId, "Course completed", "You completed all PDFs in this course.");
      }

      $flag = $markCompleted ? "material_completed" : "material_uncompleted";
      header("Location: /e-learn/course.php?id=" . $courseId . "&status=" . $flag);
      exit;
    }
  } catch (PDOException $e) {
    error_log("Course enrollment action failed: " . $e->getMessage());
    header("Location: /e-learn/course.php?id=" . $courseId . "&status=action_failed");
    exit;
  }
}

$course = null;
if ($id) {
  $stmt = $pdo->prepare("
    SELECT id, title, category, level, short_desc, details, duration, created_at
    FROM courses
    WHERE id = ?
    LIMIT 1
  ");
  $stmt->execute([$id]);
  $course = $stmt->fetch(PDO::FETCH_ASSOC);
}

$isLoggedIn = !empty($_SESSION["user"]);
$isAdmin = $isLoggedIn && (($_SESSION["user"]["role"] ?? "") === "admin");
$isStudent = $isLoggedIn && !$isAdmin;
$enrolled = false;
$materials = [];
$materialCompletionMap = [];
$courseProgress = 0;
$completedMaterials = 0;

if ($isStudent && $course) {
  try {
    $enrolled = is_user_enrolled($pdo, (int)$_SESSION["user"]["id"], (int)$course["id"]);
  } catch (PDOException $e) {
    error_log("Enrollment check failed: " . $e->getMessage());
  }
}

if ($course) {
  try {
    $materials = get_course_materials($pdo, (int)$course["id"]);
  } catch (Throwable $e) {
    error_log("Load course materials failed: " . $e->getMessage());
  }
}

if ($isStudent && $course && $enrolled) {
  try {
    $userId = (int)$_SESSION["user"]["id"];
    $courseId = (int)$course["id"];
    $materialCompletionMap = get_course_material_completion_map($pdo, $userId, $courseId);
    $courseProgress = recalculate_course_progress($pdo, $userId, $courseId);

    foreach ($materials as $m) {
      if (!empty($materialCompletionMap[(int)$m["id"]])) {
        $completedMaterials++;
      }
    }
  } catch (Throwable $e) {
    error_log("Load material completion failed: " . $e->getMessage());
  }
}

$pageTitle = "E-learn | Course";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:900px;">
    <?php if (!$id || !$course): ?>
      <div class="card">
        <span class="badge">Oops</span>
        <h2 style="margin:10px 0 0;">Course not found</h2>
        <p style="color:var(--muted); line-height:1.6;">
          The course you're looking for doesn't exist (or the link is wrong).
        </p>
        <a class="btn" href="/e-learn/courses">Back to courses</a>
      </div>
    <?php else: ?>
      <div class="card">
        <?php if (isset($statusMessages[$status])): ?>
          <div class="alert <?= in_array($status, ["action_failed", "course_missing"], true) ? "error" : "success" ?>" style="margin-bottom:12px;">
            <?= htmlspecialchars($statusMessages[$status]) ?>
          </div>
        <?php endif; ?>

        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <span class="badge"><?= htmlspecialchars($course["category"] ?? "General") ?></span>
          <span class="badge"><?= htmlspecialchars($course["level"] ?? "Level") ?></span>
          <span class="badge"><?= htmlspecialchars($course["duration"] ?? "") ?></span>
          <?php if ($enrolled): ?>
            <span class="badge">Enrolled</span>
          <?php endif; ?>
        </div>

        <h1 style="margin:14px 0 8px; font-size:32px;">
          <?= htmlspecialchars($course["title"]) ?>
        </h1>

        <?php if (!empty($course["short_desc"])): ?>
          <p style="color:var(--muted); margin-top:0; line-height:1.7;">
            <?= htmlspecialchars($course["short_desc"]) ?>
          </p>
        <?php endif; ?>

        <div class="card" style="margin-top:14px; background: rgba(255,255,255,.03);">
          <h3 style="margin-top:0;">Course details</h3>
          <p style="color:var(--text); line-height:1.8; margin:0;">
            <?= nl2br(htmlspecialchars($course["details"] ?? "")) ?>
          </p>
        </div>

        <div class="card" style="margin-top:14px; background: rgba(255,255,255,.03);">
          <h3 style="margin-top:0;">Course PDFs</h3>
          <?php if ($isStudent && $enrolled && $materials): ?>
            <p style="color:var(--muted); margin-top:0;">
              Completed <?= $completedMaterials ?> of <?= count($materials) ?> PDFs (<?= $courseProgress ?>%).
            </p>
            <div style="height:8px; border-radius:999px; background:rgba(255,255,255,.08); margin:10px 0 14px;">
              <div style="height:100%; border-radius:999px; width:<?= $courseProgress ?>%; background:linear-gradient(90deg, rgba(124,92,255,.65), rgba(35,247,214,.7));"></div>
            </div>
          <?php endif; ?>

          <?php if (!$materials): ?>
            <p style="color:var(--muted); margin:0;">No PDF materials uploaded yet.</p>
          <?php else: ?>
            <div class="mini-list">
              <?php foreach ($materials as $m): ?>
                <?php $materialId = (int)$m["id"]; ?>
                <?php $isMaterialCompleted = !empty($materialCompletionMap[$materialId]); ?>
                <div class="mini">
                  <div>
                    <b><?= htmlspecialchars((string)$m["title"]) ?></b><br>
                    <span style="color:var(--muted); font-size:13px;"><?= htmlspecialchars((string)$m["file_name"]) ?></span>
                    <?php if ($isStudent && $enrolled && $isMaterialCompleted): ?>
                      <br><span class="badge">Completed</span>
                    <?php endif; ?>
                  </div>
                  <?php if ($isAdmin || $enrolled): ?>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                      <a class="btn" href="/e-learn/course_material.php?id=<?= $materialId ?>" target="_blank" rel="noopener">Open PDF</a>
                      <?php if ($isStudent): ?>
                        <form method="post" style="margin:0;">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                          <input type="hidden" name="action" value="toggle_material_completion">
                          <input type="hidden" name="course_id" value="<?= (int)$course["id"] ?>">
                          <input type="hidden" name="material_id" value="<?= $materialId ?>">
                          <input type="hidden" name="is_completed" value="<?= $isMaterialCompleted ? 0 : 1 ?>">
                          <button class="btn <?= $isMaterialCompleted ? "" : "primary" ?>" type="submit" style="cursor:pointer;">
                            <?= $isMaterialCompleted ? "Completed" : "Mark completed" ?>
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  <?php elseif ($isLoggedIn): ?>
                    <span class="badge">Enroll to unlock</span>
                  <?php else: ?>
                    <a class="btn" href="/e-learn/login.php?next=<?= urlencode(elearn_course_href($course)) ?>">Login</a>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
          <?php if ($isStudent): ?>
            <form method="post" style="margin:0;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
              <input type="hidden" name="course_id" value="<?= (int)$course["id"] ?>">
              <input type="hidden" name="action" value="<?= $enrolled ? "unenroll" : "enroll" ?>">
              <button class="btn <?= $enrolled ? "" : "primary" ?>" type="submit" style="cursor:pointer;">
                <?= $enrolled ? "Unenroll" : "Enroll now" ?>
              </button>
            </form>
          <?php elseif (!$isLoggedIn): ?>
            <a class="btn primary" href="/e-learn/login.php?next=<?= urlencode(elearn_course_href($course)) ?>">
              Login to enroll
            </a>
          <?php endif; ?>

          <a class="btn primary" href="/e-learn/courses">Browse more courses</a>
          <?php if ($isLoggedIn && !$isAdmin): ?>
            <a class="btn" href="/e-learn/dashboard.php">Dashboard</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

</main>
<?php include __DIR__ . "/includes/footer.php"; ?>

