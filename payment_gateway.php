<?php
session_start();
include("includes/db.php");

$user_id = $_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0);
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$method = $_GET['method'] ?? $_SESSION['payment_method'] ?? 'Online Payment';

if (!$user_id) {
    header('Location: login.php');
    exit;
}

// Prepare variables
$order = null;
$order_items = [];
$cart_items = [];
$cart_total = 0;

if ($order_id) {
    // Get existing order details
    $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        header('Location: orders.php');
        exit;
    }

    // Get order items
    $stmt = $conn->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Build order preview from cart
    $stmt = $conn->prepare("SELECT c.product_id, c.quantity, p.name, p.price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cart_items as $it) {
        $cart_total += $it['price'] * $it['quantity'];
    }
}

// Handle payment confirmation (require explicit confirm_payment flag)
$payment_confirmed = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment']) && $_POST['confirm_payment'] == '1') {
    // If order exists, just update status; otherwise create order now and populate order_items
    if ($order_id && $order) {
        $payment_confirmed = true;

        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        if ($method === 'Cash on Delivery') {
            $new_status = 'Pending';
            $note = 'Awaiting payment on delivery - Order Confirmed';
        } else {
            $new_status = 'Confirmed';
            $note = 'Payment completed successfully - Order Confirmed';
        }
        $stmt->execute([$new_status, $order_id]);
        $tracking_stmt = $conn->prepare("INSERT INTO order_tracking(order_id, status, notes) VALUES(?,?,?)");
        $tracking_stmt->execute([$order_id, $new_status, $note]);
    } else {
        // Create order now from cart
        $payment_confirmed = true;
        $total_amount = $cart_total;
        $payment_mode = $method;

        $initial_status = ($payment_mode === 'Cash on Delivery') ? 'Pending' : 'Confirmed';
        $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status, payment_mode) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $total_amount, $initial_status, $payment_mode]);
        $new_order_id = $conn->lastInsertId();

        // Insert order items from cart
        $insert_item = $conn->prepare("INSERT INTO order_items(order_id, product_id, quantity, price) VALUES(?,?,?,?)");
        foreach ($cart_items as $it) {
            $insert_item->execute([$new_order_id, $it['product_id'], $it['quantity'], $it['price']]);
        }

        // Insert initial tracking
        $note = ($payment_mode === 'Cash on Delivery') ? 'Awaiting payment on delivery' : 'Payment received and order confirmed';
        $tracking_stmt = $conn->prepare("INSERT INTO order_tracking(order_id, status, notes) VALUES(?,?,?)");
        $tracking_stmt->execute([$new_order_id, $initial_status, $note]);

        // Clear cart
        $conn->exec("DELETE FROM cart WHERE user_id=" . (int)$user_id);

        // Set order variables for the success screen
        $order_id = $new_order_id;
        $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $conn->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $stmt->execute([$order_id]);
        $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

include("includes/header.php");
?>

<style>
body {
    background: #f3f6fb;
}

.payment-wrapper {
    width: 95%;
    max-width: 700px;
    margin: 50px auto;
}

.payment-header {
    text-align: center;
    margin-bottom: 40px;
}

.payment-header h1 {
    font-size: 32px;
    color: #1f2937;
    margin: 0 0 10px;
}

.payment-header p {
    color: #666;
    margin: 0;
}

.payment-card {
    background: white;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.order-info {
    background: #f8fafc;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    border-left: 4px solid #2563eb;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
}

.info-label {
    color: #666;
    font-weight: bold;
}

.info-value {
    color: #1f2937;
    font-weight: bold;
}

.order-items {
    background: #f8fafc;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.order-items h4 {
    margin-top: 0;
    color: #1f2937;
}

.item-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #e5e7eb;
}

.item-row:last-child {
    border-bottom: none;
}

.item-name {
    flex: 1;
}

.item-price {
    text-align: right;
    font-weight: bold;
    color: #2563eb;
}

.payment-method-display {
    text-align: center;
    margin: 20px 0;
    padding: 20px;
    background: linear-gradient(135deg, #e0f2fe, #f0f9ff);
    border-radius: 10px;
    border: 2px solid #2563eb;
}

.method-icon {
    font-size: 48px;
    margin-bottom: 10px;
}

.method-name {
    font-size: 20px;
    font-weight: bold;
    color: #1f2937;
}

.payment-form {
    margin: 20px 0;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #1f2937;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.payment-button {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #16a34a, #22c55e);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s;
    margin-top: 10px;
}

.payment-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(22, 163, 74, 0.3);
}

.payment-info {
    background: #fef3c7;
    border-left: 4px solid #f59e0b;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.payment-info strong {
    color: #92400e;
}

.payment-info ul {
    margin: 10px 0;
    padding-left: 20px;
}

.payment-info li {
    margin: 5px 0;
}

.success-box {
    background: #dcfce7;
    border: 2px solid #16a34a;
    color: #166534;
    padding: 30px;
    border-radius: 15px;
    text-align: center;
}

.success-box h2 {
    margin: 0 0 15px;
    color: #166534;
}

.success-box p {
    margin: 10px 0;
    font-size: 16px;
}

.success-box .btn {
    display: inline-block;
    padding: 12px 24px;
    background: #16a34a;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    margin-top: 15px;
    margin-right: 10px;
    transition: 0.3s;
}

.success-box .btn:hover {
    background: #15803d;
}

.security-badge {
    text-align: center;
    margin-top: 20px;
    font-size: 12px;
    color: #666;
}

.alert-demo {
    background: #fee2e2;
    border-left: 4px solid #dc2626;
    color: #991b1b;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.alert-demo strong {
    color: #7f1d1d;
}

@media (max-width: 600px) {
    .payment-wrapper {
        margin: 20px auto;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="payment-wrapper">
    
    <div class="payment-header">
        <h1>💳 Payment Processing</h1>
        <p>Order #<?= $order_id ?></p>
    </div>
    
    <?php if ($payment_confirmed): ?>
        
        <!-- SUCCESS SCREEN -->
        <div class="payment-card">
            <div class="success-box">
                <h2>✅ Order Confirmed!</h2>
                <p>Your order has been successfully processed.</p>
                <p>Order ID: <strong>#<?= $order_id ?></strong></p>
                <p>Total Amount: <strong>₹<?= number_format($order['total_amount'], 2) ?></strong></p>
                
                <?php if ($method === 'Cash on Delivery'): ?>
                    <div style="margin-top: 20px; background: white; padding: 15px; border-radius: 8px;">
                        <p style="margin: 0;">🚚 <strong>Cash on Delivery</strong></p>
                        <p style="margin: 10px 0 0; font-size: 14px;">You'll pay ₹<?= number_format($order['total_amount'], 2) ?> when the order arrives.</p>
                    </div>
                <?php else: ?>
                    <div style="margin-top: 20px; background: white; padding: 15px; border-radius: 8px;">
                        <p style="margin: 0;">✓ <strong>Payment Received</strong></p>
                        <p style="margin: 10px 0 0; font-size: 14px;">Payment method: <?= htmlspecialchars($method) ?></p>
                    </div>
                <?php endif; ?>
                
                <div>
                    <a href="tracker.php?order_id=<?= $order_id ?>" class="btn">📍 Track Your Order</a>
                    <a href="index.php" class="btn" style="background: #2563eb;">🛍️ Continue Shopping</a>
                </div>
            </div>
        </div>
        
    <?php else: ?>
        
        <!-- PAYMENT PROCESSING SCREEN -->
        <div class="payment-card">
            
            <div class="order-info">
                <div class="info-row">
                    <span class="info-label">Order ID:</span>
                    <span class="info-value">#<?= $order_id ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Total Amount:</span>
                    <span class="info-value">₹<?= number_format($order['total_amount'], 2) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Payment Method:</span>
                    <span class="info-value"><?= htmlspecialchars($method) ?></span>
                </div>
            </div>
            
            <?php if (!empty($order_items)): ?>
                <div class="order-items">
                    <h4>📦 Order Items</h4>
                    <?php foreach ($order_items as $item): ?>
                        <div class="item-row">
                            <span class="item-name">
                                <?= htmlspecialchars($item['name']) ?> (Qty: <?= $item['quantity'] ?>)
                            </span>
                            <span class="item-price">₹<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- PAYMENT METHOD SPECIFIC FORMS -->
            
            <?php if ($method === 'Cash on Delivery'): ?>
                
                <!-- Cash on Delivery -->
                <div class="payment-method-display">
                    <div class="method-icon">🚚</div>
                    <div class="method-name">Cash on Delivery</div>
                </div>
                
                <div class="payment-info">
                    <strong>📝 Important Instructions:</strong>
                    <ul>
                        <li>Your order will be delivered within 3-5 business days</li>
                        <li>You'll pay ₹<?= number_format($order['total_amount'], 2) ?> to the delivery agent</li>
                        <li>Make sure someone is available to receive the delivery</li>
                        <li>You'll receive SMS updates for delivery status</li>
                    </ul>
                </div>
                
                <form method="post" class="payment-form">
                    <input type="hidden" name="confirm_payment" value="1">
                    <button type="submit" class="payment-button">✅ Confirm Cash on Delivery Order</button>
                </form>
                
            <?php elseif ($method === 'UPI'): ?>
                
                <!-- UPI Payment -->
                <div class="payment-method-display">
                    <div class="method-icon">📱</div>
                    <div class="method-name">UPI Payment</div>
                </div>
                
                <div class="payment-info">
                    <strong>🔒 Secure Payment:</strong> Enter your UPI details to complete payment
                </div>
                
                <div class="alert-demo">
                    <strong>Demo Mode:</strong> Use any valid UPI ID for testing (e.g., test@okhdfcbank)
                </div>
                
                <form method="post" class="payment-form">
                    <input type="hidden" name="confirm_payment" value="1">
                    <div class="form-group">
                        <label for="upi_id">UPI ID *</label>
                        <input type="text" id="upi_id" name="upi_id" placeholder="yourname@okhdfcbank" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="upi_pin">UPI PIN (Demo) *</label>
                        <input type="password" id="upi_pin" name="upi_pin" placeholder="1234" maxlength="4" required>
                    </div>
                    
                    <div style="background: #e0f2fe; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                        <p style="margin: 0; color: #1e40af; font-size: 14px;">
                            <strong>Amount to Pay:</strong> ₹<?= number_format($order['total_amount'], 2) ?>
                        </p>
                    </div>
                    
                    <button type="submit" class="payment-button">💸 Pay ₹<?= number_format($order['total_amount'], 2) ?> via UPI</button>
                </form>
                
            <?php elseif ($method === 'Net Banking'): ?>
                <!-- Net Banking -->
                <div class="payment-method-display">
                    <div class="method-icon">🏦</div>
                    <div class="method-name">Net Banking</div>
                </div>

                <div class="payment-info">
                    <strong>🔒 Secure Net Banking:</strong> You'll be redirected to your bank's portal to complete payment.
                </div>

                <form method="post" class="payment-form">
                    <input type="hidden" name="confirm_payment" value="1">
                    <div class="form-group">
                        <label for="bank">Select Bank</label>
                        <select id="bank" name="bank" required>
                            <option value="">-- Select Bank --</option>
                            <option value="hdfc">HDFC Bank</option>
                            <option value="icic">ICICI Bank</option>
                            <option value="sbi">State Bank of India</option>
                            <option value="axis">Axis Bank</option>
                        </select>
                    </div>
                    <button type="submit" class="payment-button">🔐 Proceed to Bank Portal</button>
                </form>

            <?php elseif ($method === 'Wallet'): ?>
                <!-- Wallet Payment -->
                <div class="payment-method-display">
                    <div class="method-icon">👛</div>
                    <div class="method-name">Wallet</div>
                </div>

                <div class="payment-info">
                    <strong>🔒 Wallet Payment:</strong> Select your wallet and complete payment in the wallet app.
                </div>

                <form method="post" class="payment-form">
                    <input type="hidden" name="confirm_payment" value="1">
                    <div class="form-group">
                        <label for="wallet">Choose Wallet</label>
                        <select id="wallet" name="wallet" required>
                            <option value="">-- Select Wallet --</option>
                            <option value="paytm">Paytm</option>
                            <option value="phonepe">PhonePe</option>
                            <option value="mobikwik">MobiKwik</option>
                        </select>
                    </div>
                    <button type="submit" class="payment-button">💸 Pay ₹<?= number_format($order['total_amount'], 2) ?> with Wallet</button>
                </form>

            <?php else: ?>
                
                <!-- Online Payment (Credit Card / Debit Card) -->
                <div class="payment-method-display">
                    <div class="method-icon">💳</div>
                    <div class="method-name">Online Payment</div>
                </div>
                
                <div class="payment-info">
                    <strong>🔒 Secure Payment:</strong> Your transaction is encrypted with SSL security
                </div>
                
                <div class="alert-demo">
                    <strong>Demo Mode:</strong> This is a demo payment gateway. Use test card details for testing.
                </div>
                
                <form method="post" class="payment-form">
                    <input type="hidden" name="confirm_payment" value="1">
                    <div class="form-group">
                        <label for="card_number">Card Number *</label>
                        <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="expiry">Expiry Date (MM/YY) *</label>
                            <input type="text" id="expiry" name="expiry" placeholder="12/25" maxlength="5" required>
                        </div>
                        <div class="form-group">
                            <label for="cvv">CVV *</label>
                            <input type="password" id="cvv" name="cvv" placeholder="123" maxlength="3" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="card_name">Cardholder Name *</label>
                        <input type="text" id="card_name" name="card_name" placeholder="JOHN DOE" required>
                    </div>
                    
                    <div style="background: #e0f2fe; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                        <p style="margin: 0; color: #1e40af; font-size: 14px;">
                            <strong>Amount to Pay:</strong> ₹<?= number_format($order['total_amount'], 2) ?>
                        </p>
                    </div>
                    
                    <button type="submit" class="payment-button">💳 Complete Payment</button>
                </form>
                
            <?php endif; ?>
            
            <div class="security-badge">
                🔒 This page is protected by SSL encryption | All transactions are secure
            </div>
        </div>
        
    <?php endif; ?>
</div>

<?php include("includes/footer.php"); ?>
