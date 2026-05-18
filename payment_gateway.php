<?php
session_start();
include("includes/db.php");
include("includes/header.php");

$user_id = $_SESSION['user_id'] ?? 0;

if (!$user_id) {
    echo "<p class='error-msg'>❌ Please <a href='login.php'>login</a> before proceeding to payment.</p>";
    include("includes/footer.php");
    exit();
}

if (empty($_SESSION['cart'])) {
    echo "<p style='color:red;text-align:center;'>🛒 Your cart is empty. Please add items before proceeding to payment.</p>";
    include("includes/footer.php");
    exit();
}

// Calculate total
$total = 0;
foreach ($_SESSION['cart'] as $id => $item) {
    $total += $item['price'] * $item['quantity'];
}

// Save order items in database
$created_at = date('Y-m-d H:i:s');
foreach ($_SESSION['cart'] as $id => $item) {
    $subtotal = $item['price'] * $item['quantity'];
    $stmt = $conn->prepare("INSERT INTO orders (user_id, product_id, quantity, total_price, total_amount, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $id, $item['quantity'], $subtotal, $total, 'Pending', $created_at]);
}

// Clear cart after saving
$_SESSION['cart'] = [];

$order_id = $conn->lastInsertId();

echo "<h2 class='page-title'>💳 Payment Gateway</h2>";
echo "<p style='text-align:center;'>✅ Order created successfully!</p>";
echo "<p style='text-align:center;'>Total Amount: ₹{$total}</p>";
echo "<p style='text-align:center;'>Redirecting to secure payment...</p>";

echo "<script>
        setTimeout(function() {
            window.location.href = 'https://your-payment-provider.com/checkout?order_id={$order_id}&amount={$total}';
        }, 3000);
      </script>";

include("includes/footer.php");
?>
