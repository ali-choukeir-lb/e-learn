<?php
require __DIR__ . "/../security.php";
require_admin();
require __DIR__ . "/../db.php";

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $action = $_POST["action"] ?? "";

  if ($action === "delete_user") {
    $id = (int)($_POST["id"] ?? 0);

    $check = $pdo->prepare("SELECT id, role FROM users WHERE id = ? LIMIT 1");
    $check->execute([$id]);
    $target = $check->fetch(PDO::FETCH_ASSOC);

    if (!$target) {
      $error = "User not found.";
    } elseif (($target["role"] ?? "") === "admin") {
      $error = "Admin accounts cannot be managed from this panel.";
    } elseif ($id === (int)$_SESSION["user"]["id"]) {
      $error = "You cannot delete your own account from here.";
    } else {
      $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role <> 'admin'");
      $stmt->execute([$id]);
      $success = $stmt->rowCount() > 0 ? "User deleted." : "No user was deleted.";
    }
  }
}

$pageTitle = "E-learn | Admin - Users";
include __DIR__ . "/../header.php";

$users = $pdo->query("
  SELECT id, full_name, email, role, created_at
  FROM users
  WHERE role <> 'admin'
  ORDER BY id DESC
")->fetchAll();
?>

<section class="section">
  <div class="container">
    <div class="card">
      <span class="badge">Admin</span>
      <h2 style="margin:10px 0 0;">Manage Users</h2>

      <?php if ($success): ?>
        <div class="alert success" style="margin-top:12px;"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert error" style="margin-top:12px;"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <div class="card" style="margin-top:14px;">
        <p style="color:var(--muted); margin-top:0;">Admin accounts are excluded from this list.</p>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
                <tr>
                  <td><?= (int)$u["id"] ?></td>
                  <td><?= htmlspecialchars($u["full_name"]) ?></td>
                  <td><?= htmlspecialchars($u["email"]) ?></td>
                  <td><?= htmlspecialchars((string)$u["role"]) ?></td>
                  <td style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a class="btn" href="/e-learn/admin/user_edit.php?id=<?= (int)$u["id"] ?>">Edit</a>

                    <form method="post" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete_user">
                      <input type="hidden" name="id" value="<?= (int)$u["id"] ?>">
                      <button class="btn" type="submit" style="cursor:pointer; border-color:rgba(255,120,120,.35);">
                        Delete
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$users): ?>
                <tr><td colspan="5" style="color:var(--muted);">No non-admin users found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div style="margin-top:12px;">
          <a class="btn" href="/e-learn/admin/index.php">Back to admin</a>
        </div>
      </div>

    </div>
  </div>
</section>

<?php include __DIR__ . "/../footer.php"; ?>
