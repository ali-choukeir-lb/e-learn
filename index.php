<?php
require __DIR__ . "/includes/security.php";
require __DIR__ . "/includes/db.php";

$pageTitle = "E-learn | Learn anywhere. Grow everywhere.";
include __DIR__ . "/includes/header.php";

$isLoggedIn = !empty($_SESSION["user"]);
$isAdmin = $isLoggedIn && (($_SESSION["user"]["role"] ?? "") === "admin");

$coursesCount = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$usersCount   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role <> 'admin'")->fetchColumn();

/* Top categories for landing page */
$topCats = $pdo->query("
  SELECT category, COUNT(*) AS cnt
  FROM courses
  GROUP BY category
  ORDER BY cnt DESC, category ASC
  LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

/* Featured (latest) courses */
$featured = $pdo->query("
  SELECT id, title, category, level, short_desc, duration
  FROM courses
  ORDER BY id DESC
  LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

$primaryCtaHref = $isAdmin ? "/e-learn/admin/index.php" : ($isLoggedIn ? "/e-learn/dashboard.php" : "/e-learn/login.php");
$primaryCtaText = $isAdmin ? "Open Admin Panel" : ($isLoggedIn ? "Go to Dashboard" : "Create an account");
?>

<!-- SPLASH INTRO (FIRST LOAD SCREEN) -->
<section class="splash" id="top">
  <div class="splash-inner container">
    <div class="splash-brand">E-LEARN</div>
    <h1 class="splash-title">Your road to the future.</h1>
    <p class="splash-sub">
      Global access to high-quality courses — structured learning pathways that help students build knowledge and practical skills.
    </p>

    <a class="btn primary splash-btn" href="#homeContent" aria-label="Scroll to homepage content">
      Explore the platform ↓
    </a>
  </div>
</section>

<!-- Anchor target (so the fixed navbar doesn't hide the section) -->
<div id="homeContent"></div>

<section class="hero hero-plus">
  <div class="container hero-grid">
    <div class="hero-card hero-surface">
      <span class="badge">Global education platform</span>
      <h1>Accessible learning for students worldwide.</h1>
      <p>
        <b>E-learn</b> is designed to help students everywhere access courses,
        strengthen knowledge, and develop practical skills — with a modern, structured experience.
      </p>

      <div class="cta-row">
        <a class="btn primary" href="<?= $primaryCtaHref ?>"><?= htmlspecialchars($primaryCtaText) ?></a>
        <a class="btn" href="/e-learn/courses.php">Browse courses</a>
      </div>

      <div class="trust-row">
        <span class="trust-pill">Worldwide access</span>
        <span class="trust-pill">Structured learning</span>
        <span class="trust-pill">Secure accounts</span>
        <span class="trust-pill">Admin-managed content</span>
      </div>
    </div>

    <div class="stats hero-surface">
      <div class="stat">
        <b><?= $coursesCount ?></b>
        <span>Courses available</span>
      </div>
      <div class="stat">
        <b><?= $usersCount ?></b>
        <span>Registered learners</span>
      </div>
      <div class="stat">
        <b>Self-paced</b>
        <span>Learn on your schedule</span>
      </div>

      <div class="card" style="background: rgba(255,255,255,.03);">
        <h3 style="margin-top:0;">Purpose</h3>
        <p style="color:var(--muted); margin:0; line-height:1.6;">
          Our mission is to make learning accessible, practical, and reliable — empowering students
          to grow academically and professionally, wherever they live.
        </p>
      </div>
    </div>
  </div>
</section>

<section class="section" id="about">
  <div class="container">
    <div class="grid-2">
      <div class="card">
        <span class="badge">About E-learn</span>
        <h2 style="margin:10px 0 0;">Built for clarity, consistency, and results.</h2>
        <p>
          E-learn focuses on a straightforward learning journey: discover a course, understand its goals,
          and move forward with confidence. The platform is designed with both students and administrators in mind.
        </p>
        <p style="margin-top:10px;">
          As the platform grows, we can add enrollments, lessons, and progress tracking — while keeping the experience clean.
        </p>
      </div>

      <div class="card">
        <span class="badge">What we provide</span>
        <div class="feature-list">
          <div class="feature">
            <div class="feature-icon">📚</div>
            <div>
              <b>Course library</b>
              <p>Browse courses by category and level, with clear details and outcomes.</p>
            </div>
          </div>

          <div class="feature">
            <div class="feature-icon">🧩</div>
            <div>
              <b>Skill development</b>
              <p>Strengthen knowledge and build abilities that matter for study and work.</p>
            </div>
          </div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="categories">
  <div class="container">
    <div class="section-head">
      <h2>Explore by category</h2>
      <a class="btn" href="/e-learn/courses.php">View all courses</a>
    </div>

    <?php if (!$topCats): ?>
      <div class="card" style="margin-top:14px;">
        <h3 style="margin-top:0;">No categories yet</h3>
        <p style="color:var(--muted);">Add categories when creating courses in the Admin Panel.</p>
      </div>
    <?php else: ?>
      <div class="cat-grid">
        <?php foreach ($topCats as $c): ?>
          <a class="cat-card" href="/e-learn/courses.php?cat=<?= urlencode($c["category"]) ?>">
            <span class="badge">Category</span>
            <h3 style="margin:10px 0 0;"><?= htmlspecialchars($c["category"]) ?></h3>
            <p style="color:var(--muted); margin-top:8px;"><?= (int)$c["cnt"] ?> course(s)</p>
            <span class="btn" style="margin-top:12px;">Browse</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section" id="featured">
  <div class="container">
    <div class="section-head">
      <h2>Featured courses</h2>
      <a class="btn" href="/e-learn/courses.php">See all</a>
    </div>

    <div class="grid" style="margin-top:14px;">
      <?php if (!$featured): ?>
        <div class="card">
          <h3 style="margin-top:0;">No courses yet</h3>
          <p style="color:var(--muted);">Admins can add courses, and they will appear here automatically.</p>
        </div>
      <?php else: ?>
        <?php foreach ($featured as $c): ?>
          <div class="card">
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <span class="badge"><?= htmlspecialchars($c["category"]) ?></span>
              <span class="badge"><?= htmlspecialchars($c["level"]) ?></span>
            </div>
            <h3 style="margin:10px 0 0;"><?= htmlspecialchars($c["title"]) ?></h3>
            <p><?= htmlspecialchars($c["short_desc"]) ?></p>
            <p style="color:var(--muted); margin:10px 0 0;">Duration: <?= htmlspecialchars($c["duration"]) ?></p>
            <a class="btn" style="margin-top:12px;" href="/e-learn/course.php?id=<?= (int)$c["id"] ?>">View details</a>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section" id="how">
  <div class="container">
    <div class="card">
      <div class="section-head">
        <h2>How it works</h2>
        <span class="badge">Simple process</span>
      </div>

      <div class="how-grid">
        <div class="how">
          <span class="how-num">1</span>
          <b>Create your account</b>
          <p>Register and log in securely to access the platform.</p>
        </div>
        <div class="how">
          <span class="how-num">2</span>
          <b>Select a course</b>
          <p>Browse categories, review details, and choose what fits your goals.</p>
        </div>
        <div class="how">
          <span class="how-num">3</span>
          <b>Learn and improve</b>
          <p>Build knowledge and skills at your own pace from anywhere in the world.</p>
        </div>
      </div>

      <div class="cta-row" style="margin-top:14px;">
        <a class="btn primary" href="<?= $primaryCtaHref ?>"><?= htmlspecialchars($primaryCtaText) ?></a>
        <a class="btn" href="/e-learn/courses.php">Browse courses</a>
      </div>
    </div>
  </div>
</section>

<section class="section" id="faq">
  <div class="container">
    <div class="section-head">
      <h2>FAQ</h2>
      <span class="badge">Information</span>
    </div>

    <div class="grid-2" style="margin-top:14px;">
      <details class="faq card">
        <summary>Who is E-learn designed for?</summary>
        <p>Students worldwide who want structured access to courses that improve knowledge and skills.</p>
      </details>

      <details class="faq card">
        <summary>How do categories work?</summary>
        <p>Courses are grouped into categories (e.g., Technology, Business, Languages) so students can browse faster.</p>
      </details>

      <details class="faq card">
        <summary>Is learning self-paced?</summary>
        <p>Yes. Students can browse courses and learn according to their own schedules.</p>
      </details>
    </div>
  </div>
</section>

<section class="section" id="support">
  <div class="container">
    <div class="section-head">
      <h2>Support & Contact</h2>
      <span class="badge">Need help?</span>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">Who to contact</h3>
      <p style="color:var(--muted);">
        Reach out directly for help with your account, courses, or collaboration requests.
      </p>

      <div class="support-list">
        <div class="support-item">
          <span class="badge">Email</span>
          <a href="mailto:ali.2020.hkr@gmail.com">ali.2020.hkr@gmail.com</a>
        </div>
        <div class="support-item">
          <span class="badge">Phone</span>
          <a href="tel:+96170633184">+961 70 633 184</a>
        </div>
      </div>

      <div class="cta-row" style="margin-top:12px;">
        <a class="btn primary" href="/e-learn/contact.php">Open contact form</a>
        <a class="btn" href="/e-learn/faq.php">Visit FAQ</a>
      </div>
    </div>
  </div>
</section>



<?php include __DIR__ . "/includes/footer.php"; ?>
