<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - RBJ Accessories</title>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">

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

/* Brand Header */
.auth-stack {
  width: min(94vw, 620px);
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.brand-panel {
  width: 100%;
  background: rgba(0,0,0,0.82);
  border: 1px solid rgba(255,255,255,0.14);
  box-shadow: 0 10px 24px rgba(0,0,0,0.35);
  border-radius: 10px;
  padding: 16px 22px;
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: center;
  gap: 14px;
}

.brand-panel::after {
  content: "";
  width: 72px;
}

.brand-panel img {
  height: 62px;
  width: auto;
  flex-shrink: 0;
}

.brand-title {
  font-size: 30px;
  font-weight: 800;
  line-height: 1.2;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  text-shadow: 0 2px 8px rgba(0,0,0,0.35);
  text-align: center;
  justify-self: center;
}

/* Form */
.wrapper {
  width: 100%;
  background: rgba(0,0,0,0.6);
  border-radius: 10px;
  padding: 30px 40px;
  backdrop-filter: blur(5px);
  text-align: center;
}

.wrapper h1 {
  font-size: 36px;
  margin-bottom: 20px;
}

.input-box {
  position: relative;
  width: 100%;
  height: 50px;
  margin: 20px 0;
}

.input-box input {
  width: 100%;
  height: 100%;
  background: transparent;
  border: 2px solid rgba(255,255,255,0.5);
  border-radius: 40px;
  padding: 0 20px;
  font-size: 16px;
  color: white;
}

.input-box input::placeholder {
  color: rgba(255,255,255,0.7);
}

.input-box > i {
  position: absolute;
  right: 20px;
  top: 50%;
  transform: translateY(-50%);
  font-size: 20px;
}

.password-box input {
  padding-right: 52px;
}

.password-toggle {
  position: absolute;
  right: 20px;
  top: 50%;
  transform: translateY(-50%);
  background: transparent;
  border: none;
  color: rgba(255,255,255,0.9);
  cursor: pointer;
  font-size: 20px;
  line-height: 1;
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
}

.password-toggle i {
  position: static;
  transform: none;
  font-size: 20px;
  line-height: 1;
  pointer-events: none;
}

.btn {
  width: 100%;
  height: 45px;
  background: #fff;
  color: #333;
  border: none;
  border-radius: 40px;
  font-weight: 600;
  cursor: pointer;
  margin-top: 10px;
}

.btn:hover {
  background: #e6e6e6;
}

.register-link {
  margin-top: 15px;
  font-size: 14px;
}

.register-link a {
  color: white;
  font-weight: 600;
  text-decoration: none;
}

.register-link a:hover {
  text-decoration: underline;
}

.toast {
  position: fixed;
  top: 22px;
  right: 22px;
  z-index: 2000;
  min-width: 280px;
  max-width: 420px;
  padding: 12px 14px;
  border-radius: 10px;
  color: #fff;
  font-size: 14px;
  box-shadow: 0 10px 24px rgba(0,0,0,0.35);
  border: 1px solid rgba(255,255,255,0.18);
}

.toast.success { background: rgba(26, 130, 66, 0.92); }
.toast.warning { background: rgba(178, 112, 18, 0.92); }
.toast.error { background: rgba(156, 38, 38, 0.92); }

@media (max-width: 500px) {
  .auth-stack {
    width: min(95vw, 620px);
  }

  .brand-panel {
    padding: 14px 16px;
    gap: 10px;
  }

  .brand-panel::after {
    width: 52px;
  }

  .brand-panel img {
    height: 52px;
  }

  .brand-title {
    font-size: 20px;
    letter-spacing: 0.06em;
  }

  .wrapper {
    padding: 26px 24px;
  }
}
</style>
</head>

<body>

<div class="auth-stack">
  <div class="brand-panel" role="banner" aria-label="RBJ Header">
    <img src="rbjlogo.png" alt="RBJ Accessories Logo">
    <span class="brand-title">RBJ Accessories</span>
  </div>

<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$toast_type = '';
$toast_message = '';
$dev_verification_link = '';
$form_username = '';
$form_email = '';

function rbj_register_rate_limited(): bool {
    $window_seconds = 15 * 60;
    $max_attempts = 6;
    $now = time();

    if (!isset($_SESSION['register_rate_limit'])) {
        $_SESSION['register_rate_limit'] = ['count' => 0, 'window_start' => $now];
    }

    $rate = $_SESSION['register_rate_limit'];
    if (($now - (int)$rate['window_start']) > $window_seconds) {
        $rate = ['count' => 0, 'window_start' => $now];
    }

    if ((int)$rate['count'] >= $max_attempts) {
        $_SESSION['register_rate_limit'] = $rate;
        return true;
    }

    $rate['count'] = (int)$rate['count'] + 1;
    $_SESSION['register_rate_limit'] = $rate;
    return false;
}

function rbj_register_rate_reset(): void {
    $_SESSION['register_rate_limit'] = ['count' => 0, 'window_start' => time()];
}

function rbj_build_base_url(): string {
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $is_https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'] ?? '/')), '/');
    return $scheme . '://' . $host . ($path !== '' ? $path : '');
}

function rbj_send_verification_email(string $to_email, string $verify_link): bool {
    if (!function_exists('rbj_send_smtp_email')) {
        return false;
    }

    $subject = 'Verify your RBJ Accessories account';
    $html = '
        <div style="font-family:Montserrat,Arial,sans-serif;line-height:1.6;color:#111;">
            <h2 style="margin:0 0 10px;">Welcome to RBJ Accessories</h2>
            <p style="margin:0 0 12px;">Please confirm your email address to activate your account.</p>
            <p style="margin:0 0 14px;">
                <a href="' . htmlspecialchars($verify_link, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;padding:10px 14px;background:#111;color:#fff;text-decoration:none;border-radius:8px;">Verify Email</a>
            </p>
            <p style="margin:0;">If the button does not work, copy this link:<br>' . htmlspecialchars($verify_link, ENT_QUOTES, 'UTF-8') . '</p>
            <p style="margin:12px 0 0;">This link expires in 24 hours.</p>
        </div>
    ';
    $alt = "Welcome to RBJ Accessories.\nPlease verify your email by opening this link:\n" . $verify_link . "\n\nThis link expires in 24 hours.";
    $result = rbj_send_smtp_email($to_email, '', $subject, $html, $alt);
    if (empty($result['ok'])) {
        $GLOBALS['rbj_last_mail_error'] = (string)($result['message'] ?? 'Email sending failed.');
        return false;
    }
    $GLOBALS['rbj_last_mail_error'] = '';
    return true;
}

function rbj_domain_has_mail_record(string $email): bool {
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return false;
    }
    $domain = strtolower(trim($parts[1]));
    if ($domain === '') {
        return false;
    }
    return checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    include 'config.php';
    require_once __DIR__ . '/mail_helper.php';
    $stmt = null;

    $form_username = trim($_POST['username'] ?? '');
    $form_email = trim($_POST['email'] ?? '');

    $posted_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted_token)) {
        $error = "Invalid request. Please refresh and try again.";
    } elseif (rbj_register_rate_limited()) {
        $error = "Too many registration attempts. Please wait 15 minutes and try again.";
    } else {
        $username = $form_username;
        $email = $form_email;
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Validate input
        if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
            $error = "All fields are required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address";
        } elseif (!rbj_domain_has_mail_record($email)) {
            $error = "Email domain is not configured for receiving mail";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters";
        } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password) || !preg_match('/[^a-zA-Z\d]/', $password)) {
            $error = "Password must include uppercase, lowercase, number, and special character";
        } else {
            // Ensure email verification schema exists.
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

            // Check if username or email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->bind_param("ss", $username, $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = "Username or email already exists";
            } else {
                $role = 'user';

                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $raw_token = bin2hex(random_bytes(32));
                $token_hash = hash('sha256', $raw_token);
                $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
                $verify_link = rbj_build_base_url() . '/verify_email.php?token=' . urlencode($raw_token);

                $conn->begin_transaction();
                try {
                    // Insert new user as unverified.
                    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, email_verified_at, is_verified) VALUES (?, ?, ?, ?, NULL, 0)");
                    $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
                    if (!$stmt->execute()) {
                        throw new RuntimeException('Failed to create user.');
                    }
                    $user_id = (int)$stmt->insert_id;

                    $stmt = $conn->prepare("DELETE FROM email_verification_tokens WHERE user_id = ?");
                    $stmt->bind_param("i", $user_id);
                    if (!$stmt->execute()) {
                        throw new RuntimeException('Failed to clean previous verification tokens.');
                    }

                    $stmt = $conn->prepare("INSERT INTO email_verification_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
                    $stmt->bind_param("iss", $user_id, $token_hash, $expires_at);
                    if (!$stmt->execute()) {
                        throw new RuntimeException('Failed to create verification token.');
                    }

                    $conn->commit();

                    $email_sent = rbj_send_verification_email($email, $verify_link);
                    $toast_type = $email_sent ? 'success' : 'warning';
                    $toast_message = $email_sent
                        ? "Account created. Please check your email and verify before logging in."
                        : "Account created, but automatic email sending failed. Please contact admin for verification.";

                    if (!$email_sent) {
                        $mail_error = trim((string)($GLOBALS['rbj_last_mail_error'] ?? ''));
                        if ($mail_error !== '') {
                            $toast_message .= " (" . $mail_error . ")";
                        }
                        $is_local = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
                        if ($is_local) {
                            $dev_verification_link = $verify_link;
                        }
                    }

                    rbj_register_rate_reset();
                    $form_username = '';
                    $form_email = '';
                } catch (Throwable $e) {
                    $conn->rollback();
                    $error = "Registration failed. Please try again.";
                }
            }

            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
        }
    }

    $conn->close();
}
?>

<div class="wrapper">
  <form method="POST" action="register.php">
    <h1>Register</h1>

    <?php if (!empty($error)): ?>
      <p style="color: red; text-align: center;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

    <div class="input-box">
      <input type="text" name="username" placeholder="Username" value="<?php echo htmlspecialchars($form_username, ENT_QUOTES, 'UTF-8'); ?>" required>
      <i class='bx bxs-user'></i>
    </div>

    <div class="input-box">
      <input type="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($form_email, ENT_QUOTES, 'UTF-8'); ?>" required>
      <i class='bx bxs-envelope'></i>
    </div>

    <div class="input-box password-box">
      <input type="password" id="registerPassword" name="password" placeholder="Password" autocomplete="new-password" required>
      <button type="button" class="password-toggle" data-toggle-password="registerPassword" aria-label="Show password">
        <i class='bx bx-show'></i>
      </button>
    </div>

    <div class="input-box password-box">
      <input type="password" id="registerConfirmPassword" name="confirm_password" placeholder="Confirm Password" autocomplete="new-password" required>
      <button type="button" class="password-toggle" data-toggle-password="registerConfirmPassword" aria-label="Show password">
        <i class='bx bx-show'></i>
      </button>
    </div>

    <button type="submit" class="btn">Register</button>

    <div class="register-link">
      <p>Already have an account? <a href="login.php">Login</a></p>
    </div>
  </form>
</div>
</div>

<?php if (!empty($toast_message)): ?>
  <div class="toast <?php echo htmlspecialchars($toast_type, ENT_QUOTES, 'UTF-8'); ?>" id="registerToast">
    <?php echo htmlspecialchars($toast_message, ENT_QUOTES, 'UTF-8'); ?>
    <?php if (!empty($dev_verification_link)): ?>
      <br><a href="<?php echo htmlspecialchars($dev_verification_link, ENT_QUOTES, 'UTF-8'); ?>" style="color:#fff;text-decoration:underline;">Verify email now (dev link)</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const toggles = document.querySelectorAll('.password-toggle[data-toggle-password]');
  toggles.forEach(function (toggleBtn) {
    const targetId = toggleBtn.getAttribute('data-toggle-password');
    const input = document.getElementById(targetId);
    const icon = toggleBtn.querySelector('i');
    if (!input || !icon) return;

    toggleBtn.addEventListener('click', function () {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      icon.className = show ? 'bx bx-hide' : 'bx bx-show';
      toggleBtn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  const toast = document.getElementById('registerToast');
  if (toast) {
    setTimeout(function () {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity 250ms ease';
      setTimeout(function () {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
      }, 260);
    }, 6000);
  }
});
</script>

</body>
</html>
