<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['role'] ?? ''), ['admin', 'superadmin'], true)) {
    header("Location: ../login.php");
    exit();
}

include '../config.php';
$conn->query("
CREATE TABLE IF NOT EXISTS live_chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    sender_role ENUM('user','admin') NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    delivered_at TIMESTAMP NULL DEFAULT NULL,
    seen_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_live_chat_user_id (user_id),
    INDEX idx_live_chat_user_read (user_id, sender_role, is_read),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

// Get real statistics
$user_count = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$order_count = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];
$in_progress_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'in_progress'")->fetch_assoc()['count'];
$completed_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'completed'")->fetch_assoc()['count'];
$pending_feedbacks = $conn->query("SELECT COUNT(*) as count FROM feedback WHERE status = 'submitted'")->fetch_assoc()['count'];
$unread_live_chat = $conn->query("SELECT COUNT(*) as count FROM live_chat_messages WHERE sender_role = 'user' AND is_read = 0")->fetch_assoc()['count'];
$has_payments_table = false;
$payments_table_check = $conn->query("SHOW TABLES LIKE 'payments'");
if ($payments_table_check instanceof mysqli_result) {
    $has_payments_table = $payments_table_check->num_rows > 0;
    $payments_table_check->free();
}

$today_sales = 0.0;
$month_sales = 0.0;
if ($has_payments_table) {
    $today_sales_row = $conn->query("
        SELECT COALESCE(SUM(amount), 0) AS total
        FROM payments
        WHERE status = 'completed' AND DATE(payment_date) = CURDATE()
    ");
    if ($today_sales_row instanceof mysqli_result) {
        $today_sales = (float)($today_sales_row->fetch_assoc()['total'] ?? 0);
        $today_sales_row->free();
    }

    $month_sales_row = $conn->query("
        SELECT COALESCE(SUM(amount), 0) AS total
        FROM payments
        WHERE status = 'completed'
          AND YEAR(payment_date) = YEAR(CURDATE())
          AND MONTH(payment_date) = MONTH(CURDATE())
    ");
    if ($month_sales_row instanceof mysqli_result) {
        $month_sales = (float)($month_sales_row->fetch_assoc()['total'] ?? 0);
        $month_sales_row->free();
    }
}

// Get analytics data for charts
// Orders by month (last 12 months)
$orders_by_month = $conn->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
");

// Users by month
$users_by_month = $conn->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
    FROM users
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
");

// Feedback by month
$feedback_by_month = $conn->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count
    FROM feedback
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
");

// Get recent activities
$recent_orders = $conn->query("SELECT o.id, u.username, o.created_at FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 3");
$recent_feedbacks = $conn->query("SELECT COUNT(*) as count FROM feedback WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard - RBJ Accessories</title>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
<link href="assets/admin-enhancements.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: Arial, sans-serif;
}
body { background: #f4f6f8; }
.admin-container { display: flex; height: 100vh; }
/* Sidebar */
.sidebar {
  width: 220px; background: #111; color: white; padding: 20px;
}
.sidebar h2 { margin-bottom: 30px; }
.sidebar nav a {
  display: block; color: white; text-decoration: none; padding: 10px; margin-bottom: 5px;
}
.sidebar nav a:hover, .sidebar nav a.active {
  background: #444; border-radius: 5px;
}
.sidebar .logo img {
  display: block;
  max-width: 140px;
  height: auto;
  margin: 0 auto;
}
/* Content */
.content { flex: 1; padding: 30px; overflow-y: auto; }
.content h1 { margin-bottom: 8px; }
.page-subtitle { color: #6b7785; font-size: 13px; margin-bottom: 22px; }

/* Section */
.section { margin-bottom: 24px; }
.section-title { font-size: 14px; letter-spacing: .04em; text-transform: uppercase; color: #6b7785; margin-bottom: 10px; }

/* Stats */
.stats {
  display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px;
}
.card {
  background: white; padding: 18px; border-radius: 12px; text-align: left; font-size: 18px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1); transition: transform 0.2s; text-decoration: none; color: inherit; display: block;
}
.card:hover { transform: translateY(-2px); cursor: pointer; }
.card .label { font-size: 12px; letter-spacing: .04em; text-transform: uppercase; color: #6b7785; }
.card strong { display: block; font-size: 28px; color: #1f2933; margin: 8px 0 4px; }
.card small { display: block; margin-top: 2px; font-size: 12px; color: #7b8794; }

/* KPI */
.kpi-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
.kpi-stack { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }

/* Dashboard Grid */
.dashboard-grid { display: grid; grid-template-columns: 1.3fr 1fr; gap: 20px; }
.panel { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
.panel h2 { margin-bottom: 15px; color: #333; }
/* Lists */
.activity-list, .alert-list { list-style: none; }
.activity-list li, .alert-list li { padding: 8px 0; font-size: 14px; border-bottom: 1px solid #eee; }
.alert-list li { color: #c0392b; font-weight: 600; }
.activity-list li:last-child, .alert-list li:last-child { border-bottom: none; }
/* Notes */
.notes textarea {
  width: 100%; padding: 10px; resize: none; border-radius: 5px; border: 1px solid #ccc;
}
.save-note {
  margin-top: 10px; padding: 8px 15px; background: #111; color: white;
  border: none; border-radius: 5px; cursor: pointer;
}
.save-note:hover { opacity: 0.9; }
/* Charts */
.charts-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; }
.chart-panel { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
.chart-panel h3 { margin-bottom: 15px; color: #333; text-align: center; }
.chart-container { position: relative; height: 300px; }

/* Responsive */
@media (max-width: 1100px) {
  .kpi-grid { grid-template-columns: 1fr; }
  .kpi-stack { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 900px) {
  .kpi-stack { grid-template-columns: 1fr; }
  .dashboard-grid { grid-template-columns: 1fr; }
  .charts-container { grid-template-columns: 1fr; }
}
</style>
</head>
<body>
<div class="admin-container">
  <aside class="sidebar">
    <div class="logo" style="text-align: center; margin-bottom: 20px;">
      <a href="/rbjsystem/ADMIN/dashboard_admin.php">
        <img src="/rbjsystem/rbjlogo.png" alt="RBJ Logo" style="height: 100px; width: auto; display: block; margin: 0 auto;">
      </a>
    </div>
    <nav>
      <a href="/rbjsystem/ADMIN/dashboard_admin.php" class="active">Dashboard</a>
      <a href="/rbjsystem/ADMIN/users_admin.php">Users</a>
      <a href="/rbjsystem/ADMIN/orders_admin.php">Orders</a>
      <a href="/rbjsystem/ADMIN/product_reviews_admin.php">Product Reviews</a>
      <a href="/rbjsystem/ADMIN/products_admin.php">Products</a>
      <a href="/rbjsystem/ADMIN/vouchers_admin.php">Vouchers</a>
      <a href="/rbjsystem/ADMIN/feedback_admin.php">Feedbacks</a>
      <a href="/rbjsystem/ADMIN/admin_support.php">Support</a>
      <a href="/rbjsystem/ADMIN/live_chat.php">Live Chat</a>
      <a href="/rbjsystem/logout.php">Logout</a>
    </nav>
  </aside>

  <main class="content">
    <h1>Admin Dashboard</h1>
    <div class="page-subtitle">Quick overview of orders, sales, and activity.</div>

    <div class="section">
      <div class="section-title">Key Metrics</div>
      <div class="kpi-grid">
        <div class="stats">
          <a href="/rbjsystem/ADMIN/users_admin.php" class="card">
            <div class="label">Users</div>
            <strong><?php echo number_format((int)$user_count); ?></strong>
            <small>Registered customers</small>
          </a>
          <a href="/rbjsystem/ADMIN/orders_admin.php" class="card">
            <div class="label">Orders</div>
            <strong><?php echo number_format((int)$order_count); ?></strong>
            <small>Total orders</small>
          </a>
          <a href="orders_admin.php?status=in_progress" class="card">
            <div class="label">In Progress</div>
            <strong><?php echo number_format((int)$in_progress_orders); ?></strong>
            <small>Ongoing work</small>
          </a>
          <a href="orders_admin.php?status=completed" class="card">
            <div class="label">Completed</div>
            <strong><?php echo number_format((int)$completed_orders); ?></strong>
            <small>Finished orders</small>
          </a>
        </div>
        <div class="kpi-stack">
          <div class="card">
            <div class="label">Sales Today</div>
            <strong>PHP <?php echo number_format($today_sales, 2); ?></strong>
            <small>Completed payments</small>
          </div>
          <div class="card">
            <div class="label">Sales This Month</div>
            <strong>PHP <?php echo number_format($month_sales, 2); ?></strong>
            <small>Completed payments</small>
          </div>
          <div class="card">
            <div class="label">Pending Orders</div>
            <strong><?php echo number_format((int)$pending_orders); ?></strong>
            <small>Need approval</small>
          </div>
          <div class="card">
            <div class="label">Unread Chats</div>
            <strong><?php echo number_format((int)$unread_live_chat); ?></strong>
            <small>Buyer messages</small>
          </div>
        </div>
      </div>
    </div>

    <div class="section">
      <div class="section-title">Operations</div>
      <div class="dashboard-grid">
        <section class="panel">
          <h2>Recent Activity</h2>
          <ul class="activity-list">
            <?php if ($recent_orders->num_rows > 0): ?>
              <?php while ($order = $recent_orders->fetch_assoc()): ?>
                <li>New order #<?php echo $order['id']; ?> from <?php echo htmlspecialchars($order['username']); ?></li>
              <?php endwhile; ?>
            <?php else: ?>
              <li>No recent orders</li>
            <?php endif; ?>
            <?php if ($recent_feedbacks > 0): ?>
              <li><?php echo $recent_feedbacks; ?> new feedback<?php echo $recent_feedbacks > 1 ? 's' : ''; ?> submitted today</li>
            <?php endif; ?>
          </ul>
        </section>
        <section class="panel">
          <h2>Needs Attention</h2>
          <ul class="alert-list">
            <?php if ($pending_orders > 0): ?>
              <li><?php echo $pending_orders; ?> pending order<?php echo $pending_orders > 1 ? 's' : ''; ?> awaiting approval</li>
            <?php endif; ?>
            <?php if ($pending_feedbacks > 0): ?>
              <li><?php echo $pending_feedbacks; ?> feedback<?php echo $pending_feedbacks > 1 ? 's' : ''; ?> awaiting review</li>
            <?php endif; ?>
            <?php if ($unread_live_chat > 0): ?>
              <li><a href="/rbjsystem/ADMIN/live_chat.php" style="color: inherit; text-decoration: underline;"><?php echo $unread_live_chat; ?> unread buyer chat message<?php echo $unread_live_chat > 1 ? 's' : ''; ?></a></li>
            <?php endif; ?>
            <?php if ($pending_orders == 0 && $pending_feedbacks == 0 && $unread_live_chat == 0): ?>
              <li>All caught up. No pending items.</li>
            <?php endif; ?>
          </ul>
        </section>
      </div>
    </div>

    <div class="section">
      <div class="section-title">Trends</div>
      <div class="charts-container">
        <div class="chart-panel">
          <h3>Orders Over Time</h3>
          <div class="chart-container">
            <canvas id="ordersChart"></canvas>
          </div>
        </div>
        <div class="chart-panel">
          <h3>User Registrations</h3>
          <div class="chart-container">
            <canvas id="usersChart"></canvas>
          </div>
        </div>
        <div class="chart-panel">
          <h3>Feedback Submissions</h3>
          <div class="chart-container">
            <canvas id="feedbackChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <section class="panel notes">
      <h2>Admin Notes</h2>
      <textarea rows="4" placeholder="Write reminders or internal notes here..."></textarea>
      <button class="save-note">Save Note</button>
    </section>
  </main>
</div>
<script>
// Prepare data for charts
const ordersData = <?php
$orders_labels = [];
$orders_counts = [];
while ($row = $orders_by_month->fetch_assoc()) {
    $orders_labels[] = date('M Y', strtotime($row['month'] . '-01'));
    $orders_counts[] = $row['count'];
}
echo json_encode(['labels' => $orders_labels, 'data' => $orders_counts]);
?>;

const usersData = <?php
$users_labels = [];
$users_counts = [];
while ($row = $users_by_month->fetch_assoc()) {
    $users_labels[] = date('M Y', strtotime($row['month'] . '-01'));
    $users_counts[] = $row['count'];
}
echo json_encode(['labels' => $users_labels, 'data' => $users_counts]);
?>;

// Orders Chart
const ordersCtx = document.getElementById('ordersChart').getContext('2d');
new Chart(ordersCtx, {
    type: 'line',
    data: {
        labels: ordersData.labels,
        datasets: [{
            label: 'Orders',
            data: ordersData.data,
            borderColor: '#3498db',
            backgroundColor: 'rgba(52, 152, 219, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});

// Users Chart
const usersCtx = document.getElementById('usersChart').getContext('2d');
new Chart(usersCtx, {
    type: 'bar',
    data: {
        labels: usersData.labels,
        datasets: [{
            label: 'New Users',
            data: usersData.data,
            backgroundColor: '#2ecc71',
            borderColor: '#27ae60',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});

// Feedback Chart
const feedbackData = <?php
$feedback_labels = [];
$feedback_counts = [];
while ($row = $feedback_by_month->fetch_assoc()) {
    $feedback_labels[] = date('M Y', strtotime($row['month'] . '-01'));
    $feedback_counts[] = $row['count'];
}
echo json_encode(['labels' => $feedback_labels, 'data' => $feedback_counts]);
?>;

const feedbackCtx = document.getElementById('feedbackChart').getContext('2d');
new Chart(feedbackCtx, {
    type: 'line',
    data: {
        labels: feedbackData.labels,
        datasets: [{
            label: 'Feedback',
            data: feedbackData.data,
            borderColor: '#e74c3c',
            backgroundColor: 'rgba(231, 76, 60, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});
</script>
<script src="assets/admin-enhancements.js"></script>
</body>
</html>



