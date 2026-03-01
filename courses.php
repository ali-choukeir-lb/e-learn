<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/notifications.php";
require __DIR__ . "/includes/routes.php";

function build_courses_url(array $filters): string {
  $clean = [];
  foreach ($filters as $key => $value) {
    if ($value === null) continue;
    $value = is_string($value) ? trim($value) : $value;
    if ($value === "" || $value === false) continue;
    $clean[$key] = $value;
  }

  $qs = http_build_query($clean);
  return "/e-learn/courses" . ($qs !== "" ? "?" . $qs : "");
}

$pageTitle = "E-learn | Courses";
$isLoggedIn = !empty($_SESSION["user"]);
$isAdmin = $isLoggedIn && (($_SESSION["user"]["role"] ?? "") === "admin");
$isStudent = $isLoggedIn && !$isAdmin;
$userId = $isStudent ? (int)$_SESSION["user"]["id"] : 0;

$q = substr(trim($_GET["q"] ?? ""), 0, 120);
$status = trim($_GET["status"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();

  if (!$isStudent) {
    $to = $isLoggedIn ? "/e-learn/courses?status=action_failed" : "/e-learn/login.php?next=" . urlencode("/e-learn/courses");
    header("Location: " . $to);
    exit;
  }

  $action = $_POST["action"] ?? "";
  $courseId = (int)($_POST["course_id"] ?? 0);

  $returnFilters = [
    "q" => substr(trim($_POST["return_q"] ?? ""), 0, 120),
  ];

  $statusFlag = "action_failed";
  try {
    if ($action === "enroll" && $courseId > 0) {
      $added = enroll_user_in_course($pdo, $userId, $courseId);
      $statusFlag = $added ? "enrolled" : "already_enrolled";
      if ($added) {
        add_notification($pdo, $userId, "Enrollment confirmed", "You enrolled in a new course.");
      }
    } elseif ($action === "unenroll" && $courseId > 0) {
      $removed = unenroll_user_from_course($pdo, $userId, $courseId);
      $statusFlag = $removed ? "unenrolled" : "not_enrolled";
      if ($removed) {
        add_notification($pdo, $userId, "Enrollment removed", "A course was removed from your enrolled list.");
      }
    }
  } catch (PDOException $e) {
    error_log("Courses enrollment action failed: " . $e->getMessage());
    $statusFlag = "action_failed";
  }

  $returnFilters["status"] = $statusFlag;
  header("Location: " . build_courses_url($returnFilters));
  exit;
}

/* Build dynamic query */
$params = [];
$from = " FROM courses c ";

$where = [];
if ($q !== "") {
  $where[] = "c.title LIKE ?";
  $like = "%" . $q . "%";
  $params[] = $like;
}

$orderBy = "c.id DESC";

$sql = "
  SELECT c.id, c.title, c.category, c.level, c.short_desc, c.duration
  $from
";
if ($where) {
  $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY " . $orderBy;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$enrolledMap = [];
if ($isStudent) {
  try {
    $ids = get_user_enrolled_course_ids($pdo, $userId);
    $enrolledMap = array_flip($ids);
  } catch (PDOException $e) {
    error_log("Could not load enrolled courses: " . $e->getMessage());
  }
}

$statusMessages = [
  "enrolled" => "Course enrolled successfully.",
  "already_enrolled" => "You are already enrolled in that course.",
  "unenrolled" => "Course removed from your enrollments.",
  "not_enrolled" => "That course was not in your enrollments.",
  "action_failed" => "Could not update enrollment. Please try again.",
];

$showClear = ($q !== "");

include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>All Courses</h2>
      <?php if ($showClear): ?>
        <a class="btn" href="/e-learn/courses">Clear all filters</a>
      <?php endif; ?>
    </div>

    <?php if (isset($statusMessages[$status])): ?>
      <div class="alert <?= $status === "action_failed" ? "error" : "success" ?>" style="margin-top:12px;">
        <?= htmlspecialchars($statusMessages[$status]) ?>
      </div>
    <?php endif; ?>

    <div class="card" style="margin-top:12px;">
      <form method="get" style="display:grid; gap:10px;">
        <label>
          <span class="badge">Search by course name</span>
          <input class="input" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Type a course title...">
        </label>
        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
          <button class="btn primary" type="submit" style="cursor:pointer;">Search</button>
          <a class="btn" href="/e-learn/courses">Reset</a>
          <span class="badge"><?= count($courses) ?> result(s)</span>
        </div>
      </form>
    </div>

    <div class="grid" style="margin-top:14px;">
      <?php if (!$courses): ?>
        <div class="card">
          <h3 style="margin-top:0;">No courses found</h3>
          <p style="color:var(--muted);">Try another course name.</p>
        </div>
      <?php else: ?>
        <?php foreach ($courses as $c): ?>
          <?php $cid = (int)$c["id"]; ?>
          <?php $isEnrolled = isset($enrolledMap[$cid]); ?>
          <div class="card">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <span class="badge"><?= htmlspecialchars((string)$c["category"]) ?></span>
              <span class="badge"><?= htmlspecialchars((string)$c["level"]) ?></span>
              <?php if ($isEnrolled): ?>
                <span class="badge">Enrolled</span>
              <?php endif; ?>
            </div>

            <h3 style="margin:10px 0 0;"><?= htmlspecialchars((string)$c["title"]) ?></h3>
            <p><?= htmlspecialchars((string)$c["short_desc"]) ?></p>
            <p style="color:var(--muted); margin:10px 0 0;">Duration: <?= htmlspecialchars((string)$c["duration"]) ?></p>

            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:12px;">
              <a class="btn" href="<?= htmlspecialchars(elearn_course_href($c)) ?>">View details</a>

              <?php if ($isStudent): ?>
                <form method="post" style="margin:0;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="course_id" value="<?= $cid ?>">
                  <input type="hidden" name="action" value="<?= $isEnrolled ? "unenroll" : "enroll" ?>">
                  <input type="hidden" name="return_q" value="<?= htmlspecialchars($q) ?>">
                  <button class="btn <?= $isEnrolled ? "" : "primary" ?>" type="submit" style="cursor:pointer;">
                    <?= $isEnrolled ? "Unenroll" : "Enroll" ?>
                  </button>
                </form>
              <?php elseif (!$isLoggedIn): ?>
                <a class="btn primary" href="/e-learn/login.php?next=<?= urlencode(elearn_course_href($c)) ?>">
                  Login to enroll
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

</main>
<?php include __DIR__ . "/includes/footer.php"; ?>

