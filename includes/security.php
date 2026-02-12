<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function require_login(): void {
  if (empty($_SESSION["user"])) {
    header("Location: /e-learn/login.php");
    exit;
  }
}

function require_admin(): void {
  require_login();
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