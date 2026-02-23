</main>

<footer class="site-footer">
  <div class="container">
    <p>&copy; <?= date("Y") ?> E-learn. All rights reserved.</p>
    <p style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn" href="/e-learn/about.php">About</a>
      <a class="btn" href="/e-learn/pricing.php">Pricing</a>
      <a class="btn" href="/e-learn/faq.php">FAQ</a>
      <a class="btn" href="/e-learn/contact.php">Contact</a>
      <a class="btn" href="/e-learn/terms.php">Terms</a>
      <a class="btn" href="/e-learn/privacy.php">Privacy</a>
      <a class="btn" href="/e-learn/refund-policy.php">Refund policy</a>
    </p>
  </div>
</footer>

<script>
(function () {
  const html = document.documentElement;
  if (!html.classList.contains("page-home")) return;

  // trigger load animations
  requestAnimationFrame(() => html.classList.add("home-ready"));

  // force smooth scroll + correct target even if CSS is overridden
  const btn = document.querySelector(".splash-btn");
  if (btn) {
    btn.addEventListener("click", (e) => {
      const href = btn.getAttribute("href") || "";
      const target = href.startsWith("#") ? document.querySelector(href) : null;
      if (!target) return;
      e.preventDefault();
      target.scrollIntoView({ behavior: "smooth", block: "start" });
    });
  }
})();
</script>

</body>
</html>
