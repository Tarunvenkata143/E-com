<?php
session_start();
include("includes/db.php");
include("includes/header.php");

// Check if cart exists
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

// Save order in database (basic example)
$stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status, created_at) VALUES (?, ?, ?, NOW())");
$stmt->execute([$_SESSION['user_id'], $total, 'Pending']);
$order_id = $conn->lastInsertId();

// Save product-level details
foreach ($_SESSION['cart'] as $id => $item) {
    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt->execute([$order_id, $id, $item['quantity'], $item['price']]);
}

// Clear cart after saving
$_SESSION['cart'] = [];

echo "<h2 class='page-title'>💳 Payment Gateway</h2>";
echo "<p style='text-align:center;'>✅ Order #{$order_id} created successfully!</p>";
echo "<p style='text-align:center;'>Total Amount: ₹{$total}</p>";
echo "<p style='text-align:center;'>Redirecting to secure payment...</p>";

// Example redirect (replace with Razorpay/PayPal/Stripe integration)
echo "<script>
        setTimeout(function() {
            window.location.href = 'https://your-payment-provider.com/checkout?order_id={$order_id}&amount={$total}';
        }, 3000);
      </script>";

include("includes/footer.php");
?>
