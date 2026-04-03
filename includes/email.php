<?php
require_once __DIR__ . "/../vendor/autoload.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function _mail_env(string $key, string $default = ""): string {
  $v = getenv($key);
  if ($v !== false && $v !== "") return $v;
  $v = $_SERVER[$key] ?? $_ENV[$key] ?? "";
  return ($v !== "") ? $v : $default;
}

function send_verification_email(string $toEmail, string $toName, string $token): void {
  $host     = _mail_env("MAIL_HOST", "sandbox.smtp.mailtrap.io");
  $port     = (int)_mail_env("MAIL_PORT", "2525");
  $user     = _mail_env("MAIL_USER");
  $pass     = _mail_env("MAIL_PASS");
  $from     = _mail_env("MAIL_FROM", "noreply@e-learn.local");
  $fromName = _mail_env("MAIL_FROM_NAME", "E-learn");

  $verifyUrl = "http://" . ($_SERVER["HTTP_HOST"] ?? "localhost") . "/e-learn/verify.php?token=" . urlencode($token);

  $mail = new PHPMailer(true);
  try {
    $mail->isSMTP();
    $mail->Host       = $host;
    $mail->SMTPAuth   = true;
    $mail->Username   = $user;
    $mail->Password   = $pass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $port;

    $mail->setFrom($from, $fromName);
    $mail->addAddress($toEmail, $toName);
    $mail->isHTML(true);
    $mail->Subject = "Verify your E-learn account";
    $mail->Body    = "
      <div style='font-family:sans-serif;max-width:520px;margin:0 auto;padding:24px;'>
        <h2 style='margin-top:0;'>Verify your email</h2>
        <p>Hi " . htmlspecialchars($toName) . ",</p>
        <p>Thanks for registering on <strong>E-learn</strong>. Click the button below to verify your email address. The link expires in <strong>24 hours</strong>.</p>
        <p style='margin:24px 0;'>
          <a href='" . htmlspecialchars($verifyUrl) . "'
             style='background:#6c63ff;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;'>
            Verify my email
          </a>
        </p>
        <p style='color:#888;font-size:13px;'>If you did not create an account, you can ignore this email.</p>
        <p style='color:#888;font-size:13px;'>Or copy this link into your browser:<br>
          <a href='" . htmlspecialchars($verifyUrl) . "' style='color:#6c63ff;'>" . htmlspecialchars($verifyUrl) . "</a>
        </p>
      </div>
    ";
    $mail->AltBody = "Verify your E-learn account: " . $verifyUrl;

    $mail->send();
  } catch (Exception $e) {
    error_log("Verification email failed to {$toEmail}: " . $mail->ErrorInfo);
    throw new RuntimeException("Could not send verification email. Please try again later.");
  }
}

function send_password_reset_email(string $toEmail, string $toName, string $token): void {
  $host     = _mail_env("MAIL_HOST", "sandbox.smtp.mailtrap.io");
  $port     = (int)_mail_env("MAIL_PORT", "2525");
  $user     = _mail_env("MAIL_USER");
  $pass     = _mail_env("MAIL_PASS");
  $from     = _mail_env("MAIL_FROM", "noreply@e-learn.local");
  $fromName = _mail_env("MAIL_FROM_NAME", "E-learn");

  $resetUrl = "http://" . ($_SERVER["HTTP_HOST"] ?? "localhost")
            . "/e-learn/reset_password.php?token=" . urlencode($token);

  $mail = new PHPMailer(true);
  try {
    $mail->isSMTP();
    $mail->Host       = $host;
    $mail->SMTPAuth   = true;
    $mail->Username   = $user;
    $mail->Password   = $pass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $port;

    $mail->setFrom($from, $fromName);
    $mail->addAddress($toEmail, $toName);
    $mail->isHTML(true);
    $mail->Subject = "Reset your E-learn password";
    $mail->Body    = "
      <div style='font-family:sans-serif;max-width:520px;margin:0 auto;padding:24px;'>
        <h2 style='margin-top:0;'>Reset your password</h2>
        <p>Hi " . htmlspecialchars($toName) . ",</p>
        <p>We received a request to reset your <strong>E-learn</strong> password. Click the button below to choose a new password. This link expires in <strong>1 hour</strong>.</p>
        <p style='margin:24px 0;'>
          <a href='" . htmlspecialchars($resetUrl) . "'
             style='background:#6c63ff;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;'>
            Reset my password
          </a>
        </p>
        <p style='color:#888;font-size:13px;'>If you did not request a password reset, you can safely ignore this email. Your password will not change.</p>
        <p style='color:#888;font-size:13px;'>Or copy this link into your browser:<br>
          <a href='" . htmlspecialchars($resetUrl) . "' style='color:#6c63ff;'>" . htmlspecialchars($resetUrl) . "</a>
        </p>
      </div>
    ";
    $mail->AltBody = "Reset your E-learn password: " . $resetUrl;

    $mail->send();
  } catch (Exception $e) {
    error_log("Password reset email failed to {$toEmail}: " . $mail->ErrorInfo);
    throw new RuntimeException("Could not send password reset email. Please try again later.");
  }
}
