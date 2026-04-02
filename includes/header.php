<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($pageTitle)) { $pageTitle = "E-learn"; }

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH) ?? "";

$isLoggedIn = !empty($_SESSION["user"]);
$isAdmin = $isLoggedIn && (($_SESSION["user"]["role"] ?? "") === "admin");

/* Links */
$adminLink = $isAdmin ? "/e-learn/admin/index.php" : "/e-learn/admin/login.php";

/* Helpers */
function active_if(bool $cond): string {
  return $cond ? "active" : "";
}

/* Page detection */
$isAdminArea  = (strpos($path, "/e-learn/admin/") === 0);
$isHome       = ($path === "/e-learn/" || $path === "/e-learn/index.php");
$isCourses    = (strpos($path, "/e-learn/courses.php") === 0) || (strpos($path, "/e-learn/course.php") === 0);
$isDashboard  = (strpos($path, "/e-learn/dashboard.php") === 0);
$isProfile    = (strpos($path, "/e-learn/profile.php") === 0);
$isLogin      = (strpos($path, "/e-learn/login.php") === 0);
?>
<!doctype html>
<html lang="en" class="<?= $isHome ? "page-home" : "" ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="/e-learn/assets/css/style.css?v=8">
  <link rel="stylesheet" href="/e-learn/assets/css/home-bg.css?v=3">
</head>
<body>

<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="/e-learn/">E-learn</a>

    <nav class="nav">
      <a class="<?= active_if($isHome) ?>" href="/e-learn/">Home</a>
      <a class="<?= active_if($isCourses) ?>" href="/e-learn/courses.php">Courses</a>

      <?php if ($isLoggedIn): ?>
        <?php if ($isAdmin): ?>
          <a class="<?= active_if($isAdminArea) ?>" href="/e-learn/admin/index.php">Admin</a>
          <button class="nav-link-btn" onclick="openLogoutModal()">Logout</button>
        <?php else: ?>
          <a class="<?= active_if($isDashboard) ?>" href="/e-learn/dashboard.php">Dashboard</a>
          <a class="<?= active_if($isProfile) ?>" href="/e-learn/profile.php">Profile</a>
          <button class="nav-link-btn" onclick="openLogoutModal()">Logout</button>
        <?php endif; ?>
      <?php else: ?>
        <a class="<?= active_if($isLogin) ?>" href="/e-learn/login.php">Login</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<?php if ($isLoggedIn): ?>
<!-- Logout confirmation modal -->
<style>
#logout-modal{
  position:fixed;top:0;left:0;right:0;bottom:0;
  z-index:9999;
  background:rgba(7,10,19,.78);
  backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);
  display:flex;align-items:center;justify-content:center;
  padding:16px;
}
#logout-modal .lm-box{
  background:linear-gradient(145deg,rgba(255,255,255,.10),rgba(255,255,255,.04));
  border:1px solid rgba(255,255,255,.14);
  border-radius:20px;
  padding:40px 32px 30px;
  max-width:400px;width:100%;
  text-align:center;
  box-shadow:0 28px 72px rgba(0,0,0,.6),0 0 0 1px rgba(124,92,255,.14);
  animation:lm-in .22s cubic-bezier(.22,1,.36,1);
}
@keyframes lm-in{from{transform:translateY(20px) scale(.97);opacity:0}to{transform:none;opacity:1}}
#logout-modal .lm-icon{
  display:inline-flex;align-items:center;justify-content:center;
  width:64px;height:64px;border-radius:50%;
  background:rgba(124,92,255,.15);border:1px solid rgba(124,92,255,.3);
  color:#7c5cff;margin-bottom:20px;
}
#logout-modal h2{margin:0 0 10px;font-size:21px;font-weight:700;color:#eef3ff;}
#logout-modal p{margin:0 0 26px;color:#a7b4da;font-size:14px;line-height:1.65;}
#logout-modal .lm-actions{display:flex;gap:12px;}
#logout-modal .lm-actions button{
  flex:1;padding:12px;border-radius:12px;border:1px solid rgba(255,255,255,.14);
  cursor:pointer;font-size:14px;font-weight:500;color:#eef3ff;
  background:rgba(255,255,255,.06);transition:background .15s,transform .15s;
}
#logout-modal .lm-actions button:hover{background:rgba(255,255,255,.11);transform:translateY(-1px);}
#logout-modal .lm-actions button.confirm{
  background:linear-gradient(135deg,rgba(124,92,255,.40),rgba(35,247,214,.20));
  border-color:rgba(124,92,255,.40);
}
#logout-modal .lm-actions button.confirm:hover{
  background:linear-gradient(135deg,rgba(124,92,255,.55),rgba(35,247,214,.30));
}
</style>
<div id="logout-modal" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title" style="display:none;">
  <div class="lm-box">
    <div class="lm-icon">
      <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
    </div>
    <h2 id="logout-modal-title">Sign out?</h2>
    <p>You are about to sign out of your account.<br>Any unsaved progress will be lost.</p>
    <form method="POST" action="/e-learn/logout.php">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <div class="lm-actions">
        <button type="button" onclick="closeLogoutModal()">Cancel</button>
        <button type="submit" class="confirm">Yes, sign out</button>
      </div>
    </form>
  </div>
</div>

<script>
function openLogoutModal() {
  var m = document.getElementById('logout-modal');
  m.style.display = 'flex';
  document.body.style.overflow = 'hidden';
  m.querySelector('.confirm').focus();
}
function closeLogoutModal() {
  document.getElementById('logout-modal').style.display = 'none';
  document.body.style.overflow = '';
}
document.getElementById('logout-modal').addEventListener('click', function(e) {
  if (e.target === this) closeLogoutModal();
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeLogoutModal();
});
</script>
<?php endif; ?>

<main>