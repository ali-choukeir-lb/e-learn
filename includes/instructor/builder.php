<?php
require __DIR__ . "/../security.php";
require_instructor();
require __DIR__ . "/../db.php";
require __DIR__ . "/../instructor_courses.php";

$userId = (int)$_SESSION["user"]["id"];
$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();

  $title = trim($_POST["title"] ?? "");
  $category = trim($_POST["category"] ?? "General");
  $level = trim($_POST["level"] ?? "");
  $shortDesc = trim($_POST["short_desc"] ?? "");
  $details = trim($_POST["details"] ?? "");
  $duration = trim($_POST["duration"] ?? "");

  if ($title === "") $errors[] = "Title is required.";
  if ($category === "") $errors[] = "Category is required.";
  if ($level === "") $errors[] = "Level is required.";
  if ($shortDesc === "") $errors[] = "Short description is required.";
  if ($details === "") $errors[] = "Details are required.";
  if ($duration === "") $errors[] = "Duration is required.";

  if (!$errors) {
    try {
      $stmt = $pdo->prepare("
        INSERT INTO courses (title, category, level, short_desc, details, duration)
        VALUES (?, ?, ?, ?, ?, ?)
      ");
      $stmt->execute([$title, $category, $level, $shortDesc, $details, $duration]);
      $courseId = (int)$pdo->lastInsertId();
      assign_instructor_to_course($pdo, $userId, $courseId);
      $success = "Course created and assigned to your instructor profile.";
    } catch (PDOException $e) {
      error_log("Instructor course creation failed: " . $e->getMessage());
      $errors[] = "Could not create course right now.";
    }
  }
}

$pageTitle = "E-learn | Instructor Course Builder";
include __DIR__ . "/../header.php";
?>

<section class="section">
  <div class="container" style="max-width:980px;">
    <div class="card">
      <span class="badge">Instructor</span>
      <h2 style="margin:10px 0 0;">Course Builder</h2>
      <p style="color:var(--muted);">Create a course draft and publish it in the catalog workflow.</p>

      <?php if ($success): ?>
        <div class="alert success" style="margin-top:12px;"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert error" style="margin-top:12px;">
          <ul style="margin:0; padding-left:18px;">
            <?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" class="form-grid" style="margin-top:12px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

        <label>
          <span class="badge">Course title</span>
          <input class="input" name="title" value="<?= htmlspecialchars($_POST["title"] ?? "") ?>" required>
        </label>

        <label>
          <span class="badge">Category</span>
          <input class="input" name="category" value="<?= htmlspecialchars($_POST["category"] ?? "") ?>" placeholder="Technology, Business..." required>
        </label>

        <label>
          <span class="badge">Level</span>
          <input class="input" name="level" value="<?= htmlspecialchars($_POST["level"] ?? "") ?>" placeholder="Beginner, Intermediate..." required>
        </label>

        <label>
          <span class="badge">Duration</span>
          <input class="input" name="duration" value="<?= htmlspecialchars($_POST["duration"] ?? "") ?>" placeholder="4 weeks / 12 hours" required>
        </label>

        <label style="grid-column:1/-1;">
          <span class="badge">Short description</span>
          <input class="input" name="short_desc" value="<?= htmlspecialchars($_POST["short_desc"] ?? "") ?>" required>
        </label>

        <label style="grid-column:1/-1;">
          <span class="badge">Detailed content</span>
          <textarea class="input" name="details" rows="7" required><?= htmlspecialchars($_POST["details"] ?? "") ?></textarea>
        </label>

        <div style="grid-column:1/-1; display:flex; gap:10px; flex-wrap:wrap;">
          <button class="btn primary" type="submit" style="cursor:pointer;">Create course</button>
          <a class="btn" href="/e-learn/instructor/courses.php">Manage my courses</a>
        </div>
      </form>
    </div>
  </div>
</section>

<?php include __DIR__ . "/../footer.php"; ?>

