<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require __DIR__ . "/includes/db.php";

$pageTitle = "E-learn | Course";
include __DIR__ . "/includes/header.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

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
?>

<section class="section">
  <div class="container" style="max-width:900px;">
    <?php if (!$id || !$course): ?>
      <div class="card">
        <span class="badge">Oops</span>
        <h2 style="margin:10px 0 0;">Course not found</h2>
        <p style="color:var(--muted); line-height:1.6;">
          The course you’re looking for doesn’t exist (or the link is wrong).
        </p>
        <a class="btn" href="/e-learn/courses.php">Back to courses</a>
      </div>
    <?php else: ?>
      <div class="card">
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <span class="badge"><?= htmlspecialchars($course["category"] ?? "General") ?></span>
          <span class="badge"><?= htmlspecialchars($course["level"] ?? "Level") ?></span>
          <span class="badge"><?= htmlspecialchars($course["duration"] ?? "") ?></span>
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

        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
          <a class="btn primary" href="/e-learn/courses.php">Browse more courses</a>
          <a class="btn" href="/e-learn/dashboard.php">Dashboard</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

</main>
<?php include __DIR__ . "/includes/footer.php"; ?>