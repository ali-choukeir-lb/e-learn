<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";

$token = trim($_GET["token"] ?? "");
$verified = false;
$expired  = false;
$invalid  = false;

if ($token === "" || strlen($token) !== 64) {
  $invalid = true;
} else {
  $stmt = $pdo->prepare("SELECT id FROM users WHERE verify_token = ? AND verify_token_expires > NOW() AND email_verified = 0");
  $stmt->execute([$token]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($row) {
    $upd = $pdo->prepare("UPDATE users SET email_verified = 1, verify_token = NULL, verify_token_expires = NULL WHERE id = ?");
    $upd->execute([$row["id"]]);
    $verified = true;
  } else {
    // Check if token existed but expired
    $chk = $pdo->prepare("SELECT email_verified FROM users WHERE verify_token = ?");
    $chk->execute([$token]);
    $chkRow = $chk->fetch(PDO::FETCH_ASSOC);
    $expired = ($chkRow !== false && !(bool)$chkRow["email_verified"]);
    $invalid = !$expired;
  }
}

$pageTitle = "E-learn | Verify Email";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:520px;">
    <div class="card">

      <?php if ($verified): ?>
        <h2 style="margin-top:0;">Email verified!</h2>
        <p>Your email address has been confirmed. You can now log in to your account.</p>
        <a class="btn primary" href="/e-learn/login.php">Go to login</a>

      <?php elseif ($expired): ?>
        <h2 style="margin-top:0;">Link expired</h2>
        <p style="color:var(--muted);">This verification link has expired (links are valid for 24 hours).</p>
        <a class="btn primary" href="/e-learn/resend_verify.php">Resend verification email</a>

      <?php else: ?>
        <h2 style="margin-top:0;">Invalid link</h2>
        <p style="color:var(--muted);">This verification link is not valid or has already been used.</p>
        <div class="cta-row" style="margin-top:14px;">
          <a class="btn primary" href="/e-learn/login.php">Go to login</a>
          <a class="btn" href="/e-learn/resend_verify.php">Resend verification email</a>
        </div>
      <?php endif; ?>

    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>
