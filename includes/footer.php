</main>

<footer class="site-footer">
  <div class="container">
    <p>&copy; <?= date("Y") ?> E-learn. All rights reserved.</p>
    <p style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn" href="/e-learn/about.php">About</a>
      <a class="btn" href="/e-learn/faq.php">FAQ</a>
      <a class="btn" href="/e-learn/contact.php">Contact</a>
      <a class="btn" href="/e-learn/terms.php">Terms</a>
      <a class="btn" href="/e-learn/privacy.php">Privacy</a>
    </p>
  </div>
</footer>

<?php
$notifyPopupEnabled = !empty($_SESSION["user"]) && (($_SESSION["user"]["role"] ?? "") !== "admin");
$notifyPopupUserId = $notifyPopupEnabled ? (int)$_SESSION["user"]["id"] : 0;
?>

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

<?php if ($notifyPopupEnabled): ?>
<script>
(function () {
  const endpoint = "/e-learn/notifications-feed.php";
  const userId = <?= $notifyPopupUserId ?>;
  const onNotificationsPage = window.location.pathname.indexOf("/e-learn/notifications.php") === 0;
  const storageKey = "elearn_notify_last_seen_" + userId;
  let isLoading = false;
  let initialized = false;
  const shown = new Set();

  function readLastSeen() {
    try {
      return Number(localStorage.getItem(storageKey) || "0");
    } catch (err) {
      return 0;
    }
  }

  function writeLastSeen(value) {
    try {
      localStorage.setItem(storageKey, String(value));
    } catch (err) {
      // ignore storage failures
    }
  }

  let lastSeen = readLastSeen();

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function ensureWrap() {
    let wrap = document.querySelector(".notify-toast-wrap");
    if (!wrap) {
      wrap = document.createElement("div");
      wrap.className = "notify-toast-wrap";
      document.body.appendChild(wrap);
    }
    return wrap;
  }

  function showToast(item) {
    const id = Number(item.id || 0);
    if (id <= 0 || shown.has(id)) return;
    shown.add(id);

    const wrap = ensureWrap();
    const toast = document.createElement("div");
    toast.className = "notify-toast";

    const title = escapeHtml(item.title || "Notification");
    const body = escapeHtml(item.body || "");

    toast.innerHTML = `
      <div class="notify-toast-head">
        <b>${title}</b>
        <button type="button" class="notify-toast-close" aria-label="Close">x</button>
      </div>
      <p>${body}</p>
      <a class="btn" href="/e-learn/notifications.php">Open notifications</a>
    `;

    const close = () => {
      if (!toast.isConnected) return;
      toast.classList.add("hide");
      setTimeout(() => toast.remove(), 220);
    };

    const closeBtn = toast.querySelector(".notify-toast-close");
    if (closeBtn) closeBtn.addEventListener("click", close);

    wrap.appendChild(toast);
    setTimeout(close, 7000);
  }

  async function pollNotifications() {
    if (isLoading) return;
    isLoading = true;

    try {
      const res = await fetch(endpoint, {
        method: "GET",
        credentials: "same-origin",
        cache: "no-store",
        headers: { "Accept": "application/json" }
      });
      if (!res.ok) return;

      const data = await res.json();
      if (!data || !Array.isArray(data.items)) return;

      const items = data.items.slice().sort((a, b) => Number(a.id || 0) - Number(b.id || 0));
      let maxId = lastSeen;

      for (const item of items) {
        const id = Number(item.id || 0);
        if (id > maxId) maxId = id;

        if (initialized && !onNotificationsPage && id > lastSeen) {
          showToast(item);
        }
      }

      if (maxId > lastSeen) {
        lastSeen = maxId;
        writeLastSeen(lastSeen);
      }

      initialized = true;
    } catch (err) {
      // Ignore transient polling failures.
    } finally {
      isLoading = false;
    }
  }

  pollNotifications();
  setInterval(pollNotifications, 15000);
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) pollNotifications();
  });
})();
</script>
<?php endif; ?>

</body>
</html>
