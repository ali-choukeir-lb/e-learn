<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/orders.php";
require __DIR__ . "/includes/routes.php";

if (empty($_SESSION["user"])) {
  header("Location: /e-learn/login.php?next=" . urlencode("/e-learn/orders.php"));
  exit;
}

if (($_SESSION["user"]["role"] ?? "") === "admin") {
  header("Location: /e-learn/admin/index.php");
  exit;
}

$userId = (int)$_SESSION["user"]["id"];
$orders = [];

try {
  $orders = get_user_orders($pdo, $userId, 100);
} catch (PDOException $e) {
  error_log("Orders load failed: " . $e->getMessage());
}

$total = 0.0;
foreach ($orders as $row) {
  $total += (float)$row["amount"];
}

$pageTitle = "E-learn | Orders & Billing";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Orders & Billing</h2>
      <span class="badge">Total spent: $<?= number_format($total, 2) ?></span>
    </div>

    <div class="card" style="margin-top:12px;">
      <p style="margin:0; color:var(--muted);">
        Current checkout records free enrollments as completed orders, ready for paid-gateway integration.
      </p>
    </div>

    <div class="table-wrap" style="margin-top:14px;">
      <table class="table">
        <thead>
          <tr>
            <th>Order ID</th>
            <th>Course</th>
            <th>Category</th>
            <th>Level</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td>#<?= (int)$order["id"] ?></td>
              <td><?= htmlspecialchars((string)$order["title"]) ?></td>
              <td><?= htmlspecialchars((string)$order["category"]) ?></td>
              <td><?= htmlspecialchars((string)$order["level"]) ?></td>
              <td><?= htmlspecialchars((string)$order["currency"]) ?> <?= number_format((float)$order["amount"], 2) ?></td>
              <td><?= htmlspecialchars((string)$order["payment_status"]) ?></td>
              <td><?= htmlspecialchars((string)$order["created_at"]) ?></td>
              <td><a class="btn" href="<?= htmlspecialchars(elearn_course_href($order)) ?>">Open course</a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$orders): ?>
            <tr>
              <td colspan="8" style="color:var(--muted);">No orders yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>

