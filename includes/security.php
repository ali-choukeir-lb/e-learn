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

/* ── Session-based login rate limiting ─────────────────────────────────── */

function login_rate_limit_check(string $scope, int $maxAttempts, int $windowSeconds): ?int {
  $key = "_rl_{$scope}";
  $entry = $_SESSION[$key] ?? null;
  $now = time();

  if (!$entry || ($now - ($entry["since"] ?? 0)) >= $windowSeconds) {
    return null; // window expired or no record — allow
  }

  if (($entry["count"] ?? 0) >= $maxAttempts) {
    $wait = $windowSeconds - ($now - $entry["since"]);
    return $wait > 0 ? $wait : null;
  }

  return null;
}

function login_rate_limit_record_failure(string $scope, int $windowSeconds): void {
  $key = "_rl_{$scope}";
  $now = time();
  $entry = $_SESSION[$key] ?? null;

  if (!$entry || ($now - ($entry["since"] ?? 0)) >= $windowSeconds) {
    $_SESSION[$key] = ["count" => 1, "since" => $now];
  } else {
    $_SESSION[$key]["count"] = ($entry["count"] ?? 0) + 1;
  }
}

function login_rate_limit_clear(string $scope): void {
  unset($_SESSION["_rl_{$scope}"]);
}