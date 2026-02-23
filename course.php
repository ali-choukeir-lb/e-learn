<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/course_materials.php";
require __DIR__ . "/includes/wishlist.php";
require __DIR__ . "/includes/notifications.php";
require __DIR__ . "/includes/routes.php";
require __DIR__ . "/includes/orders.php";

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
  "wishlisted" => "Course added to wishlist.",
  "already_wishlisted" => "Course is already in your wishlist.",
  "unwishlisted" => "Course removed from your wishlist.",
  "not_wishlisted" => "Course was not in your wishlist.",
  "course_missing" => "Course not found.",
  "action_failed" => "Could not update enrollment. Please try again.",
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
        record_course_order($pdo, $userId, $courseId, 0.0, "USD");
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

    if ($action === "wishlist_add") {
      $added = add_course_to_wishlist($pdo, $userId, $courseId);
      $flag = $added ? "wishlisted" : "already_wishlisted";
      if ($added) {
        add_notification($pdo, $userId, "Wishlist updated", "Course added to wishlist from details page.");
      }
      header("Location: /e-learn/course.php?id=" . $courseId . "&status=" . $flag);
      exit;
    }

    if ($action === "wishlist_remove") {
      $removed = remove_course_from_wishlist($pdo, $userId, $courseId);
      $flag = $removed ? "unwishlisted" : "not_wishlisted";
      if ($removed) {
        add_notification($pdo, $userId, "Wishlist updated", "Course removed from wishlist.");
      }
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
$wishlisted = false;
$materials = [];

if ($isStudent && $course) {
  try {
    $enrolled = is_user_enrolled($pdo, (int)$_SESSION["user"]["id"], (int)$course["id"]);
  } catch (PDOException $e) {
    error_log("Enrollment check failed: " . $e->getMessage());
  }

  try {
    $wishlisted = is_course_in_wishlist($pdo, (int)$_SESSION["user"]["id"], (int)$course["id"]);
  } catch (PDOException $e) {
    error_log("Wishlist check failed: " . $e->getMessage());
  }
}

if ($course) {
  try {
    $materials = get_course_materials($pdo, (int)$course["id"]);
  } catch (Throwable $e) {
    error_log("Load course materials failed: " . $e->getMessage());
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
          <?php if ($wishlisted): ?>
            <span class="badge">Wishlisted</span>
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
          <?php if (!$materials): ?>
            <p style="color:var(--muted); margin:0;">No PDF materials uploaded yet.</p>
          <?php else: ?>
            <div class="mini-list">
              <?php foreach ($materials as $m): ?>
                <div class="mini">
                  <div>
                    <b><?= htmlspecialchars((string)$m["title"]) ?></b><br>
                    <span style="color:var(--muted); font-size:13px;"><?= htmlspecialchars((string)$m["file_name"]) ?></span>
                  </div>
                  <?php if ($isAdmin || $enrolled): ?>
                    <a class="btn" href="/e-learn/course_material.php?id=<?= (int)$m["id"] ?>" target="_blank" rel="noopener">Open PDF</a>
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

            <form method="post" style="margin:0;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
              <input type="hidden" name="course_id" value="<?= (int)$course["id"] ?>">
              <input type="hidden" name="action" value="<?= $wishlisted ? "wishlist_remove" : "wishlist_add" ?>">
              <button class="btn" type="submit" style="cursor:pointer;">
                <?= $wishlisted ? "Remove wishlist" : "Add to wishlist" ?>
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

