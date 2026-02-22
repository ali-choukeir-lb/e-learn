<?php
require __DIR__ . "/../security.php";
require_admin();
require __DIR__ . "/../db.php";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) {
  header("Location: /e-learn/admin/users.php");
  exit;
}

$stmt = $pdo->prepare("SELECT id, full_name, email, role, bio, created_at FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
  header("Location: /e-learn/admin/users.php");
  exit;
}

$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();

  $fullName = trim($_POST["full_name"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $role = trim($_POST["role"] ?? "student");
  $bio = trim($_POST["bio"] ?? "");
  $allowedRoles = ["student", "admin"];

  if ($fullName === "") $errors[] = "Full name is required.";
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
  if (!in_array($role, $allowedRoles, true)) $errors[] = "Invalid role selected.";

  if ($id === (int)$_SESSION["user"]["id"] && $role !== "admin") {
    $errors[] = "You cannot remove your own admin role.";
  }

  if (!$errors) {
    try {
      $upd = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, role = ?, bio = ? WHERE id = ?");
      $upd->execute([$fullName, $email, $role, $bio, $id]);
      $success = "User updated successfully.";

      if ($id === (int)$_SESSION["user"]["id"]) {
        $_SESSION["user"]["full_name"] = $fullName;
        $_SESSION["user"]["email"] = $email;
        $_SESSION["user"]["role"] = $role;
      }
    } catch (PDOException $e) {
      if (($e->errorInfo[0] ?? "") === "23000") {
        $errors[] = "Email is already in use by another account.";
      } else {
        error_log("Admin user update failed: " . $e->getMessage());
        $errors[] = "Failed to update user. Please try again.";
      }
    }
  }

  $stmt->execute([$id]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

$pageTitle = "E-learn | Admin - Edit User";
include __DIR__ . "/../header.php";
?>

<section class="section">
  <div class="container" style="max-width:900px;">
    <div class="card">
      <span class="badge">Admin</span>
      <h2 style="margin:10px 0 0;">Edit User #<?= (int)$user["id"] ?></h2>
      <p style="color:var(--muted); margin-top:8px;">Created: <?= htmlspecialchars((string)$user["created_at"]) ?></p>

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
          <span class="badge">Full name</span>
          <input class="input" name="full_name" value="<?= htmlspecialchars($user["full_name"]) ?>" required>
        </label>

        <label>
          <span class="badge">Email</span>
          <input class="input" type="email" name="email" value="<?= htmlspecialchars($user["email"]) ?>" required>
        </label>

        <label>
          <span class="badge">Role</span>
          <select class="input" name="role" required>
            <option value="student" <?= ($user["role"] === "student") ? "selected" : "" ?>>student</option>
            <option value="admin" <?= ($user["role"] === "admin") ? "selected" : "" ?>>admin</option>
          </select>
        </label>

        <label style="grid-column:1/-1;">
          <span class="badge">Bio</span>
          <textarea class="input" name="bio" rows="4"><?= htmlspecialchars($user["bio"] ?? "") ?></textarea>
        </label>

        <div style="grid-column:1/-1; display:flex; gap:10px; flex-wrap:wrap;">
          <button class="btn primary" type="submit" style="cursor:pointer;">Save user</button>
          <a class="btn" href="/e-learn/admin/users.php">Back to users</a>
        </div>
      </form>
    </div>
  </div>
</section>

<?php include __DIR__ . "/../footer.php"; ?>
