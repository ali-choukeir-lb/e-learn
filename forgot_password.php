<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/password_reset.php";

ensure_reset_columns($pdo);

$errors  = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();

  $rateWait = login_rate_limit_check("forgot_password", 3, 300);
  if ($rateWait !== null) {
    $errors[] = "Too many requests. Please wait " . $rateWait . " seconds.";
  }

  if (!$errors) {
    $email = trim($_POST["email"] ?? "");
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errors[] = "Please enter a valid email address.";
    }
  }

  if (!$errors) {
    login_rate_limit_record_failure("forgot_password", 300);

    $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
      $token = bin2hex(random_bytes(32));
      $upd = $pdo->prepare("
        UPDATE users
        SET reset_token = ?, reset_token_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR)
        WHERE id = ?
      ");
      $upd->execute([$token, $user["id"]]);

      try {
        send_password_reset_email($user["email"], $user["full_name"], $token);
      } catch (RuntimeException $e) {
        error_log("Forgot-password email failed: " . $e->getMessage());
      }
    }

    $success = "If that email is registered, a password reset link has been sent. Check your inbox.";
  }
}

$pageTitle = "E-learn | Forgot Password";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:520px;">
    <div class="card">
      <h2 style="margin-top:0;">Forgot your password?</h2>

      <?php if ($success): ?>
        <p class="badge" style="color:var(--accent2); border-color:rgba(124,240,214,.4);"><?= htmlspecialchars($success) ?></p>
        <a class="btn" href="/e-learn/login.php" style="margin-top:8px; display:inline-block;">Back to login</a>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="card" style="border-color:rgba(255,255,255,.18); margin-bottom:12px;">
          <ul style="margin:0; padding-left:18px; color:var(--muted);">
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if (!$success): ?>
        <p style="color:var(--muted); margin-top:0;">Enter your email and we'll send a link to reset your password.</p>
        <form method="post" style="margin-top:14px;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <div style="display:grid; gap:10px;">
            <label>
              <span class="badge">Email</span><br>
              <input type="email" name="email" required autocomplete="email" inputmode="email"
                placeholder="Enter your email"
                style="width:100%; padding:12px; margin-top:6px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
            </label>
            <button class="btn primary" type="submit" style="cursor:pointer;">Send reset link</button>
          </div>
        </form>
        <p style="color:var(--muted); margin-bottom:0; margin-top:12px;">
          Remember your password? <a class="btn" href="/e-learn/login.php">Login</a>
        </p>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>
