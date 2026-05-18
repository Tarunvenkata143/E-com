<?php
session_start();
include("includes/db.php");
include("includes/header.php");

// If category filter is applied
$cat = isset($_GET['cat']) ? $_GET['cat'] : null;

if ($cat) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE category = ?");
    $stmt->execute([$cat]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $conn->query("SELECT * FROM products");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<h2 class="page-title">🌿 Welcome to Nutrition Store</h2>

<!-- Categories Bar -->
<div class="categories" style="background:#f4f4f4; padding:12px; text-align:center; margin-bottom:20px;">
  <a href="index.php?cat=seedsnuts" style="margin:0 20px; text-decoration:none; color:#333; font-weight:bold;">Seeds & Nuts</a>
  <a href="index.php?cat=watches" style="margin:0 20px; text-decoration:none; color:#333; font-weight:bold;">Watches</a>
  <a href="index.php?cat=medicine" style="margin:0 20px; text-decoration:none; color:#333; font-weight:bold;">Medicine</a>
  <a href="index.php" style="margin:0 20px; text-decoration:none; color:#333; font-weight:bold;">All Products</a>
</div>

<div style="display:flex; flex-wrap:wrap; justify-content:center;">
<?php if ($products && count($products) > 0): ?>
  <?php foreach ($products as $p): ?>
    <div class="product-card" style="border:1px solid #ddd; border-radius:5px; margin:15px; padding:15px; width:200px; text-align:center; background:#fff; box-shadow:0 2px 5px rgba(0,0,0,0.1);">
      <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" width="150" style="border-radius:4px;">
      <h3><?= htmlspecialchars($p['name']) ?></h3>
      <p><?= htmlspecialchars($p['description']) ?></p>
      <p><strong>₹<?= htmlspecialchars($p['price']) ?></strong></p>
      <a href="cart.php?action=add&id=<?= $p['id'] ?>" class="button" style="display:inline-block; background:green; color:white; padding:8px 12px; margin-top:10px; text-decoration:none; border-radius:4px;">Add to Cart</a>
    </div>
  <?php endforeach; ?>
<?php else: ?>
  <p class="error-msg">❌ No products found. Please run <code>add_products.php</code> first.</p>
<?php endif; ?>
</div>

<?php include("includes/footer.php"); ?>
