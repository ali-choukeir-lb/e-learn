<?php
require __DIR__ . "/../includes/security.php";
require_admin();
require __DIR__ . "/../includes/db.php";

$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $action = $_POST["action"] ?? "";

  if ($action === "add_course") {
    $title = trim($_POST["title"] ?? "");
    $category = trim($_POST["category"] ?? "General");
    $level = trim($_POST["level"] ?? "");
    $short = trim($_POST["short_desc"] ?? "");
    $details = trim($_POST["details"] ?? "");
    $duration = trim($_POST["duration"] ?? "");

    if ($title === "") $errors[] = "Title is required.";
    if ($category === "") $errors[] = "Category is required.";
    if ($level === "") $errors[] = "Level is required.";
    if ($short === "") $errors[] = "Short description is required.";
    if ($details === "") $errors[] = "Details are required.";
    if ($duration === "") $errors[] = "Duration is required.";

    if (!$errors) {
      $stmt = $pdo->prepare("INSERT INTO courses (title, category, level, short_desc, details, duration) VALUES (?,?,?,?,?,?)");
      $stmt->execute([$title, $category, $level, $short, $details, $duration]);
      $success = "Course added successfully.";
    }
  }

  if ($action === "delete_course") {
    $id = (int)($_POST["id"] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    $success = "Course deleted.";
  }
}

$pageTitle = "E-learn | Admin - Courses";
include __DIR__ . "/../includes/header.php";

$courses = $pdo->query("SELECT id, title, category, level, duration, created_at FROM courses ORDER BY id DESC")->fetchAll();
?>

<section class="section">
  <div class="container">

    <div class="card">
      <span class="badge">Admin</span>
      <h2 style="margin:10px 0 0;">Manage Courses</h2>

      <?php if ($success): ?>
        <div class="alert success" style="margin-top:12px;"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="alert error" style="margin-top:12px;">
          <ul style="margin:0; padding-left:18px;">
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="card" style="margin-top:14px;">
        <h3 style="margin-top:0;">Add a new course</h3>

        <form method="post" class="form-grid">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="add_course">

          <label>
            <span class="badge">Title</span>
            <input class="input" name="title" required>
          </label>

          <label>
            <span class="badge">Category</span>
            <input class="input" name="category" list="cats" placeholder="Technology, Business, Languages..." required>
            <datalist id="cats">
              <option value="Technology"></option>
              <option value="Business"></option>
              <option value="Health & Science"></option>
              <option value="Languages"></option>
              <option value="Design"></option>
              <option value="Personal Development"></option>
            </datalist>
          </label>

          <label>
            <span class="badge">Level</span>
            <input class="input" name="level" placeholder="Beginner / Intermediate" required>
          </label>

          <label>
            <span class="badge">Duration</span>
            <input class="input" name="duration" placeholder="3 weeks" required>
          </label>

          <label style="grid-column:1 / -1;">
            <span class="badge">Short description</span>
            <input class="input" name="short_desc" required>
          </label>

          <label style="grid-column:1 / -1;">
            <span class="badge">Details</span>
            <textarea class="input" name="details" rows="4" required></textarea>
          </label>

          <div style="grid-column:1 / -1;">
            <button class="btn primary" type="submit" style="cursor:pointer;">Add course</button>
          </div>
        </form>
      </div>

      <div class="card" style="margin-top:14px;">
        <h3 style="margin-top:0;">All courses</h3>

        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>ID</th><th>Title</th><th>Category</th><th>Level</th><th>Duration</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($courses as $c): ?>
                <tr>
                  <td><?= (int)$c["id"] ?></td>
                  <td><?= htmlspecialchars($c["title"]) ?></td>
                  <td><span class="badge"><?= htmlspecialchars($c["category"]) ?></span></td>
                  <td><?= htmlspecialchars($c["level"]) ?></td>
                  <td><?= htmlspecialchars($c["duration"]) ?></td>
                  <td style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a class="btn" href="/e-learn/admin/course_edit.php?id=<?= (int)$c["id"] ?>">Edit</a>

                    <form method="post" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete_course">
                      <input type="hidden" name="id" value="<?= (int)$c["id"] ?>">
                      <button class="btn" type="submit" style="cursor:pointer; border-color:rgba(255,120,120,.35);">
                        Delete
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>

              <?php if (!$courses): ?>
                <tr><td colspan="6" style="color:var(--muted);">No courses yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div style="margin-top:12px;">
          <a class="btn" href="/e-learn/admin/index.php">Back to admin</a>
        </div>
      </div>

    </div>
  </div>
</section>

<?php include __DIR__ . "/../includes/footer.php"; ?>