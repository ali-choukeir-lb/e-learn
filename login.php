<?php
session_start();
require __DIR__ . "/includes/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST["email"] ?? "");
  $password = $_POST["password"] ?? "";

  $stmt = $pdo->prepare("SELECT id, full_name, email, password_hash, role FROM users WHERE email = ?");
  $stmt->execute([$email]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$user || !password_verify($password, $user["password_hash"])) {
    $error = "Invalid email or password.";
  } else {
    $_SESSION["user"] = [
      "id" => (int)$user["id"],
      "full_name" => $user["full_name"],
      "email" => $user["email"],
      "role" => $user["role"],
    ];

    header("Location: /e-learn/dashboard.php");
    exit;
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
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>