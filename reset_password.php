<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password - RBJ Accessories</title>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">

<style>
/* ================= RESET ================= */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: "Montserrat", sans-serif;
}

/* ================= BODY ================= */
body {
  min-height: 100vh;
  background: linear-gradient(135deg, #1b1b1b, #111);
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding-top: 100px;
  color: white;
}

/* ================= NAVBAR ================= */
.navbar {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 70px;
  background: rgba(0,0,0,0.85);
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 50px;
  z-index: 999;
}

.logo {
  display: flex;
  align-items: center;
  gap: 10px;
  color: white;
  text-decoration: none;
  font-size: 22px;
  font-weight: 700;
}

.logo img {
  height: 60px;
  width: auto;
  background: transparent;
}

.nav-links a {
  margin-left: 20px;
  color: white;
  text-decoration: none;
  font-weight: 500;
}

.nav-links a:hover {
  text-decoration: underline;
}

/* ================= FORM WRAPPER ================= */
.wrapper {
  width: 420px;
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

/* Input box */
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

.input-box i {
  position: absolute;
  right: 20px;
  top: 50%;
  transform: translateY(-50%);
  font-size: 20px;
  color: white;
}

/* Button */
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
  box-shadow: 0 0 10px rgba(0,0,0,0.4);
}

.btn:hover {
  background: #e6e6e6;
}

/* Back to Login link */
.back-login {
  margin-top: 15px;
  font-size: 14px;
}

.back-login a {
  color: white;
  font-weight: 600;
  text-decoration: none;
}

.back-login a:hover {
  text-decoration: underline;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 500px) {
  .navbar {
    padding: 0 20px;
  }

  .wrapper {
    width: 90%;
  }
}
</style>
</head>

<body>

<nav class="navbar">
  <a href="index.php" class="logo">
    <img src="rbjlogo.png" alt="RBJ Accessories Logo">
    <span>RBJ Accessories</span>
  </a>
</nav>

<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$token = $_GET['token'] ?? '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    include 'config.php';

    $posted_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted_token)) {
        $error = "Invalid request. Please refresh and try again.";
    } else {
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $token = $_POST['token'] ?? '';

        // Validate input
        if (empty($password) || empty($confirm_password)) {
            $error = "All fields are required";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters";
        } elseif (empty($token)) {
            $error = "Invalid or expired token";
        } else {
            $token_hash = hash('sha256', $token);
            // Check if token is valid and not expired
            $stmt = $conn->prepare("SELECT user_id FROM password_reset_tokens WHERE token = ? AND expires_at > NOW()");
            $stmt->bind_param("s", $token_hash);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $user_id = $row['user_id'];

                // Hash new password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Update user password
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hashed_password, $user_id);

                if ($stmt->execute()) {
                    // Delete used token
                    $stmt = $conn->prepare("DELETE FROM password_reset_tokens WHERE token = ?");
                    $stmt->bind_param("s", $token_hash);
                    $stmt->execute();

                    $success = "Password reset successful! Please login with your new password.";
                } else {
                    $error = "Failed to reset password";
                }
            } else {
                $error = "Invalid or expired token";
            }

            $stmt->close();
        }
    }

    $conn->close();
}
?>

<div class="wrapper">
  <form method="POST" action="reset_password.php">
    <h1>Reset Password</h1>

    <?php if (isset($error)): ?>
      <p style="color: red; text-align: center; margin-bottom: 20px;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <?php if (isset($success)): ?>
      <p style="color: green; text-align: center; margin-bottom: 20px;"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

    <div class="input-box">
      <input type="password" name="password" placeholder="New Password" required>
      <i class='bx bxs-lock-alt'></i>
    </div>

    <div class="input-box">
      <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
      <i class='bx bxs-lock'></i>
    </div>

    <button type="submit" class="btn">Reset Password</button>

    <div class="back-login">
      <p>Remembered your password? <a href="login.php">Login</a></p>
    </div>
  </form>
</div>

</body>
</html>
