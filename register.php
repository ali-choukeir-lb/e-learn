<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/email.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $full_name = trim($_POST["full_name"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $password = $_POST["password"] ?? "";

  if ($full_name === "") $errors[] = "Full name is required.";
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
  if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters.";

  if (!$errors) {
    $hash  = password_hash($password, PASSWORD_DEFAULT);
    $token = bin2hex(random_bytes(32));

    try {
      $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)");
      $stmt->execute([$full_name, $email, $hash]);
      $newId = (int)$pdo->lastInsertId();

      $upd = $pdo->prepare("UPDATE users SET verify_token = ?, verify_token_expires = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id = ?");
      $upd->execute([$token, $newId]);

      try {
        send_verification_email($email, $full_name, $token);
        $success = "Account created! Check your email to verify it, then log in.";
      } catch (RuntimeException $mailErr) {
        $success = "Account created, but we could not send the verification email (" . htmlspecialchars($mailErr->getMessage()) . "). Use the <a href='/e-learn/resend_verify.php'>resend page</a> to try again.";
      }
    } catch (PDOException $e) {
      if (($e->errorInfo[0] ?? "") === "23000") {
        $errors[] = "This email is already registered.";
      } else {
        error_log("Registration failed: " . $e->getMessage());
        $errors[] = "Registration failed. Please try again.";
      }
    }
  }
}

$pageTitle = "E-learn | Register";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:520px;">
    <div class="card">
      <h2 style="margin-top:0;">Create account</h2>

      <?php if ($success): ?>
        <p class="badge" style="color:var(--accent2); border-color:rgba(124,240,214,.4);"><?= $success ?></p>
        <a class="btn" href="/e-learn/login.php" style="margin-top:8px; display:inline-block;">Go to login</a>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="card" style="border-color:rgba(255,255,255,.18); margin-top:12px;">
          <ul style="margin:0; padding-left:18px; color:var(--muted);">
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if (!$success): ?>
        <form method="post" style="margin-top:14px;" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <div style="display:grid; gap:10px;">
            <label>
              <span class="badge">Full name</span><br>
              <input id="register-full-name" name="full_name" required autocomplete="name" autocapitalize="words" autocorrect="off" spellcheck="false" readonly
                placeholder="Enter your full name"
                style="width:100%; padding:12px; margin-top:6px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
            </label>

            <label>
              <span class="badge">Email</span><br>
              <input id="register-email" type="email" name="email" required autocomplete="email" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" readonly
                placeholder="Enter your email"
                style="width:100%; padding:12px; margin-top:6px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
            </label>

            <label>
              <span class="badge">Password</span><br>
              <div style="position:relative; margin-top:6px;">
                <input id="register-password" type="password" name="password" required autocomplete="new-password" readonly
                  placeholder="Enter your password"
                  style="width:100%; padding:12px 44px 12px 12px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
                <button id="toggle-register-password-btn" type="button" aria-label="Show password" title="Show password"
                  style="position:absolute; right:8px; top:50%; transform:translateY(-50%); width:30px; height:30px; border-radius:8px; border:1px solid rgba(255,255,255,.16); background:rgba(255,255,255,.08); color:var(--text); display:grid; place-items:center; cursor:pointer; padding:0;">
                  <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                </button>
              </div>
            </label>

            <button class="btn primary" type="submit" style="cursor:pointer;">Register</button>
          </div>
        </form>

        <p style="color:var(--muted); margin-bottom:0; margin-top:12px;">
          Already have an account? <a class="btn" href="/e-learn/login.php">Login</a>
        </p>
      <?php endif; ?>
    </div>
  </div>
</section>

<script>
  (function () {
    var fullNameInput = document.getElementById("register-full-name");
    var emailInput = document.getElementById("register-email");
    var passwordInput = document.getElementById("register-password");
    var toggleBtn = document.getElementById("toggle-register-password-btn");
    if (!fullNameInput || !emailInput || !passwordInput || !toggleBtn) return;

    function unlockInputs() {
      fullNameInput.removeAttribute("readonly");
      emailInput.removeAttribute("readonly");
      passwordInput.removeAttribute("readonly");
    }

    function clearCredentials() {
      fullNameInput.value = "";
      emailInput.value = "";
      passwordInput.value = "";
    }

    clearCredentials();
    unlockInputs();
    setTimeout(clearCredentials, 60);
    setTimeout(clearCredentials, 220);
    window.addEventListener("pageshow", clearCredentials);

    fullNameInput.addEventListener("focus", unlockInputs);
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
        if (btn) { btn.disabled = true; btn.textContent = "Creating account\u2026"; }
      });
    }
  })();
</script>

<?php include __DIR__ . "/includes/footer.php"; ?>
