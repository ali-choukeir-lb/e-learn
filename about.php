<?php
require __DIR__ . "/includes/security.php";
$pageTitle = "E-learn | About";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>About E-learn</h2>
      <span class="badge">Our mission</span>
    </div>

    <div class="grid-2" style="margin-top:14px;">
      <div class="card">
        <h3 style="margin-top:0;">Learning for everyone</h3>
        <p>
          E-learn is built to help learners browse practical courses, track progress, and build real-world skills from anywhere.
        </p>
        <p>
          We focus on clear course structure, simple enrollment flow, and reliable account management for students, instructors, and admins.
        </p>
      </div>

      <div class="card">
        <h3 style="margin-top:0;">Platform values</h3>
        <div class="mini-list">
          <div class="mini"><b>Accessibility</b><span class="badge">Any device</span></div>
          <div class="mini"><b>Structure</b><span class="badge">Role-based portals</span></div>
          <div class="mini"><b>Trust</b><span class="badge">Secure auth</span></div>
          <div class="mini"><b>Growth</b><span class="badge">Trackable progress</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>

