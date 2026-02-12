<?php
session_start();

if (!empty($_SESSION["user"]) && ($_SESSION["user"]["role"] ?? "") === "admin") {
  header("Location: /e-learn/admin/index.php");
  exit;
}

if (empty($_SESSION["user"])) {
  header("Location: /e-learn/login.php");
  exit;
}

require __DIR__ . "/includes/db.php";

$pageTitle = "E-learn | Dashboard";

/* Live data from DB */
$coursesCount = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();

$stmt = $pdo->query("SELECT id, title, level FROM courses ORDER BY id DESC LIMIT 3");
$recentCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">

    <div class="dash-hero">
      <div>
        <span class="badge">Dashboard</span>
        <h1 class="dash-title">Welcome back, <?= htmlspecialchars($_SESSION["user"]["full_name"]) ?> 👋</h1>
        <p class="dash-subtitle">Continue learning and manage your courses from one place.</p>

        <div class="dash-actions">
          <a class="btn primary" href="/e-learn/courses.php">Browse Courses</a>
          <a class="btn" href="/e-learn/profile.php">My Profile</a>
        </div>
      </div>

      <div class="dash-stats">
        <div class="stat-card">
          <b><?= $coursesCount ?></b>
          <span>Courses available</span>
        </div>
        <div class="stat-card">
          <b>0</b>
          <span>Enrolled</span>
        </div>
        <div class="stat-card">
          <b>0%</b>
          <span>Progress</span>
        </div>
      </div>
    </div>

    <div class="dash-grid">
      <div class="card">
        <h2 style="margin-top:0;">Quick actions</h2>
        <div class="quick-grid">
          <a class="quick" href="/e-learn/courses.php">
            <div class="quick-icon">📚</div>
            <div>
              <b>Explore courses</b>
              <p>Find your next topic</p>
            </div>
          </a>

          <a class="quick" href="/e-learn/profile.php">
            <div class="quick-icon">👤</div>
            <div>
              <b>Profile</b>
              <p>Update your details</p>
            </div>
          </a>

          <a class="quick" href="/e-learn/logout.php">
            <div class="quick-icon">🚪</div>
            <div>
              <b>Logout</b>
              <p>Sign out safely</p>
            </div>
          </a>
        </div>
      </div>

      <div class="card">
        <h2 style="margin-top:0;">Recent courses</h2>
       

        <div class="mini-list">
          <?php if (!$recentCourses): ?>
            <div class="mini">
              <b>No courses yet</b>
              <span class="badge">Add from Admin</span>
            </div>
          <?php else: ?>
            <?php foreach ($recentCourses as $c): ?>
              <a class="mini" href="/e-learn/course.php?id=<?= (int)$c["id"] ?>">
                <b><?= htmlspecialchars($c["title"]) ?></b>
                <span class="badge"><?= htmlspecialchars($c["level"]) ?></span>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div style="margin-top:12px;">
          <a class="btn" href="/e-learn/courses.php">See all courses</a>
        </div>
      </div>
    </div>

  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>