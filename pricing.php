<?php
require __DIR__ . "/includes/security.php";
$pageTitle = "E-learn | Pricing";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Pricing</h2>
      <span class="badge">Flexible plans</span>
    </div>

    <div class="grid" style="margin-top:14px;">
      <div class="card">
        <span class="badge">Starter</span>
        <h3 style="margin:10px 0 0;">$0 / month</h3>
        <p>Browse catalog, enroll in free courses, track personal progress.</p>
        <a class="btn" href="/e-learn/register.php">Create account</a>
      </div>

      <div class="card">
        <span class="badge">Pro Learner</span>
        <h3 style="margin:10px 0 0;">$19 / month</h3>
        <p>Priority support, certificates dashboard, and advanced recommendations.</p>
        <a class="btn primary" href="/e-learn/courses">Explore courses</a>
      </div>

      <div class="card">
        <span class="badge">Team</span>
        <h3 style="margin:10px 0 0;">Custom</h3>
        <p>Org seats, manager dashboard, and consolidated billing for B2B teams.</p>
        <a class="btn" href="/e-learn/contact.php">Contact sales</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>


