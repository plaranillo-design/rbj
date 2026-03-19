<?php
session_start();

if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['role'] ?? ''), ['admin', 'superadmin'], true)) {
    header("Location: ../login.php");
    exit();
}

include '../config.php';

if (!function_exists('rbj_ensure_product_reviews_table')) {
    function rbj_ensure_product_reviews_table(mysqli $conn): void
    {
        $conn->query("
            CREATE TABLE IF NOT EXISTS product_reviews (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                product_id INT NOT NULL,
                rating TINYINT NOT NULL,
                comment TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_product_review (user_id, product_id),
                INDEX idx_product_reviews_product (product_id),
                INDEX idx_product_reviews_user (user_id),
                CONSTRAINT fk_product_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_product_reviews_product FOREIGN KEY (product_id) REFERENCES customization_templates(id) ON DELETE CASCADE
            )
        ");
    }
}
rbj_ensure_product_reviews_table($conn);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $review_id = (int)($_POST['review_id'] ?? 0);
        if ($review_id > 0) {
            $stmt = $conn->prepare("DELETE FROM product_reviews WHERE id = ?");
            $stmt->bind_param("i", $review_id);
            if ($stmt->execute()) {
                $message = "Review deleted successfully.";
            } else {
                $error = "Failed to delete review.";
            }
            $stmt->close();
        }
    }
}

$stmt = $conn->prepare("
    SELECT pr.id, pr.rating, pr.comment, pr.created_at,
           u.username, u.email,
           t.name AS product_name
    FROM product_reviews pr
    JOIN users u ON pr.user_id = u.id
    JOIN customization_templates t ON pr.product_id = t.id
    ORDER BY pr.created_at DESC
");
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Product Reviews - RBJ Accessories</title>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
<link href="assets/admin-enhancements.css" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
body { background: #f4f6f8; }
.admin-container { display: flex; height: 100vh; }
.sidebar { width: 220px; background: #111; color: white; padding: 20px; }
.sidebar h2 { margin-bottom: 30px; }
.sidebar nav a { display: block; color: white; text-decoration: none; padding: 10px; margin-bottom: 5px; }
.sidebar nav a:hover, .sidebar nav a.active { background: #444; border-radius: 5px; }
.content { flex: 1; padding: 30px; overflow-y: auto; }
table { width: 100%; background: white; border-collapse: collapse; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
table th, table td { padding: 12px; border-bottom: 1px solid #e8ebef; text-align: left; vertical-align: top; }
table th { background: #f8f9fa; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: .03em; color: #4a5563; }
.review-rating { color: #f5c65a; }
.comment { max-width: 420px; font-size: 13px; color: #2f3b45; line-height: 1.5; }
.subtle { color: #6b7785; font-size: 12px; }
.action-btn { padding: 6px 10px; border-radius: 6px; border: 0; cursor: pointer; background: #c0392b; color: #fff; font-size: 12px; }
.action-btn:hover { opacity: 0.85; }
.alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
.alert.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.alert.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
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
      <a href="/rbjsystem/ADMIN/dashboard_admin.php">Dashboard</a>
      <a href="/rbjsystem/ADMIN/users_admin.php">Users</a>
      <a href="/rbjsystem/ADMIN/orders_admin.php">Orders</a>
      <a href="/rbjsystem/ADMIN/products_admin.php">Products</a>
      <a href="/rbjsystem/ADMIN/product_reviews_admin.php" class="active">Product Reviews</a>
      <a href="/rbjsystem/ADMIN/vouchers_admin.php">Vouchers</a>
      <a href="/rbjsystem/ADMIN/feedback_admin.php">Feedbacks</a>
      <a href="/rbjsystem/ADMIN/admin_support.php">Support</a>
      <a href="/rbjsystem/ADMIN/live_chat.php">Live Chat</a>
      <a href="/rbjsystem/logout.php">Logout</a>
    </nav>
  </aside>

  <main class="content">
    <h1>Product Reviews</h1>

    <?php if (isset($message)): ?>
      <div class="alert success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
      <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <table>
      <thead>
        <tr>
          <th>Product</th>
          <th>User</th>
          <th>Rating</th>
          <th>Comment</th>
          <th>Date</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($reviews)): ?>
          <tr>
            <td colspan="6" style="text-align: center; padding: 40px;">No product reviews found.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($reviews as $review): ?>
            <tr>
              <td>
                <strong><?php echo htmlspecialchars($review['product_name']); ?></strong>
              </td>
              <td>
                <div><strong><?php echo htmlspecialchars($review['username']); ?></strong></div>
                <div class="subtle"><?php echo htmlspecialchars($review['email']); ?></div>
              </td>
              <td class="review-rating">
                <?php
                  $rating = (int)$review['rating'];
                  for ($i = 1; $i <= 5; $i++) {
                      echo $i <= $rating ? "<i class='bx bxs-star'></i>" : "<i class='bx bx-star'></i>";
                  }
                ?>
              </td>
              <td class="comment"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></td>
              <td><?php echo date('M d, Y H:i', strtotime($review['created_at'])); ?></td>
              <td>
                <form method="POST">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                  <input type="hidden" name="review_id" value="<?php echo (int)$review['id']; ?>">
                  <button type="submit" name="delete_review" class="action-btn">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </main>
</div>
</body>
</html>

