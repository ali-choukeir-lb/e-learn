<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/wishlist.php";
require __DIR__ . "/includes/notifications.php";
require __DIR__ . "/includes/routes.php";
require __DIR__ . "/includes/orders.php";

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

$cat = substr(trim($_GET["cat"] ?? ""), 0, 80);
$q = substr(trim($_GET["q"] ?? ""), 0, 120);
$level = substr(trim($_GET["level"] ?? ""), 0, 80);
$sort = trim($_GET["sort"] ?? "newest");
$mine = $isStudent && (($_GET["mine"] ?? "") === "1");
$status = trim($_GET["status"] ?? "");
$enrollmentsReady = false;

if ($isStudent) {
  try {
    ensure_enrollments_table($pdo);
    $enrollmentsReady = true;
  } catch (PDOException $e) {
    error_log("Enrollments table unavailable: " . $e->getMessage());
    $mine = false;
  }
}

$allowedSorts = ["newest", "title_asc", "title_desc", "duration_asc", "duration_desc"];
if (!in_array($sort, $allowedSorts, true)) {
  $sort = "newest";
}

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
    "cat" => substr(trim($_POST["return_cat"] ?? ""), 0, 80),
    "q" => substr(trim($_POST["return_q"] ?? ""), 0, 120),
    "level" => substr(trim($_POST["return_level"] ?? ""), 0, 80),
    "sort" => trim($_POST["return_sort"] ?? "newest"),
    "mine" => (($_POST["return_mine"] ?? "") === "1") ? "1" : "",
  ];

  $statusFlag = "action_failed";
  try {
    if ($action === "enroll" && $courseId > 0) {
      $added = enroll_user_in_course($pdo, $userId, $courseId);
      $statusFlag = $added ? "enrolled" : "already_enrolled";
      if ($added) {
        record_course_order($pdo, $userId, $courseId, 0.0, "USD");
        add_notification($pdo, $userId, "Enrollment confirmed", "You enrolled in a new course.");
      }
    } elseif ($action === "unenroll" && $courseId > 0) {
      $removed = unenroll_user_from_course($pdo, $userId, $courseId);
      $statusFlag = $removed ? "unenrolled" : "not_enrolled";
      if ($removed) {
        add_notification($pdo, $userId, "Enrollment removed", "A course was removed from your enrolled list.");
      }
    } elseif ($action === "wishlist_add" && $courseId > 0) {
      $added = add_course_to_wishlist($pdo, $userId, $courseId);
      $statusFlag = $added ? "wishlisted" : "already_wishlisted";
      if ($added) {
        add_notification($pdo, $userId, "Wishlist updated", "A course was added to your wishlist.");
      }
    } elseif ($action === "wishlist_remove" && $courseId > 0) {
      $removed = remove_course_from_wishlist($pdo, $userId, $courseId);
      $statusFlag = $removed ? "unwishlisted" : "not_wishlisted";
      if ($removed) {
        add_notification($pdo, $userId, "Wishlist updated", "A course was removed from your wishlist.");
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

/* Categories with counts */
$cats = $pdo->query("
  SELECT category, COUNT(*) AS cnt
  FROM courses
  GROUP BY category
  ORDER BY cnt DESC, category ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* Available levels */
$levels = $pdo->query("
  SELECT DISTINCT level
  FROM courses
  WHERE level IS NOT NULL AND level <> ''
  ORDER BY level ASC
")->fetchAll(PDO::FETCH_COLUMN);

/* Build dynamic query */
$params = [];
$from = " FROM courses c ";
if ($mine) {
  $from .= " INNER JOIN enrollments e ON e.course_id = c.id AND e.user_id = ? ";
  $params[] = $userId;
}

$where = [];
if ($cat !== "") {
  $where[] = "c.category = ?";
  $params[] = $cat;
}
if ($q !== "") {
  $where[] = "(c.title LIKE ? OR c.short_desc LIKE ? OR c.category LIKE ? OR c.level LIKE ?)";
  $like = "%" . $q . "%";
  array_push($params, $like, $like, $like, $like);
}
if ($level !== "") {
  $where[] = "c.level = ?";
  $params[] = $level;
}

$orderBy = "c.id DESC";
if ($sort === "title_asc") $orderBy = "c.title ASC";
if ($sort === "title_desc") $orderBy = "c.title DESC";
if ($sort === "duration_asc") $orderBy = "c.duration ASC";
if ($sort === "duration_desc") $orderBy = "c.duration DESC";
if ($sort === "newest" && $mine) $orderBy = "e.enrolled_at DESC, c.id DESC";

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
$wishlistMap = [];
if ($isStudent) {
  try {
    $ids = get_user_enrolled_course_ids($pdo, $userId);
    $enrolledMap = array_flip($ids);
  } catch (PDOException $e) {
    error_log("Could not load enrolled courses: " . $e->getMessage());
  }

  try {
    $wishIds = get_user_wishlist_course_ids($pdo, $userId);
    $wishlistMap = array_flip($wishIds);
  } catch (PDOException $e) {
    error_log("Could not load wishlist courses: " . $e->getMessage());
  }
}

$statusMessages = [
  "enrolled" => "Course enrolled successfully.",
  "already_enrolled" => "You are already enrolled in that course.",
  "unenrolled" => "Course removed from your enrollments.",
  "not_enrolled" => "That course was not in your enrollments.",
  "wishlisted" => "Course added to wishlist.",
  "already_wishlisted" => "This course is already in your wishlist.",
  "unwishlisted" => "Course removed from wishlist.",
  "not_wishlisted" => "This course is not in your wishlist.",
  "action_failed" => "Could not update enrollment. Please try again.",
];

$baseFilters = [
  "q" => $q,
  "level" => $level,
  "sort" => $sort,
  "mine" => $mine ? "1" : "",
];

$showClear = ($cat !== "" || $q !== "" || $level !== "" || $sort !== "newest" || $mine);

include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2><?= $mine ? "My Enrolled Courses" : "All Courses" ?></h2>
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
      <form method="get" class="form-grid">
        <label>
          <span class="badge">Search</span>
          <input class="input" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Find by title, level, category...">
        </label>

        <label>
          <span class="badge">Level</span>
          <select class="input" name="level">
            <option value="">All levels</option>
            <?php foreach ($levels as $lvl): ?>
              <option value="<?= htmlspecialchars((string)$lvl) ?>" <?= ($level === (string)$lvl) ? "selected" : "" ?>>
                <?= htmlspecialchars((string)$lvl) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>
          <span class="badge">Sort</span>
          <select class="input" name="sort">
            <option value="newest" <?= $sort === "newest" ? "selected" : "" ?>>Newest</option>
            <option value="title_asc" <?= $sort === "title_asc" ? "selected" : "" ?>>Title A-Z</option>
            <option value="title_desc" <?= $sort === "title_desc" ? "selected" : "" ?>>Title Z-A</option>
            <option value="duration_asc" <?= $sort === "duration_asc" ? "selected" : "" ?>>Duration asc</option>
            <option value="duration_desc" <?= $sort === "duration_desc" ? "selected" : "" ?>>Duration desc</option>
          </select>
        </label>

        <label>
          <span class="badge">Category</span>
          <input class="input" name="cat" value="<?= htmlspecialchars($cat) ?>" placeholder="Optional category filter">
        </label>

        <?php if ($isStudent): ?>
          <label style="display:flex; align-items:center; gap:8px;">
            <input type="checkbox" name="mine" value="1" <?= $mine ? "checked" : "" ?>>
            <span class="badge">Show only my enrollments</span>
          </label>
        <?php endif; ?>

        <div style="grid-column:1/-1; display:flex; gap:10px; flex-wrap:wrap;">
          <button class="btn primary" type="submit" style="cursor:pointer;">Apply filters</button>
          <a class="btn" href="/e-learn/courses">Reset</a>
        </div>
      </form>
    </div>

    <?php if ($cats): ?>
      <div class="cat-row">
        <?php $allUrl = build_courses_url(array_merge($baseFilters, ["cat" => ""])); ?>
        <a class="cat-chip <?= $cat === "" ? "active" : "" ?>" href="<?= htmlspecialchars($allUrl) ?>">All</a>

        <?php foreach ($cats as $row): ?>
          <?php $name = (string)$row["category"]; ?>
          <?php $catUrl = build_courses_url(array_merge($baseFilters, ["cat" => $name])); ?>
          <a class="cat-chip <?= ($cat === $name) ? "active" : "" ?>" href="<?= htmlspecialchars($catUrl) ?>">
            <?= htmlspecialchars($name) ?> <span>(<?= (int)$row["cnt"] ?>)</span>
          </a>
        <?php endforeach; ?>

        <a class="cat-chip" href="/e-learn/categories">Browse category pages</a>
      </div>
    <?php endif; ?>

    <div class="grid" style="margin-top:14px;">
      <?php if (!$courses): ?>
        <div class="card">
          <h3 style="margin-top:0;">No courses found</h3>
          <p style="color:var(--muted);">Try broader filters, or switch off "my enrollments".</p>
        </div>
      <?php else: ?>
        <?php foreach ($courses as $c): ?>
          <?php $cid = (int)$c["id"]; ?>
          <?php $isEnrolled = isset($enrolledMap[$cid]); ?>
          <?php $isWishlisted = isset($wishlistMap[$cid]); ?>
          <div class="card">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <span class="badge"><?= htmlspecialchars((string)$c["category"]) ?></span>
              <span class="badge"><?= htmlspecialchars((string)$c["level"]) ?></span>
              <?php if ($isEnrolled): ?>
                <span class="badge">Enrolled</span>
              <?php endif; ?>
              <?php if ($isWishlisted): ?>
                <span class="badge">Wishlisted</span>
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
                  <input type="hidden" name="return_cat" value="<?= htmlspecialchars($cat) ?>">
                  <input type="hidden" name="return_q" value="<?= htmlspecialchars($q) ?>">
                  <input type="hidden" name="return_level" value="<?= htmlspecialchars($level) ?>">
                  <input type="hidden" name="return_sort" value="<?= htmlspecialchars($sort) ?>">
                  <input type="hidden" name="return_mine" value="<?= $mine ? "1" : "" ?>">
                  <button class="btn <?= $isEnrolled ? "" : "primary" ?>" type="submit" style="cursor:pointer;">
                    <?= $isEnrolled ? "Unenroll" : "Enroll" ?>
                  </button>
                </form>

                <form method="post" style="margin:0;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="course_id" value="<?= $cid ?>">
                  <input type="hidden" name="action" value="<?= $isWishlisted ? "wishlist_remove" : "wishlist_add" ?>">
                  <input type="hidden" name="return_cat" value="<?= htmlspecialchars($cat) ?>">
                  <input type="hidden" name="return_q" value="<?= htmlspecialchars($q) ?>">
                  <input type="hidden" name="return_level" value="<?= htmlspecialchars($level) ?>">
                  <input type="hidden" name="return_sort" value="<?= htmlspecialchars($sort) ?>">
                  <input type="hidden" name="return_mine" value="<?= $mine ? "1" : "" ?>">
                  <button class="btn" type="submit" style="cursor:pointer;">
                    <?= $isWishlisted ? "Remove wishlist" : "Wishlist" ?>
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

