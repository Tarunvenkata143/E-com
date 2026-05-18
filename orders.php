<?php
session_start();
include("includes/db.php");
include("includes/header.php");

$user_id = $_SESSION['user_id'] ?? 0;

if ($user_id) {
    // Product-level orders
    $stmt1 = $conn->prepare("SELECT o.id, p.name, o.quantity, o.total_price, o.status, o.created_at
                             FROM orders o 
                             JOIN products p ON o.product_id = p.id 
                             WHERE o.user_id = ?
                             ORDER BY o.created_at DESC");
    $stmt1->execute([$user_id]);
    $productOrders = $stmt1->fetchAll(PDO::FETCH_ASSOC);

    // Summary-level orders
    $stmt2 = $conn->prepare("SELECT id, total_amount, status, created_at 
                             FROM orders 
                             WHERE user_id=? 
                             ORDER BY created_at DESC");
    $stmt2->execute([$user_id]);
    $orderSummary = $stmt2->fetchAll(PDO::FETCH_ASSOC);
} else {
    $productOrders = [];
    $orderSummary = [];
    echo "<p class='error-msg'>❌ Please <a href='login.php'>login</a> to view your orders.</p>";
}
?>

<h2 class="page-title">📦 My Orders</h2>

<!-- Product-level details -->
<h3 style="text-align:center; margin-top:20px;">Order Details</h3>
<table style="width:80%; margin:auto; border-collapse:collapse; text-align:center;">
  <tr style="background:#27ae60; color:#fff;">
    <th>Order ID</th>
    <th>Product</th>
    <th>Quantity</th>
    <th>Total Price</th>
    <th>Status</th>
    <th>Date</th>
  </tr>
  <?php if (!empty($productOrders)): ?>
    <?php foreach ($productOrders as $o): ?>
      <tr style="border-bottom:1px solid #ddd;">
        <td>#<?= $o['id'] ?></td>
        <td><?= htmlspecialchars($o['name']) ?></td>
        <td><?= $o['quantity'] ?></td>
        <td>₹<?= $o['total_price'] ?></td>
        <td><?= $o['status'] ?></td>
        <td><?= $o['created_at'] ?></td>
      </tr>
    <?php endforeach; ?>
  <?php else: ?>
    <tr><td colspan="6">🛒 No product-level orders yet. Start shopping!</td></tr>
  <?php endif; ?>
</table>

<!-- Summary-level orders -->
<h3 style="text-align:center; margin-top:40px;">Order Summary</h3>
<table style="width:80%; margin:auto; border-collapse:collapse; text-align:center;">
  <tr style="background:#27ae60; color:#fff;">
    <th>Order ID</th>
    <th>Total Amount</th>
    <th>Status</th>
    <th>Date</th>
  </tr>
  <?php if (!empty($orderSummary)): ?>
    <?php foreach ($orderSummary as $o): ?>
      <tr style="border-bottom:1px solid #ddd;">
        <td>#<?= $o['id'] ?></td>
        <td>₹<?= $o['total_amount'] ?></td>
        <td><?= $o['status'] ?></td>
        <td><?= $o['created_at'] ?></td>
      </tr>
    <?php endforeach; ?>
  <?php else: ?>
    <tr><td colspan="4">🛒 No summary orders yet. Place your first order!</td></tr>
  <?php endif; ?>
</table>

<?php include("includes/footer.php"); ?>
