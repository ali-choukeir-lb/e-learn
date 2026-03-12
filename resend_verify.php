<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/email.php";

$errors  = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();

  // Simple rate-limit: one resend per 60 seconds per session
  $lastResend = $_SESSION["_resend_verify_at"] ?? 0;
  if (time() - $lastResend < 60) {
    $errors[] = "Please wait " . (60 - (time() - $lastResend)) . " seconds before requesting another email.";
  }

  if (!$errors) {
    $email = trim($_POST["email"] ?? "");
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errors[] = "Please enter a valid email address.";
    }
  }

  if (!$errors) {
    $stmt = $pdo->prepare("SELECT id, full_name, email_verified FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || (bool)$user["email_verified"]) {
      // Don't reveal whether the email exists or is already verified
      $success = "If that email is registered and unverified, a new link has been sent.";
    } else {
      $token = bin2hex(random_bytes(32));
      $upd = $pdo->prepare("UPDATE users SET verify_token = ?, verify_token_expires = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id = ?");
      $upd->execute([$token, $user["id"]]);

      try {
        send_verification_email($email, $user["full_name"], $token);
        $_SESSION["_resend_verify_at"] = time();
        $success = "Verification email sent! Check your inbox.";
      } catch (RuntimeException $e) {
        $errors[] = "Could not send email. Please try again later.";
      }
    }
  }
}

$pageTitle = "E-learn | Resend Verification";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:520px;">
    <div class="card">
      <h2 style="margin-top:0;">Resend verification email</h2>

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
        <p style="color:var(--muted); margin-top:0;">Enter your registered email and we'll send a new verification link.</p>
        <form method="post" style="margin-top:14px;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <div style="display:grid; gap:10px;">
            <label>
              <span class="badge">Email</span><br>
              <input type="email" name="email" required autocomplete="email"
                placeholder="Enter your email"
                style="width:100%; padding:12px; margin-top:6px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
            </label>
            <button class="btn primary" type="submit" style="cursor:pointer;">Send verification email</button>
          </div>
        </form>
        <p style="color:var(--muted); margin-bottom:0; margin-top:12px;">
          Already verified? <a class="btn" href="/e-learn/login.php">Login</a>
        </p>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>
