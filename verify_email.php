<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify Email - RBJ Accessories</title>
<style>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: "Montserrat", sans-serif;
}

body {
  min-height: 100vh;
  background: linear-gradient(135deg, #1b1b1b, #111);
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 30px 16px;
  color: white;
}

.card {
  width: min(92vw, 560px);
  background: rgba(0,0,0,0.68);
  border: 1px solid rgba(255,255,255,0.15);
  border-radius: 12px;
  padding: 32px 30px;
  text-align: center;
  box-shadow: 0 12px 28px rgba(0,0,0,0.35);
}

.card h1 {
  font-size: 32px;
  margin-bottom: 12px;
}

.card p {
  font-size: 16px;
  line-height: 1.45;
  margin-bottom: 22px;
}

.status-success { color: #70e59f; }
.status-error { color: #ff8f8f; }

.actions a {
  display: inline-block;
  color: #fff;
  text-decoration: none;
  border: 1px solid rgba(255,255,255,0.4);
  border-radius: 24px;
  padding: 10px 18px;
  margin: 4px;
}

.actions a:hover {
  background: rgba(255,255,255,0.12);
}
</style>
</head>
<body>
<?php
session_start();
include 'config.php';

$status_class = 'status-error';
$title = 'Verification Failed';
$message = 'Invalid or expired verification link.';

$token = trim($_GET['token'] ?? '');
if ($token !== '') {
    $column_result = $conn->query("SHOW COLUMNS FROM users LIKE 'email_verified_at'");
    if ($column_result && $column_result->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL DEFAULT NULL");
    }
    $verified_col_result = $conn->query("SHOW COLUMNS FROM users LIKE 'is_verified'");
    if ($verified_col_result && $verified_col_result->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0");
        $conn->query("UPDATE users SET is_verified = 1 WHERE email_verified_at IS NOT NULL AND email_verified_at <> '0000-00-00 00:00:00'");
    }

    $conn->query("
        CREATE TABLE IF NOT EXISTS email_verification_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");

    $token_hash = hash('sha256', $token);
    $stmt = $conn->prepare("
        SELECT user_id
        FROM email_verification_tokens
        WHERE token_hash = ? AND expires_at > NOW()
        LIMIT 1
    ");
    $stmt->bind_param("s", $token_hash);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $user_id = (int)$row['user_id'];

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE users SET email_verified_at = NOW(), is_verified = 1 WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if (!$stmt->execute()) {
                throw new RuntimeException('Failed to mark user as verified.');
            }

            $stmt = $conn->prepare("DELETE FROM email_verification_tokens WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            if (!$stmt->execute()) {
                throw new RuntimeException('Failed to clear verification tokens.');
            }

            $conn->commit();
            $status_class = 'status-success';
            $title = 'Email Verified';
            $message = 'Your account is now verified. You can login safely.';
        } catch (Throwable $e) {
            $conn->rollback();
            $title = 'Verification Failed';
            $message = 'Could not complete verification. Please try again.';
        }
    }
}
$conn->close();
?>
<div class="card">
  <h1><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h1>
  <p class="<?php echo htmlspecialchars($status_class, ENT_QUOTES, 'UTF-8'); ?>">
    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
  </p>
  <div class="actions">
    <a href="login.php">Go to Login</a>
    <a href="register.php">Go to Register</a>
  </div>
</div>
</body>
</html>
