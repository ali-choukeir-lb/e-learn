<?php
require __DIR__ . "/../security.php";
require_admin();
require __DIR__ . "/../db.php";

$pageTitle = "E-learn | Admin";
$usersCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role <> 'admin'")->fetchColumn();
$coursesCount = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();

include __DIR__ . "/../header.php";
?>

<section class="section">
  <div class="container">
    <div class="card">
      <span class="badge">Admin Panel</span>
      <h2 style="margin:10px 0 0;">Overview</h2>
      <p style="color:var(--muted); margin-top:8px;">Manage courses, users, and platform data.</p>

      <div class="grid" style="margin-top:14px;">
        <div class="card">
          <span class="badge">Users</span>
          <h3 style="margin:10px 0 0;"><?= $usersCount ?></h3>
          <p style="color:var(--muted);">Total non-admin users</p>
          <a class="btn" href="/e-learn/admin/users.php">Manage users</a>
        </div>

        <div class="card">
          <span class="badge">Courses</span>
          <h3 style="margin:10px 0 0;"><?= $coursesCount ?></h3>
          <p style="color:var(--muted);">Total available courses</p>
          <a class="btn" href="/e-learn/admin/courses.php">Manage courses</a>
        </div>

        <div class="card">
          <span class="badge">Quick</span>
          <h3 style="margin:10px 0 0;">More</h3>
          <form method="post" action="/e-learn/logout.php" style="margin-top:12px;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <button class="btn" type="submit" style="cursor:pointer;">Logout</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . "/../footer.php"; ?>
