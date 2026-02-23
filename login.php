<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";

$error = "";
$rateScope = "user_login";
$rateWait = login_rate_limit_check($rateScope, 5, 200);
$defaultAdminEmail = getenv("DEFAULT_ADMIN_EMAIL") ?: "admin@elearn.com";
$defaultAdminHash = getenv("DEFAULT_ADMIN_PASSWORD_HASH") ?: '$2y$10$VTSr9cPSKjxYtDDtzCUVieKuMR6keSsYiO6MSCr70HKBbDUllI89e';
$nextRaw = $_GET["next"] ?? $_POST["next"] ?? "";
$next = "";
if (is_string($nextRaw) && str_starts_with($nextRaw, "/e-learn/") && !str_contains($nextRaw, "\n") && !str_contains($nextRaw, "\r")) {
  $next = $nextRaw;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();

  if ($rateWait !== null) {
    $error = "Too many login attempts. Try again in " . $rateWait . " seconds.";
  } else {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare("SELECT id, full_name, email, password_hash, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fallback default admin account if no DB user exists for the supplied email.
    if (
      !$user &&
      strcasecmp($email, $defaultAdminEmail) === 0 &&
      $defaultAdminHash !== "" &&
      password_verify($password, $defaultAdminHash)
    ) {
      $user = [
        "id" => 0,
        "full_name" => "Administrator",
        "email" => $defaultAdminEmail,
        "role" => "admin",
      ];
    } elseif (!$user || !password_verify($password, $user["password_hash"])) {
      login_rate_limit_record_failure($rateScope, 200);
      usleep(30000);
      $error = "Invalid email or password.";
    }

    if (!$error) {
      login_rate_limit_clear($rateScope);
      session_regenerate_id(true);
      $_SESSION["user"] = [
        "id" => (int)$user["id"],
        "full_name" => $user["full_name"],
        "email" => $user["email"],
        "role" => $user["role"],
      ];

      $dest = $next !== ""
        ? $next
        : ((($_SESSION["user"]["role"] ?? "") === "admin")
          ? "/e-learn/admin/index.php"
          : ((($_SESSION["user"]["role"] ?? "") === "instructor")
            ? "/e-learn/instructor/index.php"
            : "/e-learn/dashboard.php"));
      header("Location: " . $dest);
      exit;
    }
  }
}

$pageTitle = "E-learn | Login";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:520px;">
    <div class="card">
      <h2 style="margin-top:0;">Login</h2>

      <?php if ($error): ?>
        <p class="badge" style="color:#ffd1d1; border-color:rgba(255,255,255,.18);">
          <?= htmlspecialchars($error) ?>
        </p>
      <?php endif; ?>

      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <?php if ($next !== ""): ?>
          <input type="hidden" name="next" value="<?= htmlspecialchars($next) ?>">
        <?php endif; ?>
        <div style="display:grid; gap:10px; margin-top:14px;">
          <label>
            <span class="badge">Email</span><br>
            <input type="email" name="email" required
              value="<?= htmlspecialchars($_POST["email"] ?? "") ?>"
              style="width:100%; padding:12px; margin-top:6px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
          </label>

          <label>
            <span class="badge">Password</span><br>
            <input type="password" name="password" required
              style="width:100%; padding:12px; margin-top:6px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
          </label>

          <button class="btn primary" type="submit" style="cursor:pointer;">Login</button>
        </div>
      </form>

      <p style="color:var(--muted); margin-bottom:0; margin-top:12px;">
        No account? <a class="btn" href="/e-learn/register.php">Register</a>
      </p>
      <p style="color:var(--muted); margin-bottom:0; margin-top:10px; font-size:13px;">
        Admin can sign in from this page using the configured default admin email/password hash.
      </p>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>
