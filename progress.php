<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/enrollments.php";
require __DIR__ . "/includes/progress.php";
require __DIR__ . "/includes/routes.php";

if (empty($_SESSION["user"])) {
  header("Location: /e-learn/login.php?next=" . urlencode("/e-learn/progress.php"));
  exit;
}

if (($_SESSION["user"]["role"] ?? "") === "admin") {
  header("Location: /e-learn/admin/index.php");
  exit;
}

$userId = (int)$_SESSION["user"]["id"];

$courses = [];
$progressMap = [];
$courseMaterialStats = [];
$completedCount = 0;
try {
  $courses = get_user_enrolled_courses($pdo, $userId, 100);
  $progressMap = get_user_progress_map($pdo, $userId);

  foreach ($courses as $course) {
    $cid = (int)$course["id"];
    $materials = get_course_materials($pdo, $cid);
    $completedMaterialsMap = get_course_material_completion_map($pdo, $userId, $cid);
    $completedMaterials = 0;

    foreach ($materials as $material) {
      if (!empty($completedMaterialsMap[(int)$material["id"]])) {
        $completedMaterials++;
      }
    }

    $courseMaterialStats[$cid] = [
      "completed" => $completedMaterials,
      "total" => count($materials),
    ];

    if ((int)($progressMap[$cid]["progress_percent"] ?? 0) >= 100) {
      $completedCount++;
    }
  }
} catch (PDOException $e) {
  error_log("Progress page load failed: " . $e->getMessage());
}

$pageTitle = "E-learn | Progress";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Progress</h2>
      <span class="badge"><?= $completedCount ?> completed</span>
    </div>
    <p style="color:var(--muted); margin-top:10px;">
      Progress is updated automatically when you mark course PDFs as completed.
    </p>

    <div class="grid" style="margin-top:14px;">
      <?php if (!$courses): ?>
        <div class="card">
          <h3 style="margin-top:0;">No enrolled courses yet</h3>
          <p style="color:var(--muted);">Enroll in a course to start tracking progress and completion.</p>
          <a class="btn" href="/e-learn/courses">Browse courses</a>
        </div>
      <?php else: ?>
        <?php foreach ($courses as $course): ?>
          <?php $cid = (int)$course["id"]; ?>
          <?php $progress = (int)($progressMap[$cid]["progress_percent"] ?? 0); ?>
          <?php $completed = $progress >= 100; ?>
          <?php $stats = $courseMaterialStats[$cid] ?? ["completed" => 0, "total" => 0]; ?>
          <div class="card">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <span class="badge"><?= htmlspecialchars((string)$course["category"]) ?></span>
              <span class="badge"><?= htmlspecialchars((string)$course["level"]) ?></span>
              <?php if ($completed): ?>
                <span class="badge">Completed</span>
              <?php endif; ?>
            </div>

            <h3 style="margin:10px 0 0;"><?= htmlspecialchars((string)$course["title"]) ?></h3>
            <p style="margin-top:8px; color:var(--muted);">Current progress: <?= $progress ?>%</p>
            <p style="margin-top:6px; color:var(--muted);">Completed PDFs: <?= (int)$stats["completed"] ?> / <?= (int)$stats["total"] ?></p>

            <div style="height:8px; border-radius:999px; background:rgba(255,255,255,.08); margin-top:10px;">
              <div style="height:100%; border-radius:999px; width:<?= $progress ?>%; background:linear-gradient(90deg, rgba(124,92,255,.65), rgba(35,247,214,.7));"></div>
            </div>

            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:12px;">
              <a class="btn primary" href="<?= htmlspecialchars(elearn_course_href($course)) ?>">Open course</a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>


