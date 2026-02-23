<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/routes.php";

if (!empty($_SESSION["user"]) && (($_SESSION["user"]["role"] ?? "") === "admin")) {
  header("Location: /e-learn/admin/index.php");
  exit;
}

if (empty($_SESSION["user"])) {
  header("Location: /e-learn/login.php");
  exit;
}

$userId = (int)$_SESSION["user"]["id"];
$status = trim($_GET["status"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();

  $action = $_POST["action"] ?? "";
  $courseId = (int)($_POST["course_id"] ?? 0);

  if ($action === "unenroll" && $courseId > 0) {
    try {
      $removed = unenroll_user_from_course($pdo, $userId, $courseId);
      $flag = $removed ? "unenrolled" : "not_enrolled";
    } catch (PDOException $e) {
      error_log("Dashboard unenroll failed: " . $e->getMessage());
      $flag = "action_failed";
    }

    header("Location: /e-learn/dashboard.php?status=" . $flag);
    exit;
  }
}

$pageTitle = "E-learn | Dashboard";
$statusMessages = [
  "unenrolled" => "Course removed from your enrollments.",
  "not_enrolled" => "That course was not in your enrollments.",
  "action_failed" => "Could not update enrollment. Please try again.",
];

$coursesCount = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$enrolledCount = 0;
$enrolledCourses = [];
$recommendedCourses = [];

try {
  ensure_enrollments_table($pdo);
  $enrolledCount = count_user_enrollments($pdo, $userId);
  $enrolledCourses = get_user_enrolled_courses($pdo, $userId, 5);

  $stmt = $pdo->prepare("
    SELECT c.id, c.title, c.level
    FROM courses c
    LEFT JOIN enrollments e ON e.course_id = c.id AND e.user_id = ?
    WHERE e.id IS NULL
    ORDER BY c.id DESC
    LIMIT 4
  ");
  $stmt->execute([$userId]);
  $recommendedCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  error_log("Dashboard enrollment data failed: " . $e->getMessage());
  $stmt = $pdo->query("SELECT id, title, level FROM courses ORDER BY id DESC LIMIT 4");
  $recommendedCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__ . "/includes/header.php";
?>

<section class="section">
 
<div class="container">
    <div class="dash-hero">
      <div>
        <span class="badge">Dashboard</span>
        <h1 class="dash-title">Welcome back, <?= htmlspecialchars($_SESSION["user"]["full_name"]) ?></h1>
        <p class="dash-subtitle">Track your enrollments and keep exploring new courses.</p>

        <div class="dash-actions">
          <a class="btn primary" href="/e-learn/courses">Browse Courses</a>
          <a class="btn" href="/e-learn/courses?mine=1">My Enrollments</a>
          <a class="btn" href="/e-learn/my-courses.php">My Courses</a>
          <a class="btn" href="/e-learn/wishlist.php">Wishlist</a>
          <a class="btn" href="/e-learn/progress.php">Progress</a>
          <a class="btn" href="/e-learn/orders.php">Billing</a>
          <a class="btn" href="/e-learn/profile.php">My Profile</a>
        </div>
      </div>

      <div class="dash-stats">
        <div class="stat-card">
          <b><?= $coursesCount ?></b>
          <span>Courses available</span>
        </div>
        <div class="stat-card">
          <b><?= $enrolledCount ?></b>
          <span>Enrolled courses</span>
        </div>
        <div class="stat-card">
          <b><?= count($recommendedCourses) ?></b>
          <span>New courses to discover</span>
        </div>
      </div>
    </div>

    <?php if (isset($statusMessages[$status])): ?>
      <div class="alert <?= $status === "action_failed" ? "error" : "success" ?>" style="margin-top:14px;">
        <?= htmlspecialchars($statusMessages[$status]) ?>
      </div>
    <?php endif; ?>

    <div class="dash-grid">
      <div class="card">
        <h2 style="margin-top:0;">My courses</h2>
        <div class="mini-list">
          <?php if (!$enrolledCourses): ?>
            <div class="mini">
              <b>You are not enrolled yet</b>
              <div style="margin-top:10px;">
                <a class="btn" href="/e-learn/courses">Start now</a>
              </div>
            </div>
          <?php else: ?>
            <?php foreach ($enrolledCourses as $course): ?>
              <div class="mini" style="align-items:flex-start; gap:10px;">
                <div style="flex:1;">
                  <a href="<?= htmlspecialchars(elearn_course_href($course)) ?>"><b><?= htmlspecialchars((string)$course["title"]) ?></b></a>
                  <div style="margin-top:6px;">
                    <span class="badge"><?= htmlspecialchars((string)$course["level"]) ?></span>
                    <span class="badge"><?= htmlspecialchars((string)$course["category"]) ?></span>
                  </div>
                </div>
                <form method="post" style="margin:0;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                  <input type="hidden" name="action" value="unenroll">
                  <input type="hidden" name="course_id" value="<?= (int)$course["id"] ?>">
                  <button class="btn" type="submit" style="cursor:pointer;">Unenroll</button>
                </form>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="card">
        <h2 style="margin-top:0;">Keep browsing</h2>
        <div class="mini-list">
          <?php if (!$recommendedCourses): ?>
            <div class="mini">
              <b>No additional courses right now</b>
              <span class="badge">Check later</span>
            </div>
          <?php else: ?>
            <?php foreach ($recommendedCourses as $c): ?>
              <a class="mini" href="<?= htmlspecialchars(elearn_course_href($c)) ?>">
                <b><?= htmlspecialchars((string)$c["title"]) ?></b>
                <span class="badge"><?= htmlspecialchars((string)$c["level"]) ?></span>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div style="margin-top:12px;">
          <a class="btn primary" href="/e-learn/courses">Explore all courses</a>
        </div>
      </div>
    </div>

  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>

