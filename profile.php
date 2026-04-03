<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";

if (!empty($_SESSION["user"]) && ($_SESSION["user"]["role"] ?? "") === "admin") {
  header("Location: /e-learn/admin/index.php");
  exit;
}

if (empty($_SESSION["user"])) {
  header("Location: /e-learn/login.php");
  exit;
}

if (empty($_SESSION["csrf_token"])) {
  $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$userId = (int)$_SESSION["user"]["id"];
$errors = [];
$success = "";

/* Load user fresh from DB (so profile always shows latest data) */
$stmt = $pdo->prepare("SELECT id, full_name, email, role, created_at, bio, password_hash FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
  session_destroy();
  header("Location: /e-learn/login.php");
  exit;
}

function csrf_ok(): bool {
  return isset($_POST["csrf_token"], $_SESSION["csrf_token"]) &&
         hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_ok()) {
    $errors[] = "Security token expired. Refresh the page and try again.";
  } else {
    $action = $_POST["action"] ?? "";

    /* Update profile */
    if ($action === "update_profile") {
      $full_name = trim($_POST["full_name"] ?? "");
      $email = trim($_POST["email"] ?? "");
      $bio = trim($_POST["bio"] ?? "");

      if ($full_name === "") $errors[] = "Name is required.";
      if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Please enter a valid email.";

      if (!$errors) {
        // email must be unique
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $check->execute([$email, $userId]);
        if ($check->fetch()) {
          $errors[] = "This email is already used by another account.";
        } else {
          $upd = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, bio = ? WHERE id = ?");
          $upd->execute([$full_name, $email, $bio, $userId]);

          // update session so navbar etc. stays updated
          $_SESSION["user"]["full_name"] = $full_name;
          $_SESSION["user"]["email"] = $email;

          $success = "Profile updated successfully.";
        }
      }
    }

    /* Change password */
    if ($action === "change_password") {
      $current = $_POST["current_password"] ?? "";
      $new1 = $_POST["new_password"] ?? "";
      $new2 = $_POST["confirm_password"] ?? "";

      if (!password_verify($current, $user["password_hash"])) {
        $errors[] = "Current password is incorrect.";
      }
      if (strlen($new1) < 8) {
        $errors[] = "New password must be at least 8 characters.";
      }
      if ($new1 !== $new2) {
        $errors[] = "New passwords do not match.";
      }

      if (!$errors) {
        $newHash = password_hash($new1, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $upd->execute([$newHash, $userId]);
        $success = "Password changed successfully.";
      }
    }

    /* Delete account (optional) */
    if ($action === "delete_account") {
      $pw = $_POST["delete_password"] ?? "";
      if (!password_verify($pw, $user["password_hash"])) {
        $errors[] = "Password is incorrect. Account not deleted.";
      } else {
        $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $del->execute([$userId]);
        session_destroy();
        header("Location: /e-learn/");
        exit;
      }
    }
  }

  // Reload fresh user data after updates
  $stmt = $pdo->prepare("SELECT id, full_name, email, role, created_at, bio FROM users WHERE id = ?");
  $stmt->execute([$userId]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

$pageTitle = "E-learn | Profile";
include __DIR__ . "/includes/header.php";

$initials = strtoupper(mb_substr($user["full_name"], 0, 1));
?>

<section class="section">
  <div class="container">
    <div class="profile-layout">

      <aside class="profile-side">
        <div class="card">
          <div class="profile-card">
            <div class="avatar"><?= htmlspecialchars($initials) ?></div>
            <div>
              <b style="font-size:18px;"><?= htmlspecialchars($user["full_name"]) ?></b><br>
              <span style="color:var(--muted); font-size:14px;"><?= htmlspecialchars($user["email"]) ?></span>
              <div style="margin-top:10px;">
                <span class="badge"><?= htmlspecialchars($user["role"]) ?></span>
              </div>
            </div>
          </div>

          <div class="side-links">
            <a href="#account">Account</a>
            <a href="#security">Security</a>
            <a href="#danger">Delete Account</a>
          </div>
        </div>
      </aside>

      <div class="profile-main">

        <?php if ($success): ?>
          <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
          <div class="alert error">
            <ul style="margin:0; padding-left:18px;">
              <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <!-- Account -->
        <div class="card" id="account">
          <h2 style="margin-top:0;">Account</h2>
          <p style="color:var(--muted); margin-top:0;">Update your public information.</p>

          <form method="post" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="action" value="update_profile">

            <label>
              <span class="badge">Full name</span>
              <input class="input" name="full_name" value="<?= htmlspecialchars($user["full_name"]) ?>" autocomplete="name" required>
            </label>

            <label>
              <span class="badge">Email</span>
              <input class="input" type="email" name="email" value="<?= htmlspecialchars($user["email"]) ?>" autocomplete="email" required>
            </label>

            <label style="grid-column: 1 / -1;">
              <span class="badge">Bio</span>
              <textarea class="input" name="bio" rows="4" placeholder="Tell people about yourself..."><?= htmlspecialchars($user["bio"] ?? "") ?></textarea>
            </label>

            <div style="grid-column: 1 / -1; display:flex; gap:10px; flex-wrap:wrap;">
              <button class="btn primary" type="submit" style="cursor:pointer;">Save changes</button>
              <a class="btn" href="/e-learn/dashboard.php">Back to dashboard</a>
            </div>
          </form>
        </div>

        <!-- Security -->
        <div class="card" id="security" style="margin-top:14px;">
          <h2 style="margin-top:0;">Security</h2>
          <p style="color:var(--muted); margin-top:0;">Change your password regularly to stay safe.</p>

          <form method="post" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="action" value="change_password">

            <label>
              <span class="badge">Current password</span>
              <input class="input" type="password" name="current_password" autocomplete="current-password" required>
            </label>

            <label>
              <span class="badge">New password</span>
              <input class="input" type="password" name="new_password" autocomplete="new-password" required>
            </label>

            <label>
              <span class="badge">Confirm new password</span>
              <input class="input" type="password" name="confirm_password" autocomplete="new-password" required>
            </label>

            <div style="grid-column: 1 / -1;">
              <button class="btn primary" type="submit" style="cursor:pointer;">Update password</button>
            </div>
          </form>
        </div>

        <!-- Danger Zone -->
        <div class="card" id="danger" style="margin-top:14px; border-color: rgba(255,120,120,.25);">
          <h2 style="margin-top:0;">Delete Account</h2>
          <p style="color:var(--muted); margin-top:0;">Delete your account permanently (cannot be undone).</p>

          <form method="post" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="action" value="delete_account">

            <label style="grid-column: 1 / -1;">
              <span class="badge">Confirm password</span>
              <input class="input" type="password" name="delete_password" required>
            </label>

            <div style="grid-column: 1 / -1;">
              <button class="btn" type="submit" style="cursor:pointer; border-color: rgba(255,120,120,.35);">
                Delete my account
              </button>
            </div>
          </form>
        </div>

      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>
