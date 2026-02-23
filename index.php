<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require __DIR__ . "/includes/db.php";
require __DIR__ . "/includes/routes.php";

$pageTitle = "E-learn | Learn anywhere. Grow everywhere.";
include __DIR__ . "/includes/header.php";

$isLoggedIn = !empty($_SESSION["user"]);
$isAdmin = $isLoggedIn && (($_SESSION["user"]["role"] ?? "") === "admin");

$coursesCount = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$usersCount   = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$stmt = $pdo->query("SELECT id, title, level, short_desc, duration FROM courses ORDER BY id DESC LIMIT 3");
$featured = $stmt->fetchAll(PDO::FETCH_ASSOC);

$primaryCtaHref = $isAdmin ? "/e-learn/admin/index.php" : ($isLoggedIn ? "/e-learn/dashboard.php" : "/e-learn/login.php");
$primaryCtaText = $isAdmin ? "Open Admin Panel" : ($isLoggedIn ? "Go to Dashboard" : "Start learning");
?>

<section class="hero hero-plus">
  <div class="container hero-grid">
    <div class="hero-card hero-surface">
      <span class="badge">Global learning platform</span>
      <h1>Learn anywhere. Grow everywhere.</h1>
      <p>
        <b>E-learn</b> helps students around the world access high-quality courses,
        improve their knowledge, and build real skills — at their own pace.
      </p>

      <div class="cta-row">
        <a class="btn primary" href="<?= $primaryCtaHref ?>"><?= htmlspecialchars($primaryCtaText) ?></a>
        <a class="btn" href="/e-learn/courses">Browse courses</a>
      </div>

      <div class="trust-row">
        <span class="trust-pill">Worldwide access</span>
        <span class="trust-pill">Beginner → advanced</span>
        <span class="trust-pill">Secure accounts</span>
        <span class="trust-pill">Modern UI</span>
      </div>
    </div>

    <div class="stats hero-surface">
      <div class="stat">
        <b><?= $coursesCount ?></b>
        <span>Courses available</span>
      </div>
      <div class="stat">
        <b><?= $usersCount ?></b>
        <span>Students registered</span>
      </div>
      <div class="stat">
        <b>Self-paced</b>
        <span>Learn on your schedule</span>
      </div>

      <div class="card mini-cta" style="background: rgba(255,255,255,.03);">
        <h3 style="margin-top:0;">Our mission</h3>
        <p style="color:var(--muted); margin-top:8px; line-height:1.6;">
          Make learning accessible to anyone, anywhere — by providing courses that help students
          build confidence and skills for life and work.
        </p>
      </div>
    </div>
  </div>
</section>

<section class="section" id="about">
  <div class="container">
    <div class="grid-2">
      <div class="card">
        <span class="badge">Who we are</span>
        <h2 style="margin:10px 0 0;">A learning space for every student.</h2>
        <p>
          E-learn is designed for students globally — whether you’re starting a new skill,
          improving your academic knowledge, or preparing for your next career step.
        </p>
        <p style="margin-top:10px;">
          Our goal is simple: make courses easy to discover, easy to follow, and easy to manage.
        </p>
      </div>

      <div class="card">
        <span class="badge">Why students choose E-learn</span>
        <div class="feature-list">
          <div class="feature">
            <div class="feature-icon">🌍</div>
            <div>
              <b>Learn from anywhere</b>
              <p>Access courses anytime, from any device.</p>
            </div>
          </div>
          <div class="feature">
            <div class="feature-icon">🧠</div>
            <div>
              <b>Build real skills</b>
              <p>Courses designed to improve knowledge and practical abilities.</p>
            </div>
          </div>
          <div class="feature">
            <div class="feature-icon">🧭</div>
            <div>
              <b>Clear learning path</b>
              <p>Discover topics by level and move step-by-step.</p>
            </div>
          </div>
          <div class="feature">
            <div class="feature-icon">🛡️</div>
            <div>
              <b>Safe & structured</b>
              <p>Secure accounts and reliable admin course management.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="featured">
  <div class="container">
    <div class="section-head">
      <h2>Featured courses</h2>
      <a class="btn" href="/e-learn/courses">See all</a>
    </div>

    <div class="grid">
      <?php if (!$featured): ?>
        <div class="card">
          <h3 style="margin-top:0;">No courses yet</h3>
          <p style="color:var(--muted);">Admins can add courses, and they’ll appear here automatically.</p>
        </div>
      <?php else: ?>
        <?php foreach ($featured as $c): ?>
          <div class="card">
            <span class="badge"><?= htmlspecialchars($c["level"]) ?></span>
            <h3 style="margin:10px 0 0;"><?= htmlspecialchars($c["title"]) ?></h3>
            <p><?= htmlspecialchars($c["short_desc"]) ?></p>
            <p style="color:var(--muted); margin:10px 0 0;">Duration: <?= htmlspecialchars($c["duration"]) ?></p>
            <a class="btn" style="margin-top:12px;" href="<?= htmlspecialchars(elearn_course_href($c)) ?>">View details</a>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="card">
      <div class="section-head">
        <h2>How E-learn works</h2>
        <span class="badge">Simple steps</span>
      </div>

      <div class="how-grid">
        <div class="how">
          <span class="how-num">1</span>
          <b>Create your account</b>
          <p>Register and login securely.</p>
        </div>
        <div class="how">
          <span class="how-num">2</span>
          <b>Choose a course</b>
          <p>Browse courses and pick your next skill.</p>
        </div>
        <div class="how">
          <span class="how-num">3</span>
          <b>Learn and improve</b>
          <p>Study at your pace and grow your skillset.</p>
        </div>
      </div>

      <div class="cta-row" style="margin-top:14px;">
        <a class="btn primary" href="<?= $primaryCtaHref ?>"><?= htmlspecialchars($primaryCtaText) ?></a>
        <a class="btn" href="/e-learn/courses">Browse courses</a>
      </div>
    </div>
  </div>
</section>

<section class="section" id="faq">
  <div class="container">
    <div class="section-head">
      <h2>FAQ</h2>
      <span class="badge">Quick answers</span>
    </div>

    <div class="grid-2">
      <details class="faq card">
        <summary>Who is E-learn for?</summary>
        <p>Students worldwide who want access to courses that improve knowledge and real skills.</p>
      </details>

      <details class="faq card">
        <summary>Do I need experience to start?</summary>
        <p>No. Courses can be beginner-friendly and you can progress to intermediate/advanced topics.</p>
      </details>

      <details class="faq card">
        <summary>Can I access courses anytime?</summary>
        <p>Yes — the platform is designed for flexible, self-paced learning.</p>
      </details>

      <details class="faq card">
        <summary>How are courses managed?</summary>
        <p>Admins can add, edit, and delete courses, and manage users from the admin panel.</p>
      </details>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="card final-cta">
      <h2 style="margin-top:0;">Start improving your skills today.</h2>
      <p style="color:var(--muted); margin-top:8px;">
        Explore courses, build knowledge, and grow your future — from anywhere in the world.
      </p>
      <div class="cta-row">
        <a class="btn primary" href="<?= $primaryCtaHref ?>"><?= htmlspecialchars($primaryCtaText) ?></a>
        <a class="btn" href="/e-learn/courses">Browse courses</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . "/includes/footer.php"; ?>

