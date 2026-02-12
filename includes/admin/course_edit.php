<?php
require __DIR__ . "/../includes/security.php";
require_admin();
require __DIR__ . "/../includes/db.php";

$id = (int)($_GET["id"] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
  header("Location: /e-learn/admin/courses.php");
  exit;
}

$success = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();

  $title = trim($_POST["title"] ?? "");
  $category = trim($_POST["category"] ?? "General");
  $level = trim($_POST["level"] ?? "");
  $short = trim($_POST["short_desc"] ?? "");
  $details = trim($_POST["details"] ?? "");
  $duration = trim($_POST["duration"] ?? "");

  if ($title === "") $errors[] = "Title is required.";
  if ($category === "") $errors[] = "Category is required.";

  if (!$errors) {
    $upd = $pdo->prepare("UPDATE courses SET title=?, category=?, level=?, short_desc=?, details=?, duration=? WHERE id=?");
    $upd->execute([$title, $category, $level, $short, $details, $duration, $id]);
    $success = "Course updated.";
    $stmt->execute([$id]);
    $course = $stmt->fetch();
  }
}

$pageTitle = "E-learn | Admin - Edit Course";
include __DIR__ . "/../includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:900px;">
    <div class="card">
      <span class="badge">Admin</span>
      <h2 style="margin:10px 0 0;">Edit Course</h2>

      <?php if ($success): ?><div class="alert success" style="margin-top:12px;"><?= htmlspecialchars($success) ?></div><?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert error" style="margin-top:12px;">
          <ul style="margin:0; padding-left:18px;">
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" class="form-grid" style="margin-top:12px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

        <label>
          <span class="badge">Title</span>
          <input class="input" name="title" value="<?= htmlspecialchars($course["title"]) ?>" required>
        </label>

        <label>
          <span class="badge">Category</span>
          <input class="input" name="category" list="cats" value="<?= htmlspecialchars($course["category"]) ?>" required>
          <datalist id="cats">
            <option value="Technology"></option>
            <option value="Business"></option>
            <option value="Health & Science"></option>
            <option value="Languages"></option>
            <option value="Design"></option>
            <option value="Personal Development"></option>
            <option value="General"></option>
          </datalist>
        </label>

        <label>
          <span class="badge">Level</span>
          <input class="input" name="level" value="<?= htmlspecialchars($course["level"]) ?>" required>
        </label>

        <label>
          <span class="badge">Duration</span>
          <input class="input" name="duration" value="<?= htmlspecialchars($course["duration"]) ?>" required>
        </label>

        <label style="grid-column:1/-1;">
          <span class="badge">Short description</span>
          <input class="input" name="short_desc" value="<?= htmlspecialchars($course["short_desc"]) ?>" required>
        </label>

        <label style="grid-column:1/-1;">
          <span class="badge">Details</span>
          <textarea class="input" name="details" rows="5" required><?= htmlspecialchars($course["details"]) ?></textarea>
        </label>

        <div style="grid-column:1/-1; display:flex; gap:10px; flex-wrap:wrap;">
          <button class="btn primary" type="submit" style="cursor:pointer;">Save</button>
          <a class="btn" href="/e-learn/admin/courses.php">Back</a>
        </div>
      </form>
    </div>
  </div>
</section>

<?php include __DIR__ . "/../includes/footer.php"; ?>