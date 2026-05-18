<?php
session_start();
include("includes/db.php");
include("includes/header.php");

// Initialize cart if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle add to cart
if (isset($_GET['action']) && $_GET['action'] === 'add' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    // Fetch product details from DB
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['quantity']++;
        } else {
            $_SESSION['cart'][$id] = [
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'quantity' => 1
            ];
        }
        echo "<p class='success-msg'>✅ {$product['name']} added to cart!</p>";
    } else {
        echo "<p class='error-msg'>❌ Product not found.</p>";
    }
}

// Handle remove from cart
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    if (isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
        echo "<p class='success-msg'>🗑️ Item removed from cart.</p>";
    }
}

// Handle update quantities
if (isset($_POST['update'])) {
    foreach ($_POST['qty'] as $id => $qty) {
        $_SESSION['cart'][$id]['quantity'] = max(1, intval($qty));
    }
}

// ✅ Handle checkout → save order and redirect
if (isset($_POST['checkout'])) {
    if (!empty($_SESSION['cart'])) {
        $total = 0;
        foreach ($_SESSION['cart'] as $id => $item) {
            $total += $item['price'] * $item['quantity'];
        }

        // Use PHP date for timestamp (works in MySQL and SQLite)
        $created_at = date('Y-m-d H:i:s'); 

        // Insert order summary
        $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status, created_at) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $total, 'Confirmed', $created_at]);
        $order_id = $conn->lastInsertId();

        // Insert product-level details
        foreach ($_SESSION['cart'] as $id => $item) {
            $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $id, $item['quantity'], $item['price']]);
        }

        // Clear cart
        $_SESSION['cart'] = [];

        echo "<h2 class='page-title'>💳 Payment Gateway</h2>";
        echo "<p>✅ Order #{$order_id} confirmed successfully!</p>";
        echo "<p>Redirecting to My Orders...</p>";

        echo "<script>
                setTimeout(function() {
                    window.location.href = 'orders.php';
                }, 3000);
              </script>";

        include("includes/footer.php");
        exit();
    }
}

echo "<h2 class='page-title'>🛒 Your Cart</h2>";

if (!empty($_SESSION['cart'])) {
    $total = 0;
    echo "<form method='post'>";
    echo "<table style='width:80%; margin:auto; border-collapse:collapse; text-align:center;'>";
    echo "<tr style='background:#27ae60; color:#fff;'>
            <th>Image</th>
            <th>Product</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
            <th>Action</th>
          </tr>";

    foreach ($_SESSION['cart'] as $id => $item) {
        $subtotal = $item['price'] * $item['quantity'];
        $total += $subtotal;
        echo "<tr style='border-bottom:1px solid #ddd;'>
                <td><img src='".htmlspecialchars($item['image'])."' width='80'></td>
                <td>".htmlspecialchars($item['name'])."</td>
                <td>₹".htmlspecialchars($item['price'])."</td>
                <td><input type='number' name='qty[$id]' value='".$item['quantity']."' min='1' style='width:60px; text-align:center;'></td>
                <td>₹".$subtotal."</td>
                <td><a href='cart.php?action=remove&id=$id' class='button'>Remove</a></td>
              </tr>";
    }

    echo "<tr style='font-weight:bold;'>
            <td colspan='4' style='text-align:right;'>Total:</td>
            <td colspan='2'>₹".$total."</td>
          </tr>";
    echo "</table>";

    echo "<div style='text-align:center; margin-top:20px;'>
            <button type='submit' name='update' class='button-green'>Update Cart</button>
            <button type='submit' name='checkout' class='button-green'>Proceed to Pay</button>
          </div>";
    echo "</form>";
} else {
    echo "<p class='error-msg'>🛒 Your cart is empty.</p>";
}

include("includes/footer.php");
?>
