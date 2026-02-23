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

function is_instructor_role(string $role): bool {
  return $role === "instructor" || $role === "admin";
}

function require_instructor(): void {
  require_login();
  $role = (string)($_SESSION["user"]["role"] ?? "student");
  if (!is_instructor_role($role)) {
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

function client_ip(): string {
  $forwarded = $_SERVER["HTTP_X_FORWARDED_FOR"] ?? "";
  if ($forwarded !== "") {
    $parts = explode(",", $forwarded);
    $candidate = trim($parts[0]);
    if ($candidate !== "") {
      return $candidate;
    }
  }

  return $_SERVER["REMOTE_ADDR"] ?? "unknown";
}

function login_rate_limit_file(string $scope): string {
  $key = hash("sha256", $scope . "|" . client_ip());
  return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . "elearn_login_" . $key . ".json";
}

function login_rate_limit_load(string $scope): array {
  $file = login_rate_limit_file($scope);
  if (!is_file($file)) return [];

  $raw = @file_get_contents($file);
  if ($raw === false || $raw === "") return [];

  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}

function login_rate_limit_save(string $scope, array $data): void {
  $file = login_rate_limit_file($scope);
  @file_put_contents($file, json_encode($data, JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function login_rate_limit_check(string $scope, int $maxAttempts = 5, int $windowSeconds = 900): ?int {
  $state = login_rate_limit_load($scope);
  $now = time();
  $windowStart = (int)($state["window_start"] ?? 0);
  $attempts = (int)($state["attempts"] ?? 0);

  if ($windowStart <= 0 || ($windowStart + $windowSeconds) <= $now) {
    login_rate_limit_clear($scope);
    return null;
  }

  if ($attempts >= $maxAttempts) {
    return ($windowStart + $windowSeconds) - $now;
  }

  return null;
}

function login_rate_limit_record_failure(string $scope, int $windowSeconds = 900): void {
  $state = login_rate_limit_load($scope);
  $now = time();
  $windowStart = (int)($state["window_start"] ?? 0);

  if ($windowStart <= 0 || ($windowStart + $windowSeconds) <= $now) {
    $state = [
      "window_start" => $now,
      "attempts" => 1,
    ];
  } else {
    $state["attempts"] = ((int)($state["attempts"] ?? 0)) + 1;
  }

  login_rate_limit_save($scope, $state);
}

function login_rate_limit_clear(string $scope): void {
  $file = login_rate_limit_file($scope);
  if (is_file($file)) {
    @unlink($file);
  }
}
