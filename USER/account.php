<?php
session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

include '../config.php';

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get user's recent orders (limit to 5 for dashboard)
$stmt = $conn->prepare("SELECT id, customization, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

$orders = [];
while ($row = $orders_result->fetch_assoc()) {
    $orders[] = $row;
}

// Get user's recent notifications (limit to 5)
$stmt = $conn->prepare("SELECT message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications_result = $stmt->get_result();

$notifications = [];
while ($row = $notifications_result->fetch_assoc()) {
    $notifications[] = $row;
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Account - MotoFit</title>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
<style>
/* ======= RESET & GENERAL ======= */
* { margin:0; padding:0; box-sizing:border-box; font-family:"Montserrat",sans-serif; }
body { min-height:100vh; background: linear-gradient(135deg,#1b1b1b,#111); color:white; padding-top:100px; }

/* ======= NAVBAR ======= */
.navbar {
  position: fixed; top:0; left:0; right:0;
  display:flex; justify-content:space-between; align-items:center;
  padding:10px 50px; background: rgba(0,0,0,0.8); z-index:999;
}
.navbar .logo { display:flex; align-items:center; gap:10px; color:white; text-decoration:none; font-size:22px; font-weight:700; }
.navbar .logo img { height: 60px; width:auto; }
.navbar .nav-links { display:flex; align-items:center; gap:15px; }
.navbar .nav-links a { color:white; text-decoration:none; font-weight:500; margin-left:15px; }
.navbar .nav-links a:hover { text-decoration:underline; }

/* ======= ACCOUNT DROPDOWN ======= */
.account-dropdown { position:relative; display:flex; align-items:center; cursor:pointer; margin-left:15px; }
.account-icon { width:40px; height:40px; background:#27ae60; border-radius:50%; display:flex; justify-content:center; align-items:center; font-weight:bold; }
.account-username { font-weight:600; margin-left:5px; color:white; }
.dropdown-menu { display:none; position:absolute; top:55px; right:0; background:#222; border-radius:10px; min-width:180px; box-shadow:0 5px 15px rgba(0,0,0,0.5); z-index:1000; }
.dropdown-menu a { display:block; padding:12px 20px; text-decoration:none; color:white; font-weight:500; }
.dropdown-menu a:hover { background:#27ae60; color:white; }
/* Account Dropdown */
.account-dropdown {
  position: relative;
}

.account-trigger {
  background: none;
  border: none;
  color: white;
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
}

.account-trigger i {
  font-size: 18px;
}

.account-menu {
  position: absolute;
  top: 110%;
  right: 0;
  background: #1e1e1e;
  border-radius: 10px;
  min-width: 200px;
  padding: 8px 0;
  display: none;
  box-shadow: 0 10px 30px rgba(0,0,0,0.4);
  z-index: 999;
}

.account-menu a {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 15px;
  color: white;
  text-decoration: none;
  font-size: 14px;
}

.account-menu a:hover {
  background: rgba(255,255,255,0.08);
}

.account-menu i {
  font-size: 18px;
}

/* Show menu */
.account-dropdown.active .account-menu {
  display: block;
}
/* === FIX: allow dropdown links to be clickable === */
.account-menu {
  pointer-events: auto;
  z-index: 9999;
}

.account-trigger {
  pointer-events: auto;
}

/* ======= WRAPPER ======= */
.wrapper { max-width:1200px; margin:auto; padding:20px; }
.wrapper h1 { text-align:center; margin-bottom:20px; font-size:32px; }

/* ======= ORDERS TABLE ======= */
.orders-table { width:100%; border-collapse: collapse; margin-top:10px; }
.orders-table th, .orders-table td { padding:12px 15px; text-align:left; border-bottom:1px solid rgba(255,255,255,0.1); }
.orders-table th { background:#222; }
.status { padding:4px 10px; border-radius:15px; font-size:12px; font-weight:600; }
.status.pending { background:#bdc3c7; color:#2c3e50; }
.status.in-progress { background:#3498db; color:white; }
.status.completed { background:#2ecc71; color:white; }

/* ======= ACCOUNT INFO ======= */
.account-info p { margin:10px 0; }

/* ======= NOTIFICATIONS ======= */
.notifications ul { list-style:none; }
.notifications li { background: rgba(255,255,255,0.05); padding:10px 15px; margin-bottom:8px; border-radius:8px; }

/* RESPONSIVE */
@media(max-width:900px){ .orders-table, .orders-table th, .orders-table td{font-size:14px;} }
@media(max-width:500px){ .navbar{padding:10px 20px;} .navbar .nav-links a{margin-left:10px;font-size:14px;} }
</style>
</head>
<body>

<!-- NAVBAR -->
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

        <!-- Account Dropdown -->
        <?php include __DIR__ . '/partials/account_menu.php'; ?>

    </div>
</nav>

<div class="wrapper">
    <h1>My Account</h1>

    <!-- ORDERS -->
    <div class="section" id="ordersSection">
        <h2>My Orders</h2>
        <table class="orders-table">
            <thead>
                <tr><th>Order ID</th><th>Product</th><th>Status</th></tr>
            </thead>
            <tbody>
                <tr><td>#001</td><td>Custom Seat A</td><td><span class="status.completed">Completed</span></td></tr>
                <tr><td>#002</td><td>Custom Seat B</td><td><span class="status.in-progress">In Progress</span></td></tr>
                <tr><td>#003</td><td>Custom Seat C</td><td><span class="status.pending">Pending</span></td></tr>
            </tbody>
        </table>
    </div>

    <!-- ACCOUNT INFO -->
    <div class="section" id="accountSection">
        <h2>Account Info</h2>
        <div class="account-info">
            <p><strong>Username:</strong> <?php echo htmlspecialchars($username); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email'] ?? 'Not available'); ?></p>
            <p><strong>Role:</strong> <?php echo htmlspecialchars($_SESSION['role'] ?? 'user'); ?></p>
        </div>
        <p style="text-align:center; margin-top:15px;"><a href="account_info.php" style="color:#27ae60;">View Full Account Details</a></p>
    </div>

    <!-- NOTIFICATIONS -->
    <div class="section" id="notificationsSection">
        <h2>Notifications</h2>
        <div class="notifications">
            <?php if (empty($notifications)): ?>
                <p style="text-align:center; color:#888; margin:20px 0;">No notifications yet.</p>
            <?php else: ?>
            <ul>
                <?php foreach ($notifications as $notification): ?>
                <li class="<?php echo $notification['is_read'] ? '' : 'unread'; ?>">
                    <?php echo htmlspecialchars($notification['message']); ?>
                    <div style="font-size:12px; color:#888; margin-top:5px;"><?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?></div>
                </li>
                <?php endforeach; ?>
            </ul>
            <p style="text-align:center; margin-top:15px;"><a href="notifications.php" style="color:#27ae60;">View All Notifications</a></p>
            <?php endif; ?>
        </div>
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









