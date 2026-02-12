</main>

<footer class="site-footer">
  <div class="container">
    <p>© <?= date("Y") ?> E-learn. All rights reserved.</p>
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