<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/notifications.php";

if (empty($_SESSION["user"])) {
  header("Location: /e-learn/login.php?next=" . urlencode("/e-learn/notifications.php"));
  exit;
}

if (($_SESSION["user"]["role"] ?? "") === "admin") {
  header("Location: /e-learn/admin/index.php");
  exit;
}

$userId = (int)$_SESSION["user"]["id"];
$status = trim($_GET["status"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $action = $_POST["action"] ?? "";
  $flag = "action_failed";

  try {
    if ($action === "mark_all") {
      mark_all_notifications_read($pdo, $userId);
      $flag = "marked";
    } elseif ($action === "mark_one") {
      $id = (int)($_POST["notification_id"] ?? 0);
      if ($id > 0) {
        $ok = mark_notification_read($pdo, $userId, $id);
        $flag = $ok ? "marked" : "not_found";
      } else {
        $flag = "not_found";
      }
    }
  } catch (PDOException $e) {
    error_log("Notification action failed: " . $e->getMessage());
  }

  header("Location: /e-learn/notifications.php?status=" . urlencode($flag));
  exit;
}

$items = [];
$unreadCount = 0;

try {
  $items = get_user_notifications($pdo, $userId, 100);
  $unreadCount = count_unread_notifications($pdo, $userId);
} catch (PDOException $e) {
  error_log("Notifications load failed: " . $e->getMessage());
}

$statusMessages = [
  "marked" => "Notification status updated.",
  "not_found" => "Notification not found.",
  "action_failed" => "Could not update notifications.",
];

$pageTitle = "E-learn | Notifications";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Notifications</h2>
      <span class="badge"><?= $unreadCount ?> unread</span>
    </div>
    <p style="color:var(--muted); margin-top:10px;">Notifications are auto-deleted after 48 hours.</p>

    <?php if (isset($statusMessages[$status])): ?>
      <div class="alert <?= $status === "marked" ? "success" : "error" ?>" style="margin-top:12px;">
        <?= htmlspecialchars($statusMessages[$status]) ?>
      </div>
    <?php endif; ?>

    <div class="card" style="margin-top:12px;">
      <form method="post" style="display:flex; gap:8px; flex-wrap:wrap;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="mark_all">
        <button class="btn" type="submit" style="cursor:pointer;">Mark all as read</button>
      </form>
    </div>

    <div class="mini-list" style="margin-top:14px;">
      <?php if (!$items): ?>
        <div class="card">
          <h3 style="margin-top:0;">No notifications yet</h3>
          <p style="color:var(--muted);">Enrollment and progress updates will appear here.</p>
        </div>
      <?php else: ?>
        <?php foreach ($items as $item): ?>
          <div class="mini" style="align-items:flex-start; gap:12px;">
            <div style="flex:1;">
              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <span class="badge"><?= $item["is_read"] ? "Read" : "Unread" ?></span>
                <span class="badge"><?= htmlspecialchars((string)$item["created_at"]) ?></span>
              </div>
              <b style="display:block; margin-top:8px;"><?= htmlspecialchars((string)$item["title"]) ?></b>
              <p style="margin-top:8px; color:var(--muted);"><?= htmlspecialchars((string)$item["body"]) ?></p>
            </div>
            <?php if (!(int)$item["is_read"]): ?>
              <form method="post" style="margin:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="action" value="mark_one">
                <input type="hidden" name="notification_id" value="<?= (int)$item["id"] ?>">
                <button class="btn" type="submit" style="cursor:pointer;">Mark read</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>
