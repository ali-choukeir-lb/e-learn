<?php
require __DIR__ . "/../includes/security.php";
require_admin();
require __DIR__ . "/../includes/db.php";

$id = (int)($_GET["id"] ?? 0);

$stmt = $pdo->prepare("SELECT id, full_name, email, role FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
  header("Location: /e-learn/admin/users.php");
  exit;
}

$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $action = $_POST["action"] ?? "";

  if ($action === "update_user") {
    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $role = $_POST["role"] ?? "student";

    if ($name === "") $errors[] = "Name is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (!in_array($role, ["student","instructor","admin"], true)) $errors[] = "Invalid role.";

    // unique email check
    if (!$errors) {
      $chk = $pdo->prepare("SELECT id FROM users WHERE email=? AND id<>?");
      $chk->execute([$email, $id]);
      if ($chk->fetch()) $errors[] = "Email already used by another user.";
    }

    if (!$errors) {
      $upd = $pdo->prepare("UPDATE users SET full_name=?, email=?, role=? WHERE id=?");
      $upd->execute([$name, $email, $role, $id]);
      $success = "User updated.";
    }
  }

  if ($action === "reset_password") {
    $new = $_POST["new_password"] ?? "";
    if (strlen($new) < 8) $errors[] = "New password must be at least 8 characters.";
    if (!$errors) {
      $hash = password_hash($new, PASSWORD_DEFAULT);
      $upd = $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?");
      $upd->execute([$hash, $id]);
      $success = "Password reset successfully.";
    }
  }

  // reload
  $stmt->execute([$id]);
  $user = $stmt->fetch();
}

$pageTitle = "E-learn | Admin - Edit User";
include __DIR__ . "/../includes/header.php";
?>

<section class="section">
  <div class="container" style="max-width:900px;">
    <div class="card">
      <span class="badge">Admin</span>
      <h2 style="margin:10px 0 0;">Edit User</h2>

      <?php if ($success): ?><div class="alert success" style="margin-top:12px;"><?= htmlspecialchars($success) ?></div><?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert error" style="margin-top:12px;">
          <ul style="margin:0; padding-left:18px;">
            <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="card" style="margin-top:14px;">
        <h3 style="margin-top:0;">Account info</h3>

        <form method="post" class="form-grid">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="update_user">

          <label>
            <span class="badge">Full name</span>
            <input class="input" name="full_name" value="<?= htmlspecialchars($user["full_name"]) ?>" required>
          </label>

          <label>
            <span class="badge">Email</span>
            <input class="input" type="email" name="email" value="<?= htmlspecialchars($user["email"]) ?>" required>
          </label>

          <label>
            <span class="badge">Role</span>
            <select class="input" name="role">
              <option value="student" <?= $user["role"] === "student" ? "selected" : "" ?>>student</option>
              <option value="instructor" <?= $user["role"] === "instructor" ? "selected" : "" ?>>instructor</option>
              <option value="admin" <?= $user["role"] === "admin" ? "selected" : "" ?>>admin</option>
            </select>
          </label>

          <div style="grid-column:1/-1; display:flex; gap:10px; flex-wrap:wrap;">
            <button class="btn primary" type="submit" style="cursor:pointer;">Save</button>
            <a class="btn" href="/e-learn/admin/users.php">Back</a>
          </div>
        </form>
      </div>

      <div class="card" style="margin-top:14px;">
        <h3 style="margin-top:0;">Reset password</h3>
        <form method="post" class="form-grid">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="action" value="reset_password">

          <label style="grid-column:1/-1;">
            <span class="badge">New password</span>
            <input class="input" type="password" name="new_password" required>
          </label>

          <div style="grid-column:1/-1;">
            <button class="btn" type="submit" style="cursor:pointer;">Reset password</button>
          </div>
        </form>
      </div>

    </div>
  </div>
</section>

<?php include __DIR__ . "/../includes/footer.php"; ?>
