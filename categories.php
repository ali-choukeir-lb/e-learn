<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/routes.php";

$path = parse_url($_SERVER["REQUEST_URI"] ?? "", PHP_URL_PATH);
$slug = trim($_GET["slug"] ?? "");

if ($slug === "" && is_string($path)) {
  if (preg_match("#/e-learn/categories/([a-z0-9-]+)/?$#i", $path, $m)) {
    $slug = strtolower($m[1]);
  }
}

$cats = $pdo->query("
  SELECT category, COUNT(*) AS cnt
  FROM courses
  WHERE category IS NOT NULL AND category <> ''
  GROUP BY category
  ORDER BY cnt DESC, category ASC
")->fetchAll(PDO::FETCH_ASSOC);

$categoryMap = [];
foreach ($cats as $row) {
  $name = (string)$row["category"];
  $categoryMap[elearn_slugify($name)] = $name;
}

$selectedCategory = $slug !== "" ? ($categoryMap[$slug] ?? "") : "";
$courses = [];

if ($selectedCategory !== "") {
  $stmt = $pdo->prepare("
    SELECT id, title, category, level, short_desc, duration
    FROM courses
    WHERE category = ?
    ORDER BY id DESC
  ");
  $stmt->execute([$selectedCategory]);
  $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitle = "E-learn | Categories";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2><?= $selectedCategory !== "" ? htmlspecialchars($selectedCategory) . " Courses" : "All Categories" ?></h2>
      <?php if ($selectedCategory !== ""): ?>
        <a class="btn" href="/e-learn/categories">Back to categories</a>
      <?php endif; ?>
    </div>

    <?php if (!$cats): ?>
      <div class="card" style="margin-top:12px;">
        <h3 style="margin-top:0;">No categories yet</h3>
        <p style="color:var(--muted);">Add courses from admin/instructor pages and categories will appear here.</p>
      </div>
    <?php else: ?>
      <?php if ($selectedCategory === "" && $slug !== ""): ?>
        <div class="alert error" style="margin-top:12px;">Category not found for slug: <?= htmlspecialchars($slug) ?></div>
      <?php endif; ?>

      <div class="cat-grid">
        <?php foreach ($cats as $row): ?>
          <?php $name = (string)$row["category"]; ?>
          <?php $isActive = ($selectedCategory === $name); ?>
          <a class="cat-card" href="<?= htmlspecialchars(elearn_category_href($name)) ?>" style="<?= $isActive ? "border-color:rgba(124,92,255,.45);" : "" ?>">
            <span class="badge"><?= (int)$row["cnt"] ?> course(s)</span>
            <h3 style="margin:10px 0 0;"><?= htmlspecialchars($name) ?></h3>
            <p style="margin-top:8px;">Open category page</p>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($selectedCategory !== ""): ?>
      <div class="grid" style="margin-top:14px;">
        <?php if (!$courses): ?>
          <div class="card">
            <h3 style="margin-top:0;">No courses found</h3>
            <p style="color:var(--muted);">This category exists but has no courses right now.</p>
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
              <a class="btn" style="margin-top:12px;" href="<?= htmlspecialchars(elearn_course_href($course)) ?>">View details</a>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

</main>
<?php include __DIR__ . "/includes/footer.php"; ?>
