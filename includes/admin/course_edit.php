<?php
require __DIR__ . "/../security.php";
require_admin();
require __DIR__ . "/../db.php";
require __DIR__ . "/../course_materials.php";
require __DIR__ . "/../progress.php";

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
  $action = $_POST["action"] ?? "update_course";

  if ($action === "update_course") {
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

  if ($action === "upload_pdf") {
    try {
      $pdf = $_FILES["course_pdf"] ?? [];
      $title = trim($_POST["pdf_title"] ?? "");
      upload_course_pdf($pdo, $id, $pdf, $title);
      recalculate_progress_for_course_enrollments($pdo, $id);
      $success = "PDF uploaded successfully.";
    } catch (Throwable $e) {
      $errors[] = $e->getMessage();
    }
  }

  if ($action === "delete_pdf") {
    $materialId = (int)($_POST["material_id"] ?? 0);
    if ($materialId <= 0) {
      $errors[] = "Invalid PDF selection.";
    } else {
      $deleted = delete_course_material($pdo, $materialId);
      if ($deleted) {
        recalculate_progress_for_course_enrollments($pdo, $id);
        $success = "PDF removed.";
      } else {
        $errors[] = "PDF not found or could not be deleted.";
      }
    }
  }
}

$materials = [];
try {
  $materials = get_course_materials($pdo, $id);
} catch (Throwable $e) {
  $errors[] = "Could not load course PDFs.";
  error_log("Load course PDFs failed: " . $e->getMessage());
}

$pageTitle = "E-learn | Admin - Edit Course";
include __DIR__ . "/../header.php";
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
        <input type="hidden" name="action" value="update_course">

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

    <div class="card" id="pdfs" style="margin-top:14px;">
      <h3 style="margin-top:0;">Course PDFs</h3>
      <p style="color:var(--muted);">Upload PDF materials for students to access in the course page.</p>

      <form method="post" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="upload_pdf">

        <label>
          <span class="badge">PDF title</span>
          <input class="input" name="pdf_title" placeholder="Optional (defaults to file name)">
        </label>

        <label>
          <span class="badge">Select PDF</span>
          <input class="input" type="file" name="course_pdf" accept="application/pdf,.pdf" required>
        </label>

        <div style="grid-column:1/-1;">
          <button class="btn primary" type="submit" style="cursor:pointer;">Upload PDF</button>
        </div>
      </form>

      <div class="table-wrap" style="margin-top:14px;">
        <table class="table">
          <thead>
            <tr>
              <th>Title</th>
              <th>File name</th>
              <th>Size</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($materials as $m): ?>
              <tr>
                <td><?= htmlspecialchars((string)$m["title"]) ?></td>
                <td><?= htmlspecialchars((string)$m["file_name"]) ?></td>
                <td><?= number_format(((int)$m["file_size"]) / 1024, 1) ?> KB</td>
                <td>
                  <form method="post" style="margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete_pdf">
                    <input type="hidden" name="material_id" value="<?= (int)$m["id"] ?>">
                    <button class="btn" type="submit" style="cursor:pointer;">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$materials): ?>
              <tr><td colspan="4" style="color:var(--muted);">No PDFs uploaded yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . "/../footer.php"; ?>
