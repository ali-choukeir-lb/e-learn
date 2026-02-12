<?php
session_start();
require __DIR__ . "/../includes/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST["email"] ?? "");
  $password = $_POST["password"] ?? "";

  $stmt = $pdo->prepare("SELECT id, full_name, email, password_hash, role FROM users WHERE email = ?");
  $stmt->execute([$email]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$user || $user["role"] !== "admin" || !password_verify($password, $user["password_hash"])) {
    $error = "Invalid admin credentials.";
  } else {
    $_SESSION["user"] = [
      "id" => (int)$user["id"],
      "full_name" => $user["full_name"],
      "email" => $user["email"],
      "role" => $user["role"],
    ];
    header("Location: /e-learn/admin/index.php");
    exit;
  }
}

$pageTitle = "E-learn | Admin Login";
include __DIR__ . "/../includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:520px;">
    <div class="card">
      <span class="badge">Admin</span>
      <h2 style="margin-top:10px;">Admin Login</h2>

      <?php if ($error): ?>
        <div class="alert error" style="margin-top:12px;"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" style="margin-top:14px;">
        <div style="display:grid; gap:10px;">
          <label>
            <span class="badge">Email</span>
            <input class="input" type="email" name="email" required>
          </label>

          <label>
            <span class="badge">Password</span>
            <input class="input" type="password" name="password" required>
          </label>

          <button class="btn primary" type="submit" style="cursor:pointer;">Login as Admin</button>
        </div>
      </form>

      <p style="color:var(--muted); margin-bottom:0; margin-top:12px;">
        Back to <a class="btn" href="/e-learn/">Website</a>
      </p>
    </div>
  </div>
</section>

<?php include __DIR__ . "/../includes/footer.php"; ?>