<?php
require_once __DIR__ . "/security.php";
if (!isset($pageTitle)) { $pageTitle = "E-learn"; }

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH) ?? "";

$isLoggedIn = !empty($_SESSION["user"]);
$isAdmin = $isLoggedIn && (($_SESSION["user"]["role"] ?? "") === "admin");
$isInstructor = $isLoggedIn && (($_SESSION["user"]["role"] ?? "") === "instructor");

/* Helpers */
function active_if(bool $cond): string {
  return $cond ? "active" : "";
}

/* Page detection */
$isAdminArea  = (strpos($path, "/e-learn/admin/") === 0);
$isHome       = ($path === "/e-learn/" || $path === "/e-learn/index.php");
$isCourses    = (strpos($path, "/e-learn/courses.php") === 0) || (strpos($path, "/e-learn/course.php") === 0) || ($path === "/e-learn/courses") || (strpos($path, "/e-learn/courses/") === 0);
$isCategories = (strpos($path, "/e-learn/categories.php") === 0) || ($path === "/e-learn/categories") || (strpos($path, "/e-learn/categories/") === 0);
$isDashboard  = (strpos($path, "/e-learn/dashboard.php") === 0);
$isMyCourses  = (strpos($path, "/e-learn/my-courses.php") === 0);
$isWishlist   = (strpos($path, "/e-learn/wishlist.php") === 0);
$isProgress   = (strpos($path, "/e-learn/progress.php") === 0);
$isOrders     = (strpos($path, "/e-learn/orders.php") === 0);
$isAssess     = (strpos($path, "/e-learn/assessments.php") === 0);
$isNotify     = (strpos($path, "/e-learn/notifications.php") === 0);
$isInstructorArea = (strpos($path, "/e-learn/instructor/") === 0);
$isProfile    = (strpos($path, "/e-learn/profile.php") === 0);
$isLogin      = (strpos($path, "/e-learn/login.php") === 0);
?>
<!doctype html>
<html lang="en" class="<?= $isHome ? "page-home" : "" ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="/e-learn/assets/css/style.css?v=10">
  <link rel="stylesheet" href="/e-learn/assets/css/home-bg.css?v=2">
</head>
<body>

<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="/e-learn/">E-learn</a>

    <nav class="nav">
      <a class="<?= active_if($isHome) ?>" href="/e-learn/">Home</a>
      <a class="<?= active_if($isCourses) ?>" href="/e-learn/courses">Courses</a>
      <a class="<?= active_if($isCategories) ?>" href="/e-learn/categories">Categories</a>

      <?php if ($isLoggedIn): ?>
        <?php if ($isAdmin): ?>
          <a class="<?= active_if($isAdminArea) ?>" href="/e-learn/admin/index.php">Admin Panel</a>
          <a class="<?= active_if($isInstructorArea) ?>" href="/e-learn/instructor/index.php">Instructor</a>
          <form method="post" action="/e-learn/logout.php" style="display:inline; margin:0;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <button type="submit" class="nav-link-btn">Logout</button>
          </form>
        <?php else: ?>
          <a class="<?= active_if($isDashboard) ?>" href="/e-learn/dashboard.php">Dashboard</a>
          <a class="<?= active_if($isMyCourses) ?>" href="/e-learn/my-courses.php">My Courses</a>
          <a class="<?= active_if($isWishlist) ?>" href="/e-learn/wishlist.php">Wishlist</a>
          <a class="<?= active_if($isProgress) ?>" href="/e-learn/progress.php">Progress</a>
          <a class="<?= active_if($isAssess) ?>" href="/e-learn/assessments.php">Assessments</a>
          <a class="<?= active_if($isOrders) ?>" href="/e-learn/orders.php">Billing</a>
          <a class="<?= active_if($isNotify) ?>" href="/e-learn/notifications.php">Notifications</a>
          <?php if ($isInstructor): ?>
            <a class="<?= active_if($isInstructorArea) ?>" href="/e-learn/instructor/index.php">Instructor</a>
          <?php endif; ?>
          <a class="<?= active_if($isProfile) ?>" href="/e-learn/profile.php">Profile</a>
          <form method="post" action="/e-learn/logout.php" style="display:inline; margin:0;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <button type="submit" class="nav-link-btn">Logout</button>
          </form>
        <?php endif; ?>
      <?php else: ?>
        <a class="<?= active_if($isLogin) ?>" href="/e-learn/login.php">Login</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main>
