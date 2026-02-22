<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";

$pageTitle = "E-learn | Register";
include __DIR__ . "/includes/header.php";

$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $full_name = trim($_POST["full_name"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $password = $_POST["password"] ?? "";

  if ($full_name === "") $errors[] = "Full name is required.";
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
  if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";

  if (!$errors) {
    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
      $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)");
      $stmt->execute([$full_name, $email, $hash]);
      $success = "Account created! You can now log in.";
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
?>

<section class="section">
  <div class="container" style="max-width:520px;">
    <div class="card">
      <h2 style="margin-top:0;">Create account</h2>

      <?php if ($success): ?>
        <p class="badge" style="color:var(--accent2); border-color:rgba(124,240,214,.4);"><?= htmlspecialchars($success) ?></p>
        <a class="btn primary" href="/e-learn/login.php">Go to login</a>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="card" style="border-color:rgba(255,255,255,.18); margin-top:12px;">
          <ul style="margin:0; padding-left:18px; color:var(--muted);">
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" style="margin-top:14px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <div style="display:grid; gap:10px;">
          <label>
            <span class="badge">Full name</span><br>
            <input name="full_name" required
              value="<?= htmlspecialchars($_POST["full_name"] ?? "") ?>"
              style="width:100%; padding:12px; margin-top:6px; border-radius:12px; border:1px solid var(--line); background:rgba(255,255,255,.04); color:var(--text);">
          </label>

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

          <button class="btn primary" type="submit" style="cursor:pointer;">Register</button>
        </div>
      </form>

      <p style="color:var(--muted); margin-bottom:0; margin-top:12px;">
        Already have an account? <a class="btn" href="/e-learn/login.php">Login</a>
      </p>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>
