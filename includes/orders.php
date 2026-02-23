<?php

function ensure_orders_table(PDO $pdo): void {
  static $checked = false;
  if ($checked) return;

  $pdo->exec("
    CREATE TABLE IF NOT EXISTS orders (
      id INT AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      course_id INT NOT NULL,
      amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      currency CHAR(3) NOT NULL DEFAULT 'USD',
      payment_status VARCHAR(32) NOT NULL DEFAULT 'completed',
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uniq_user_course (user_id, course_id),
      KEY idx_user_created (user_id, created_at),
      KEY idx_course (course_id),
      CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
      CONSTRAINT fk_orders_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  ");

  $checked = true;
}

function record_course_order(PDO $pdo, int $userId, int $courseId, float $amount = 0.0, string $currency = "USD"): bool {
  ensure_orders_table($pdo);

  $currency = strtoupper(trim($currency));
  if (!preg_match("/^[A-Z]{3}$/", $currency)) $currency = "USD";
  $amount = max(0.0, $amount);

  $stmt = $pdo->prepare("
    INSERT IGNORE INTO orders (user_id, course_id, amount, currency, payment_status)
    VALUES (?, ?, ?, ?, 'completed')
  ");
  $stmt->execute([$userId, $courseId, number_format($amount, 2, ".", ""), $currency]);
  return $stmt->rowCount() > 0;
}

function get_user_orders(PDO $pdo, int $userId, int $limit = 100): array {
  ensure_orders_table($pdo);
  $limit = max(1, min(200, $limit));

  $sql = "
    SELECT o.id, o.course_id, o.amount, o.currency, o.payment_status, o.created_at, c.title, c.category, c.level
    FROM orders o
    INNER JOIN courses c ON c.id = o.course_id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC, o.id DESC
    LIMIT $limit
  ";

  $stmt = $pdo->prepare($sql);
  $stmt->execute([$userId]);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

