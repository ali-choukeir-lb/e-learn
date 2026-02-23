<?php
require __DIR__ . "/includes/security.php";

$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $name = trim($_POST["name"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $message = trim($_POST["message"] ?? "");

  if ($name === "") $errors[] = "Name is required.";
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
  if ($message === "") $errors[] = "Message is required.";

  if (!$errors) {
    $success = "Thanks. Your message has been received.";
    error_log("Contact message from {$email}: " . substr($message, 0, 500));
  }
}

$pageTitle = "E-learn | Contact";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:900px;">
    <div class="card">
      <span class="badge">Contact</span>
      <h2 style="margin:10px 0 0;">Get in touch</h2>
      <p style="color:var(--muted);">Questions about courses, accounts, or partnerships.</p>

      <?php if ($success): ?>
        <div class="alert success" style="margin-top:12px;"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert error" style="margin-top:12px;">
          <ul style="margin:0; padding-left:18px;">
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" class="form-grid" style="margin-top:12px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label>
          <span class="badge">Name</span>
          <input class="input" name="name" value="<?= htmlspecialchars($_POST["name"] ?? "") ?>" required>
        </label>

        <label>
          <span class="badge">Email</span>
          <input class="input" type="email" name="email" value="<?= htmlspecialchars($_POST["email"] ?? "") ?>" required>
        </label>

        <label style="grid-column:1/-1;">
          <span class="badge">Message</span>
          <textarea class="input" name="message" rows="6" required><?= htmlspecialchars($_POST["message"] ?? "") ?></textarea>
        </label>

        <div style="grid-column:1/-1; display:flex; gap:10px; flex-wrap:wrap;">
          <button class="btn primary" type="submit" style="cursor:pointer;">Send message</button>
          <a class="btn" href="/e-learn/faq.php">Visit FAQ</a>
        </div>
      </form>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>

