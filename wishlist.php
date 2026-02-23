<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/wishlist.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/notifications.php";
require __DIR__ . "/includes/routes.php";
require __DIR__ . "/includes/orders.php";

if (empty($_SESSION["user"])) {
  header("Location: /e-learn/login.php?next=" . urlencode("/e-learn/wishlist.php"));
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
  $action = $_POST["action"] ?? "";
  $courseId = (int)($_POST["course_id"] ?? 0);
  $flag = "action_failed";

  try {
    if ($action === "remove" && $courseId > 0) {
      $removed = remove_course_from_wishlist($pdo, $userId, $courseId);
      $flag = $removed ? "removed" : "not_found";
      if ($removed) add_notification($pdo, $userId, "Wishlist updated", "Course removed from wishlist.");
    } elseif ($action === "enroll" && $courseId > 0) {
      $added = enroll_user_in_course($pdo, $userId, $courseId);
      $flag = $added ? "enrolled" : "already_enrolled";
      if ($added) {
        record_course_order($pdo, $userId, $courseId, 0.0, "USD");
        remove_course_from_wishlist($pdo, $userId, $courseId);
        add_notification($pdo, $userId, "Enrollment confirmed", "You enrolled from your wishlist.");
      }
    }
  } catch (PDOException $e) {
    error_log("Wishlist action failed: " . $e->getMessage());
    $flag = "action_failed";
  }

  header("Location: /e-learn/wishlist.php?status=" . urlencode($flag));
  exit;
}

$courses = [];
try {
  $courses = get_user_wishlist_courses($pdo, $userId, 100);
} catch (PDOException $e) {
  error_log("Load wishlist failed: " . $e->getMessage());
}

$statusMessages = [
  "removed" => "Course removed from wishlist.",
  "not_found" => "Course was not found in wishlist.",
  "enrolled" => "Course enrolled and removed from wishlist.",
  "already_enrolled" => "You are already enrolled in this course.",
  "action_failed" => "Could not update wishlist. Please try again.",
];

$pageTitle = "E-learn | Wishlist";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>My Wishlist</h2>
      <a class="btn" href="/e-learn/courses">Browse courses</a>
    </div>

    <?php if (isset($statusMessages[$status])): ?>
      <div class="alert <?= $status === "action_failed" ? "error" : "success" ?>" style="margin-top:12px;">
        <?= htmlspecialchars($statusMessages[$status]) ?>
      </div>
    <?php endif; ?>

    <div class="grid" style="margin-top:14px;">
      <?php if (!$courses): ?>
        <div class="card">
          <h3 style="margin-top:0;">Wishlist is empty</h3>
          <p style="color:var(--muted);">Save courses from the catalog, then return here.</p>
          <a class="btn" href="/e-learn/courses">Find courses</a>
        </div>
      <?php else: ?>
        <?php foreach ($courses as $course): ?>
          <div class="card">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <span class="badge"><?= htmlspecialchars((string)$course["category"]) ?></span>
              <span class="badge"><?= htmlspecialchars((string)$course["level"]) ?></span>
            </div>
            <h3 style="margin:10px 0 0;"><?= htmlspecialchars((string)$course["title"]) ?></h3>
            <p><?= htmlspecialchars((string)$course["short_desc"]) ?></p>
            <p style="color:var(--muted); margin-top:10px;">Duration: <?= htmlspecialchars((string)$course["duration"]) ?></p>

            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:12px;">
              <a class="btn" href="<?= htmlspecialchars(elearn_course_href($course)) ?>">View details</a>

              <form method="post" style="margin:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="enroll">
                <input type="hidden" name="course_id" value="<?= (int)$course["id"] ?>">
                <button class="btn primary" type="submit" style="cursor:pointer;">Enroll</button>
              </form>

              <form method="post" style="margin:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="course_id" value="<?= (int)$course["id"] ?>">
                <button class="btn" type="submit" style="cursor:pointer;">Remove</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>

