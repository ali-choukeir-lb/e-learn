<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function require_login(): void {
  if (empty($_SESSION["user"])) {
    header("Location: /e-learn/login.php");
    exit;
  }
}

function require_admin(): void {
  if (empty($_SESSION["user"])) {
    header("Location: /e-learn/admin/login.php");
    exit;
  }
  if (($_SESSION["user"]["role"] ?? "student") !== "admin") {
    header("Location: /e-learn/dashboard.php");
    exit;
  }
}

function csrf_token(): string {
  if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
  }
  return $_SESSION["csrf_token"];
}

function csrf_check(): void {
  $ok = isset($_POST["csrf_token"], $_SESSION["csrf_token"]) &&
        hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"]);
  if (!$ok) {
    die("Invalid CSRF token. Refresh the page and try again.");
  }
}

/* ── Database-backed login rate limiting ───────────────────────────────── */

function ensure_login_attempts_table(PDO $pdo): void {
  static $done = false;
  if ($done) return;
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS login_attempts (
      id           INT AUTO_INCREMENT PRIMARY KEY,
      ip_address   VARCHAR(45)  NOT NULL,
      scope        VARCHAR(64)  NOT NULL,
      attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_ip_scope_time (ip_address, scope, attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  ");
  $done = true;
}

function _get_client_ip(): string {
  $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
  return filter_var($ip, FILTER_VALIDATE_IP) ?: '127.0.0.1';
}

function login_rate_limit_check(string $scope, int $maxAttempts, int $windowSeconds): ?int {
  global $pdo;
  ensure_login_attempts_table($pdo);

  $ip    = _get_client_ip();
  $since = date('Y-m-d H:i:s', time() - $windowSeconds);

  $stmt = $pdo->prepare("
    SELECT COUNT(*) AS cnt, MIN(attempted_at) AS first_at
    FROM login_attempts
    WHERE ip_address = ? AND scope = ? AND attempted_at >= ?
  ");
  $stmt->execute([$ip, $scope, $since]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$row || (int)$row['cnt'] < $maxAttempts) {
    return null;
  }

  $firstTime = strtotime($row['first_at']);
  $wait = $windowSeconds - (time() - $firstTime);
  return $wait > 0 ? $wait : null;
}

function login_rate_limit_record_failure(string $scope, int $windowSeconds): void {
  global $pdo;
  ensure_login_attempts_table($pdo);

  $ip = _get_client_ip();

  $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, scope) VALUES (?, ?)");
  $stmt->execute([$ip, $scope]);

  // Probabilistic cleanup: prune old rows ~10% of the time
  if (mt_rand(1, 10) === 1) {
    $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);
    $pdo->prepare("DELETE FROM login_attempts WHERE attempted_at < ?")->execute([$cutoff]);
  }
}

function login_rate_limit_clear(string $scope): void {
  global $pdo;
  ensure_login_attempts_table($pdo);

  $ip = _get_client_ip();

  $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ? AND scope = ?")->execute([$ip, $scope]);
}