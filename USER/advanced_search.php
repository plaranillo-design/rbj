<?php
session_start();
include '../config.php';

// Get search parameters
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$rating = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'relevance';

// Build search query
$search_conditions = [];
$params = [];
$types = "";

// Text search
if (!empty($query)) {
    $search_conditions[] = "(t.name LIKE ? OR t.description LIKE ? OR t.category LIKE ?)";
    $search_term = "%$query%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

// Category filter
if (!empty($category)) {
    $search_conditions[] = "t.category = ?";
    $params[] = $category;
    $types .= "s";
}

// Price range
if ($min_price > 0) {
    $search_conditions[] = "t.base_price >= ?";
    $params[] = $min_price;
    $types .= "d";
}
if ($max_price > 0) {
    $search_conditions[] = "t.base_price <= ?";
    $params[] = $max_price;
    $types .= "d";
}

// Rating filter (products with average rating >= specified)
if ($rating > 0) {
    $search_conditions[] = "t.id IN (
        SELECT r.order_id FROM reviews r
        JOIN orders o ON r.order_id = o.id
        GROUP BY r.order_id
        HAVING AVG(r.rating) >= ?
    )";
    $params[] = $rating;
    $types .= "i";
}

// Base query
$base_query = "
    SELECT t.*,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.id) as review_count,
           COUNT(DISTINCT f.id) as favorite_count
    FROM customization_templates t
    LEFT JOIN orders o ON t.id = o.customization LIKE CONCAT('%', t.name, '%')
    LEFT JOIN reviews r ON o.id = r.order_id
    LEFT JOIN favorites f ON t.id = f.customization_name LIKE CONCAT('%', t.name, '%')
    WHERE t.is_active = 1
";

// Add search conditions
if (!empty($search_conditions)) {
    $base_query .= " AND " . implode(" AND ", $search_conditions);
}

// Group by and add sorting
$base_query .= " GROUP BY t.id";

// Add sorting
switch ($sort) {
    case 'price_low':
        $base_query .= " ORDER BY t.base_price ASC";
        break;
    case 'price_high':
        $base_query .= " ORDER BY t.base_price DESC";
        break;
    case 'rating':
        $base_query .= " ORDER BY avg_rating DESC, review_count DESC";
        break;
    case 'popular':
        $base_query .= " ORDER BY favorite_count DESC, review_count DESC";
        break;
    case 'newest':
        $base_query .= " ORDER BY t.created_at DESC";
        break;
    default: // relevance
        if (!empty($query)) {
            $base_query .= " ORDER BY
                CASE
                    WHEN t.name LIKE ? THEN 1
                    WHEN t.description LIKE ? THEN 2
                    WHEN t.category LIKE ? THEN 3
                    ELSE 4
                END,
                t.name ASC";
            $params[] = "$query%";
            $params[] = "%$query%";
            $params[] = "%$query%";
            $types .= "sss";
        } else {
            $base_query .= " ORDER BY t.name ASC";
        }
}

$stmt = $conn->prepare($base_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();

// Get filter options
$category_query = "SELECT DISTINCT category FROM customization_templates WHERE is_active = 1 ORDER BY category";
$categories = $conn->query($category_query);

$price_query = "SELECT MIN(base_price) as min_price, MAX(base_price) as max_price FROM customization_templates WHERE is_active = 1";
$price_range = $conn->query($price_query)->fetch_assoc();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Advanced Search - MotoFit</title>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
<style>
body { min-height:100vh; background: linear-gradient(135deg,#1b1b1b,#111); color:white; padding-top:100px; font-family:"Montserrat",sans-serif; }
.navbar { position:fixed; top:0; left:0; right:0; display:flex; justify-content:space-between; align-items:center; padding:10px 50px; background: rgba(0,0,0,0.8); z-index:999; }
.navbar .logo { display:flex; align-items:center; gap:10px; color:white; text-decoration:none; font-size:22px; font-weight:700; }
.navbar .logo img { height: 60px; width:auto; }
.navbar .nav-links { display:flex; align-items:center; gap:15px; }
.navbar .nav-links a { color:white; text-decoration:none; font-weight:500; margin-left:15px; }
.navbar .nav-links a:hover { text-decoration:underline; }

.wrapper { max-width:1400px; margin:auto; padding:20px; }
.wrapper h1 { text-align:center; margin-bottom:30px; font-size:36px; background: linear-gradient(45deg, #27ae60, #2ecc71); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }

.search-container { display:grid; grid-template-columns: 300px 1fr; gap:30px; margin-bottom:30px; }
.filters { background: rgba(0,0,0,0.6); padding: 25px; border-radius: 15px; height:fit-content; }
.filters h3 { margin-bottom:20px; color:#27ae60; }

.filter-group { margin-bottom:25px; }
.filter-group label { display:block; margin-bottom:8px; font-weight:600; }
.filter-group input, .filter-group select { width:100%; padding:10px; border:2px solid rgba(255,255,255,0.5); border-radius:8px; background:rgba(0,0,0,0.8); color:white; }
.filter-group input:focus, .filter-group select:focus { outline:none; border-color:#27ae60; }

.price-range { display:flex; gap:10px; }
.price-range input { flex:1; }

.rating-stars { display:flex; gap:5px; margin-top:10px; }
.star { color: rgba(255,255,255,0.3); cursor:pointer; font-size:20px; }
.star.active { color: #f39c12; }

.btn { width:100%; padding:12px; background:linear-gradient(45deg,#27ae60,#2ecc71); color:white; border:none; border-radius:25px; font-weight:600; cursor:pointer; margin-top:20px; }
.btn:hover { transform:translateY(-2px); box-shadow:0 5px 15px rgba(39,174,96,0.4); }

.results { background: rgba(0,0,0,0.6); padding: 25px; border-radius: 15px; }
.results-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
.results-count { color: rgba(255,255,255,0.7); }

.sort-select { padding:8px 12px; border:2px solid rgba(255,255,255,0.5); border-radius:20px; background:rgba(0,0,0,0.8); color:white; }

.products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; margin-top:20px; }
.product-card { background: rgba(0,0,0,0.8); border-radius: 12px; overflow: hidden; transition: transform 0.3s ease; border: 1px solid rgba(255,255,255,0.1); }
.product-card:hover { transform: translateY(-5px); }
.product-image { height: 180px; background: linear-gradient(45deg, #27ae60, #2ecc71); display: flex; align-items: center; justify-content: center; position: relative; }
.product-image img { max-width: 100%; max-height: 100%; object-fit: contain; }
.product-content { padding: 20px; }
.product-content h3 { margin: 0 0 8px 0; color: #27ae60; font-size: 16px; }
.product-content p { margin: 0 0 12px 0; color: rgba(255,255,255,0.8); font-size: 13px; line-height: 1.3; }
.product-meta { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
.product-price { font-size: 18px; font-weight: bold; color: #27ae60; }
.product-rating { display: flex; align-items: center; gap: 5px; }
.product-rating .stars { display: flex; gap: 2px; }
.product-rating .star { font-size: 12px; color: #f39c12; }
.product-rating .rating-text { font-size: 12px; color: rgba(255,255,255,0.7); }
.product-actions { display: flex; gap: 8px; }
.product-actions a, .product-actions button { flex: 1; padding: 8px 12px; border: none; border-radius: 15px; font-weight: 600; cursor: pointer; text-decoration: none; text-align: center; font-size: 12px; }
.product-actions .btn-primary { background: linear-gradient(45deg, #27ae60, #2ecc71); color: white; }
.product-actions .btn-secondary { background: rgba(255,255,255,0.1); color: white; border: 1px solid rgba(255,255,255,0.3); }

.empty-state { text-align: center; padding: 80px 20px; color: rgba(255,255,255,0.7); }
.empty-state i { font-size: 64px; margin-bottom: 20px; display: block; }
.empty-state h2 { margin-bottom: 10px; }

@media(max-width:768px){ .search-container{grid-template-columns:1fr;} .navbar{padding:10px 20px;} .results-header{flex-direction:column; gap:15px;} }
</style>
</head>
<body>

<div class="wrapper">
  <h1>Advanced Product Search</h1>

  <div class="search-container">
    <!-- Filters Sidebar -->
    <div class="filters">
      <h3>Filters</h3>
      <form method="GET" action="advanced_search.php" id="searchForm">

        <div class="filter-group">
          <label for="q">Search Keywords</label>
          <input type="text" id="q" name="q" placeholder="Product name, description..." value="<?php echo htmlspecialchars($query); ?>">
        </div>

        <div class="filter-group">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="">All Categories</option>
            <?php
            $categories->data_seek(0);
            while ($cat = $categories->fetch_assoc()): ?>
              <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars(ucfirst($cat['category'])); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="filter-group">
          <label>Price Range</label>
          <div class="price-range">
            <input type="number" name="min_price" placeholder="Min $" step="0.01" value="<?php echo $min_price > 0 ? $min_price : ''; ?>">
            <input type="number" name="max_price" placeholder="Max $" step="0.01" value="<?php echo $max_price > 0 ? $max_price : ''; ?>">
          </div>
        </div>

        <div class="filter-group">
          <label>Minimum Rating</label>
          <div class="rating-stars" id="ratingFilter">
            <i class='bx bx-star star' data-rating="1"></i>
            <i class='bx bx-star star' data-rating="2"></i>
            <i class='bx bx-star star' data-rating="3"></i>
            <i class='bx bx-star star' data-rating="4"></i>
            <i class='bx bx-star star' data-rating="5"></i>
          </div>
          <input type="hidden" name="rating" id="ratingInput" value="<?php echo $rating; ?>">
        </div>

        <button type="submit" class="btn">Apply Filters</button>
        <a href="advanced_search.php" style="display:block; text-align:center; margin-top:10px; color:#27ae60; text-decoration:none;">Clear All</a>
      </form>
    </div>

    <!-- Results -->
    <div class="results">
      <div class="results-header">
        <div class="results-count">
          <?php echo $products->num_rows; ?> product<?php echo $products->num_rows !== 1 ? 's' : ''; ?> found
        </div>
        <div>
          <select name="sort" class="sort-select" onchange="changeSort(this.value)">
            <option value="relevance" <?php echo $sort === 'relevance' ? 'selected' : ''; ?>>Relevance</option>
            <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
            <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
            <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
            <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
          </select>
        </div>
      </div>

      <?php if ($products->num_rows > 0): ?>
        <div class="products-grid">
          <?php while ($product = $products->fetch_assoc()): ?>
            <div class="product-card">
              <div class="product-image">
                <?php if (!empty($product['image_path'])): ?>
                  <img src="../templates/<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                <?php else: ?>
                  <i class='bx bx-image' style="font-size: 32px; color: rgba(255,255,255,0.5);"></i>
                <?php endif; ?>
              </div>
              <div class="product-content">
                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                <p><?php echo htmlspecialchars(substr($product['description'], 0, 80)); ?>...</p>

                <div class="product-meta">
                  <div class="product-price">$<?php echo number_format($product['base_price'], 2); ?></div>
                  <div class="product-rating">
                    <div class="stars">
                      <?php
                      $rating = round($product['avg_rating']);
                      for ($i = 1; $i <= 5; $i++):
                        $star_class = $i <= $rating ? 'filled' : 'empty';
                      ?>
                        <i class='bx bx-star star <?php echo $star_class; ?>'></i>
                      <?php endfor; ?>
                    </div>
                    <span class="rating-text">(<?php echo $product['review_count']; ?>)</span>
                  </div>
                </div>

                <div class="product-actions">
                  <a href="test_customize.php?template=<?php echo $product['id']; ?>" class="btn-primary">Customize</a>
                  <button class="btn-secondary" onclick="addToCart(<?php echo $product['id']; ?>)">
                    <i class='bx bx-cart-add'></i> Add to Cart
                  </button>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <i class='bx bx-search-alt'></i>
          <h2>No products found</h2>
          <p>Try adjusting your search criteria or browse our shop.</p>
          <a href="catalog.php" class="btn" style="margin-top: 20px;">Browse Shop</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function changeSort(sortValue) {
  const url = new URL(window.location);
  url.searchParams.set('sort', sortValue);
  window.location.href = url.toString();
}

function addToCart(productId) {
  // Simple add to cart - in real app would use AJAX
  alert('Add to cart functionality would be implemented here with AJAX calls to maintain search state.');
}

// Rating filter functionality
document.addEventListener('DOMContentLoaded', function() {
  const ratingStars = document.querySelectorAll('#ratingFilter .star');
  const ratingInput = document.getElementById('ratingInput');
  const currentRating = parseInt(ratingInput.value);

  // Set initial state
  ratingStars.forEach((star, index) => {
    if (index < currentRating) {
      star.classList.add('active');
    }
  });

  // Handle clicks
  ratingStars.forEach((star, index) => {
    star.addEventListener('click', function() {
      const rating = index + 1;
      ratingInput.value = rating;

      // Update visual state
      ratingStars.forEach((s, i) => {
        if (i < rating) {
          s.classList.add('active');
        } else {
          s.classList.remove('active');
        }
      });

      // Auto-submit form
      document.getElementById('searchForm').submit();
    });
  });
});
</script>

<?php include __DIR__ . '/partials/user_footer.php'; ?>

</body>
</html>




