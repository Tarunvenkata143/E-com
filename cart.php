<?php
session_start();
include("includes/db.php");

// Initialize cart if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$user_id = $_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0);

// Handle add to cart
if (isset($_GET['action']) && $_GET['action'] === 'add' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];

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

        $_SESSION['flash_message'] = "✅ {$product['name']} added to cart!";
    } else {
        $_SESSION['flash_message'] = "❌ Product not found.";
    }

    header('Location: cart.php');
    exit();
}

// Handle remove
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    if (isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
        $_SESSION['flash_message'] = "🗑️ Item removed from cart.";
    }

    header('Location: cart.php');
    exit();
}

// Handle update quantity
if (isset($_POST['update'])) {
    foreach ($_POST['qty'] as $id => $qty) {
        $_SESSION['cart'][$id]['quantity'] = max(1, intval($qty));
    }

    $_SESSION['flash_message'] = "✅ Cart updated successfully!";
    header("Location: cart.php");
    exit();
}

// Handle checkout before any HTML output is sent
if (isset($_POST['checkout'])) {

    if (empty($user_id)) {
        $_SESSION['flash_message'] = "❌ Please login before proceeding to pay.";
        header('Location: cart.php');
        exit();

    } elseif (empty($_SESSION['cart'])) {
        $_SESSION['flash_message'] = "🛒 Your cart is empty.";
        header('Location: cart.php');
        exit();

    } else {
        header('Location: checkout.php');
        exit();
    }
}

include("includes/header.php");
?>

<style>
body{
    background:#f4f7fb;
    font-family:Arial, sans-serif;
}

.cart-container{
    width:95%;
    max-width:1200px;
    margin:40px auto;
}

.page-title{
    text-align:center;
    color:#2c3e50;
    margin-bottom:30px;
    font-size:36px;
}

.alert{
    width:90%;
    margin:20px auto;
    padding:15px;
    border-radius:10px;
    text-align:center;
    font-weight:bold;
}

.success-msg{
    background:#d4edda;
    color:#155724;
}

.error-msg{
    background:#f8d7da;
    color:#721c24;
}

.cart-table{
    width:100%;
    border-collapse:collapse;
    background:#fff;
    border-radius:15px;
    overflow:hidden;
    box-shadow:0 4px 12px rgba(0,0,0,0.1);
}

.cart-table th{
    background:#27ae60;
    color:#fff;
    padding:18px;
    font-size:18px;
}

.cart-table td{
    padding:18px;
    text-align:center;
    border-bottom:1px solid #eee;
}

.cart-table tr:hover{
    background:#f9f9f9;
}

.product-img{
    width:90px;
    height:90px;
    object-fit:cover;
    border-radius:10px;
}

.qty-input{
    width:70px;
    padding:8px;
    border:1px solid #ccc;
    border-radius:8px;
    text-align:center;
    font-size:16px;
}

.total-row{
    background:#f8f8f8;
    font-size:20px;
    font-weight:bold;
}

.button-group{
    text-align:center;
    margin-top:30px;
}

.btn{
    padding:14px 28px;
    border:none;
    border-radius:10px;
    font-size:16px;
    cursor:pointer;
    text-decoration:none;
    display:inline-block;
    margin:10px;
    transition:0.3s;
}

.btn-update{
    background:#3498db;
    color:#fff;
}

.btn-update:hover{
    background:#2980b9;
}

.btn-pay{
    background:#27ae60;
    color:#fff;
}

.btn-pay:hover{
    background:#1e8449;
}

.btn-remove{
    background:#e74c3c;
    color:#fff;
    padding:10px 18px;
    border-radius:8px;
    text-decoration:none;
}

.btn-remove:hover{
    background:#c0392b;
}

.empty-cart{
    text-align:center;
    background:#fff;
    padding:50px;
    border-radius:15px;
    box-shadow:0 4px 12px rgba(0,0,0,0.1);
}

.payment-box{
    width:60%;
    margin:40px auto;
    background:#fff;
    padding:40px;
    border-radius:15px;
    text-align:center;
    box-shadow:0 4px 12px rgba(0,0,0,0.1);
}

.payment-box h2{
    color:#27ae60;
    margin-bottom:20px;
}
</style>

<div class="cart-container">

<?php
if (isset($_SESSION['flash_message'])) {
    echo "<div class='alert success-msg'>" . htmlspecialchars($_SESSION['flash_message']) . "</div>";
    unset($_SESSION['flash_message']);
}

echo "<h1 class='page-title'>🛒 Shopping Cart</h1>";

if (!empty($_SESSION['cart'])) {

    $total = 0;

    echo "<form method='post'>";

    echo "
    <table class='cart-table'>
        <tr>
            <th>Image</th>
            <th>Product</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
            <th>Action</th>
        </tr>
    ";

    foreach ($_SESSION['cart'] as $id => $item) {

        $subtotal = $item['price'] * $item['quantity'];
        $total += $subtotal;

        echo "
        <tr>
            <td>
                <img src='".htmlspecialchars($item['image'])."' class='product-img'>
            </td>

            <td>
                <strong>".htmlspecialchars($item['name'])."</strong>
            </td>

            <td>
                ₹".number_format($item['price'],2)."
            </td>

            <td>
                <input 
                    type='number' 
                    name='qty[$id]' 
                    value='".$item['quantity']."' 
                    min='1'
                    class='qty-input'
                >
            </td>

            <td>
                ₹".number_format($subtotal,2)."
            </td>

            <td>
                <a 
                    href='cart.php?action=remove&id=$id'
                    class='btn-remove'
                >
                    Remove
                </a>
            </td>
        </tr>
        ";
    }

    echo "
        <tr class='total-row'>
            <td colspan='4' style='text-align:right;'>
                Grand Total:
            </td>

            <td colspan='2'>
                ₹".number_format($total,2)."
            </td>
        </tr>
    ";

    echo "</table>";

    echo "
    <div class='button-group'>
        <button type='submit' name='update' class='btn btn-update'>
            🔄 Update Cart
        </button>
    ";

    if (!empty($user_id)) {

        echo "
        <button type='submit' name='checkout' class='btn btn-pay'>
            💳 Proceed To Pay
        </button>
        ";

    } else {

        echo "
        <a href='login.php' class='btn btn-pay'>
            🔐 Login To Pay
        </a>
        ";
    }

    echo "
    </div>
    ";

    echo "</form>";

} else {

    echo "
    <div class='empty-cart'>
        <h2>🛒 Your cart is empty</h2>
        <p>Add products to continue shopping.</p>
    </div>
    ";
}
?>

</div>

<?php include("includes/footer.php"); ?>