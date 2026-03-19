<?php
session_start();
$username = $_SESSION['username'] ?? null;
$user_initial = $username ? strtoupper(substr($username, 0, 1)) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Privacy Policy - RBJ Accessories</title>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: "Montserrat", sans-serif; background: linear-gradient(135deg,#1b1b1b,#111); color: #fff; padding-top: 100px; }
.navbar { position: fixed; top: 0; left: 0; right: 0; display: flex; justify-content: space-between; align-items: center; padding: 10px 50px; background: rgba(0,0,0,0.9); z-index: 999; }
.logo { display: flex; align-items: center; gap: 10px; color: #fff; text-decoration: none; font-size: 22px; font-weight: 700; }
.logo img { height: 60px; width: auto; }
.nav-links { display: flex; align-items: center; gap: 15px; }
.nav-links a { color: #fff; text-decoration: none; font-weight: 500; margin-left: 15px; }
.nav-links a:hover { text-decoration: underline; }
.account-dropdown { position: relative; display: flex; align-items: center; margin-left: 15px; }
.account-trigger { background: none; border: none; color: white; display: flex; align-items: center; gap: 8px; cursor: pointer; }
.account-icon { width: 40px; height: 40px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
.account-username { font-weight: 600; color: white; }
.account-menu { position: absolute; top: 110%; right: 0; background: #1e1e1e; border-radius: 10px; min-width: 200px; padding: 8px 0; display: none; box-shadow: 0 10px 30px rgba(0,0,0,0.4); z-index: 999; }
.account-menu a { display: flex; align-items: center; gap: 10px; padding: 10px 15px; color: white; text-decoration: none; font-size: 14px; margin-left: 0; }
.account-menu a:hover { background: rgba(255,255,255,0.08); }
.account-dropdown.active .account-menu { display: block; }
.page-content { flex: 1; }
.wrap { max-width: 900px; margin: 0 auto; padding: 40px 20px; }
h1 { margin-bottom: 20px; }
h2 { margin-top: 24px; color: #27ae60; }
p, li { color: #e4e4e4; line-height: 1.6; }
a { color: #8dd5a6; }
@media (max-width: 768px) { .navbar { padding: 10px 20px; } .nav-links a { margin-left: 10px; font-size: 14px; } }
</style>
</head>
<body>
  <nav class="navbar">
    <a href="index.php" class="logo">
      <img src="../rbjlogo.png" alt="RBJ Accessories Logo">
      <span>RBJ Accessories</span>
    </a>
    <div class="nav-links">
      <a href="index.php">Home</a>
      <a href="catalog.php">Shop</a>
      <a href="test_customize.php">Customize</a>
      <a href="cart.php" class="nav-cart-link" title="Cart" aria-label="Cart"><i class='bx bx-cart'></i></a>
      <?php if ($username): ?>
      <?php include __DIR__ . '/partials/account_menu.php'; ?>
      <?php else: ?>
      <a href="../login.php">Login</a>
      <?php endif; ?>
    </div>
  </nav>

  <div class="page-content">
  <div class="wrap">
    <h1>Privacy Policy</h1>
    <p>We collect account and order information to process purchases, support requests, and improve service quality.</p>
    <h2>Data We Collect</h2>
    <ul>
      <li>Account details: username, email, encrypted password.</li>
      <li>Order and customization details required for fulfillment.</li>
      <li>Support messages and feedback submitted by users.</li>
    </ul>
    <h2>How We Use Data</h2>
    <ul>
      <li>To provide ordering, support, and account features.</li>
      <li>To secure your account and prevent abuse.</li>
      <li>To improve product and service quality.</li>
    </ul>
    <h2>Contact</h2>
    <p>For privacy concerns, contact us via <a href="support.php">Support</a>.</p>
  </div>
  </div>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    const accountDropdown = document.querySelector('.account-dropdown');
    const accountTrigger = document.querySelector('.account-trigger');
    const accountMenu = document.querySelector('.account-menu');
    if (!accountDropdown || !accountTrigger || !accountMenu) return;
    accountTrigger.addEventListener('click', function (e) {
      e.stopPropagation();
      accountDropdown.classList.toggle('active');
    });
    accountMenu.addEventListener('click', function (e) {
      e.stopPropagation();
    });
    document.addEventListener('click', function () {
      accountDropdown.classList.remove('active');
    });
  });
  </script>
  <?php include __DIR__ . '/partials/user_footer.php'; ?>
</body>
</html>



