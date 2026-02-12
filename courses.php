<?php
if (session_status() === PHP_SESSION_NONE) session_start();

$pageTitle = "E-learn | Courses";
require __DIR__ . "/includes/db.php";
include __DIR__ . "/includes/header.php";

$cat = trim($_GET["cat"] ?? "");

/* Categories with counts (safe + clean) */
$cats = $pdo->query("
  SELECT category, COUNT(*) AS cnt
  FROM courses
  GROUP BY category
  ORDER BY cnt DESC, category ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* Courses list (filtered or not) */
if ($cat !== "") {
  $stmt = $pdo->prepare("
    SELECT id, title, category, level, short_desc, duration
    FROM courses
    WHERE category = ?
    ORDER BY id DESC
  ");
  $stmt->execute([$cat]);
  $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
  $courses = $pdo->query("
    SELECT id, title, category, level, short_desc, duration
    FROM courses
    ORDER BY id DESC
  ")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>All Courses</h2>
      <?php if ($cat !== ""): ?>
        <a class="btn" href="/e-learn/courses.php">Clear filter</a>
      <?php endif; ?>
    </div>

    <?php if ($cats): ?>
      <div class="cat-row">
        <a class="cat-chip <?= $cat === "" ? "active" : "" ?>" href="/e-learn/courses.php">All</a>

        <?php foreach ($cats as $row): ?>
          <?php $name = (string)$row["category"]; ?>
          <a class="cat-chip <?= ($cat === $name) ? "active" : "" ?>"
             href="/e-learn/courses.php?cat=<?= urlencode($name) ?>">
            <?= htmlspecialchars($name) ?> <span>(<?= (int)$row["cnt"] ?>)</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="grid" style="margin-top:14px;">
      <?php if (!$courses): ?>
        <div class="card">
          <h3 style="margin-top:0;">No courses found</h3>
          <p style="color:var(--muted);">Try another category or clear the filter.</p>
        </div>
      <?php else: ?>
        <?php foreach ($courses as $c): ?>
          <div class="card">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <span class="badge"><?= htmlspecialchars($c["category"]) ?></span>
              <span class="badge"><?= htmlspecialchars($c["level"]) ?></span>
            </div>

            <h3 style="margin:10px 0 0;"><?= htmlspecialchars($c["title"]) ?></h3>
            <p><?= htmlspecialchars($c["short_desc"]) ?></p>
            <p style="color:var(--muted); margin:10px 0 0;">Duration: <?= htmlspecialchars($c["duration"]) ?></p>

            <a class="btn" style="margin-top:12px;" href="/e-learn/course.php?id=<?= (int)$c["id"] ?>">
              View details
            </a>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

</main>
<?php include __DIR__ . "/includes/footer.php"; ?>