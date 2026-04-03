<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/password_reset.php";

ensure_reset_columns($pdo);

$errors  = [];
$success = false;
$expired = false;
$invalid = false;

$token = trim($_GET["token"] ?? $_POST["token"] ?? "");

if ($token === "" || strlen($token) !== 64 || !ctype_xdigit($token)) {
  $invalid = true;
}

$user = null;

if (!$invalid) {
  $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE reset_token = ? AND reset_token_expires > NOW()");
  $stmt->execute([$token]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$user) {
    $chk = $pdo->prepare("SELECT id FROM users WHERE reset_token = ?");
    $chk->execute([$token]);
    $expired = (bool)$chk->fetch();
    $invalid = !$expired;
  }
}

if (!$invalid && !$expired && $user && $_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();

  $pw1 = $_POST["password"] ?? "";
  $pw2 = $_POST["confirm_password"] ?? "";

  if (strlen($pw1) < 8) $errors[] = "Password must be at least 8 characters.";
  if ($pw1 !== $pw2)     $errors[] = "Passwords do not match.";

  if (!$errors) {
    $hash = password_hash($pw1, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?");
    $upd->execute([$hash, $user["id"]]);
    $success = true;
  }
}

$pageTitle = "E-learn | Reset Password";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:520px;">
    <div class="card">

      <?php if ($success): ?>
        <h2 style="margin-top:0;">Password reset!</h2>
        <p style="color:var(--muted);">Your password has been changed. You can now log in.</p>
        <a class="btn primary" href="/e-learn/login.php" style="display:inline-block;">Go to login</a>

      <?php elseif ($expired): ?>
        <h2 style="margin-top:0;">Link expired</h2>
        <p style="color:var(--muted);">This reset link has expired (links are valid for 1 hour).</p>
        <a class="btn primary" href="/e-learn/forgot_password.php" style="display:inline-block;">Request a new link</a>

      <?php elseif ($invalid): ?>
        <h2 style="margin-top:0;">Invalid link</h2>
        <p style="color:var(--muted);">This reset link is not valid or has already been used.</p>
        <a class="btn primary" href="/e-learn/forgot_password.php" style="display:inline-block;">Request a new link</a>

      <?php else: ?>
        <h2 style="margin-top:0;">Choose a new password</h2>

        <?php if ($errors): ?>
          <div class="card" style="border-color:rgba(255,255,255,.18); margin-bottom:12px;">
            <ul style="margin:0; padding-left:18px; color:var(--muted);">
              <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" style="margin-top:14px;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
          <div style="display:grid; gap:10px;">
            <label>
              <span class="badge">New password</span><br>
              <div style="position:relative; margin-top:6px;">
                <input id="reset-password" type="password" name="password" required autocomplete="new-password"
                  placeholder="At least 8 characters"
                  style="width:100%; padding:12px 44px 12px 12px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
                <button id="toggle-reset-password-btn" type="button" aria-label="Show password" title="Show password"
                  style="position:absolute; right:8px; top:50%; transform:translateY(-50%); width:30px; height:30px; border-radius:8px; border:1px solid rgba(255,255,255,.16); background:rgba(255,255,255,.08); color:var(--text); display:grid; place-items:center; cursor:pointer; padding:0;">
                  <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                </button>
              </div>
            </label>

            <label>
              <span class="badge">Confirm password</span><br>
              <input type="password" name="confirm_password" required autocomplete="new-password"
                placeholder="Re-enter your password"
                style="width:100%; padding:12px; margin-top:6px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
            </label>

            <button class="btn primary" type="submit" style="cursor:pointer;">Reset password</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<script>
  (function () {
    var passwordInput = document.getElementById("reset-password");
    var toggleBtn = document.getElementById("toggle-reset-password-btn");
    if (!passwordInput || !toggleBtn) return;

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
        if (btn) { btn.disabled = true; btn.textContent = "Resetting\u2026"; }
      });
    }
  })();
</script>

<?php include __DIR__ . "/includes/footer.php"; ?>
