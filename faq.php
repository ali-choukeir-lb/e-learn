<?php
require __DIR__ . "/includes/security.php";
$pageTitle = "E-learn | FAQ";
include __DIR__ . "/includes/header.php";
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>FAQ</h2>
      <span class="badge">Quick answers</span>
    </div>

    <div class="grid-2" style="margin-top:14px;">
      <details class="faq card">
        <summary>Do I need an account to browse courses?</summary>
        <p>No. Guests can browse catalog and course details. Login is required for enrollments and learner tools.</p>
      </details>
      <details class="faq card">
        <summary>How do enrollments work?</summary>
        <p>From catalog, course details, or wishlist, click enroll. The course appears in My Courses immediately.</p>
      </details>
      <details class="faq card">
        <summary>Where can I track progress and certificates?</summary>
        <p>Use the Progress page to update completion percentage and unlock certificates when reaching 100%.</p>
      </details>
      <details class="faq card">
        <summary>How can an instructor manage courses?</summary>
        <p>Instructor users can open the instructor panel, create courses, and review assigned-course analytics.</p>
      </details>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>

