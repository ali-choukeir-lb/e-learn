<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

$error = "";
$rateScope = "user_login";
$rateWait = login_rate_limit_check($rateScope, 5, 200);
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

    $stmt = $pdo->prepare("SELECT id, full_name, email, password_hash, role, email_verified FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user["password_hash"])) {
      login_rate_limit_record_failure($rateScope, 200);
      usleep(30000);
      $error = "Invalid email or password.";
    }

    if (!$error && !(bool)($user["email_verified"] ?? false)) {
      $error = "unverified";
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
          : "/e-learn/dashboard.php");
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

      <?php if ($error === "unverified"): ?>
        <div class="card" style="border-color:rgba(255,200,100,.3); margin-bottom:12px;">
          <p style="margin:0 0 8px; color:var(--muted);">Please verify your email before logging in.</p>
          <a class="btn" href="/e-learn/resend_verify.php">Resend verification email</a>
        </div>
      <?php elseif ($error): ?>
        <p class="badge" style="color:#ffd1d1; border-color:rgba(255,255,255,.18);">
          <?= htmlspecialchars($error) ?>
        </p>
      <?php endif; ?>

      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <?php if ($next !== ""): ?>
          <input type="hidden" name="next" value="<?= htmlspecialchars($next) ?>">
        <?php endif; ?>
        <div style="display:grid; gap:10px; margin-top:14px;">
          <label>
            <span class="badge">Email</span><br>
            <input id="login-email" type="email" name="email" required autocomplete="email" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" readonly
              placeholder="Enter your email"
              style="width:100%; padding:12px; margin-top:6px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
          </label>

          <label>
            <span class="badge">Password</span><br>
            <div style="position:relative; margin-top:6px;">
              <input id="login-password" type="password" name="password" required autocomplete="current-password" readonly
                placeholder="Enter your password"
                style="width:100%; padding:12px 44px 12px 12px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
              <button id="toggle-password-btn" type="button" aria-label="Show password" title="Show password"
                style="position:absolute; right:8px; top:50%; transform:translateY(-50%); width:30px; height:30px; border-radius:8px; border:1px solid rgba(255,255,255,.16); background:rgba(255,255,255,.08); color:var(--text); display:grid; place-items:center; cursor:pointer; padding:0;">
                <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
              </button>
            </div>
          </label>

          <button class="btn primary" type="submit" style="cursor:pointer;">Continue</button>
        </div>
      </form>

      <p style="color:var(--muted); margin-bottom:0; margin-top:12px;">
        No account? <a class="btn" href="/e-learn/register.php">Register</a>
      </p>
      <p style="color:var(--muted); margin-bottom:0; margin-top:6px;">
        Forgot your password? <a class="btn" href="/e-learn/forgot_password.php">Reset it</a>
      </p>
    </div>
  </div>
</section>

<script>
  (function () {
    var emailInput = document.getElementById("login-email");
    var passwordInput = document.getElementById("login-password");
    var toggleBtn = document.getElementById("toggle-password-btn");
    if (!emailInput || !passwordInput || !toggleBtn) return;

    function unlockInputs() {
      emailInput.removeAttribute("readonly");
      passwordInput.removeAttribute("readonly");
    }

    function clearCredentials() {
      emailInput.value = "";
      passwordInput.value = "";
    }

    // Prevent cached/autofilled credentials from remaining after logout/back navigation.
    clearCredentials();
    unlockInputs();
    setTimeout(clearCredentials, 60);
    setTimeout(clearCredentials, 220);
    window.addEventListener("pageshow", clearCredentials);

    emailInput.addEventListener("focus", unlockInputs);
    passwordInput.addEventListener("focus", unlockInputs);

    toggleBtn.addEventListener("click", function () {
      var showing = passwordInput.type === "text";
      passwordInput.type = showing ? "password" : "text";
      toggleBtn.setAttribute("aria-label", showing ? "Show password" : "Hide password");
      toggleBtn.setAttribute("title", showing ? "Show password" : "Hide password");
    });

    var form = document.querySelector("form[method='post']");
    if (form) {
      form.addEventListener("submit", function () {
        var btn = form.querySelector("button[type='submit']");
        if (btn) { btn.disabled = true; btn.textContent = "Signing in\u2026"; }
      });
    }
  })();
</script>

<?php include __DIR__ . "/includes/footer.php"; ?>
