<?php
session_start();
include("includes/db.php");

$user_id = $_SESSION['user_id'] ?? 0;
$success_msg = "";
$error_msg = "";

function createOrder($conn, $user_id, $cart_items, $total, $payment_method) {
    $initial_status = 'Confirmed';
    $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status, payment_mode) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $total, $initial_status, $payment_method]);
    $new_order_id = $conn->lastInsertId();

    $insert_item = $conn->prepare("INSERT INTO order_items(order_id, product_id, quantity, price) VALUES(?,?,?,?)");
    foreach ($cart_items as $it) {
        $insert_item->execute([$new_order_id, $it['product_id'], $it['quantity'], $it['price']]);
    }

    try {
        $tracking_stmt = $conn->prepare("INSERT INTO order_tracking(order_id, status, notes) VALUES(?,?,?)");
        $tracking_stmt->execute([$new_order_id, $initial_status, 'Order placed and confirmed']);
    } catch (Exception $e) {
        // ignore if order_tracking table is not available
    }

    $conn->exec("DELETE FROM cart WHERE user_id=" . (int) $user_id);
    $_SESSION['cart'] = [];

    return $new_order_id;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step'])) {
    $step = (int) $_POST['step'];
} elseif (isset($_GET['step'])) {
    $step = (int) $_GET['step'];
} else {
    $step = 1;
}

if ($user_id) {
    // Get cart items and total
    $stmt = $conn->prepare("SELECT c.id, c.product_id, c.quantity, p.id as pid, p.name, p.price 
                            FROM cart c JOIN products p ON c.product_id = p.id 
                            WHERE c.user_id=? ORDER BY c.id DESC");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $conn->prepare("SELECT SUM(p.price * c.quantity) AS total 
                            FROM cart c JOIN products p ON c.product_id = p.id 
                            WHERE c.user_id=?");
    $stmt->execute([$user_id]);
    $total = $stmt->fetchColumn() ?? 0;

    $selected_payment_method = $_SESSION['payment_method'] ?? 'Online Payment';

    if ($step === 2 && empty($_SESSION['delivery_address'])) {
        $error_msg = "❌ Please confirm your order and enter delivery address before selecting payment.";
        $step = 1;
    }

    // Step 2: User confirms order and chooses whether to select payment options
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 2) {
        if (isset($_POST['delivery_address'])) {
            $delivery_address = trim($_POST['delivery_address'] ?? '');
            
            if ($delivery_address === '') {
                $error_msg = "❌ Please enter a delivery address.";
                $step = 1;
            } else {
                $_SESSION['delivery_address'] = $delivery_address;
                $_SESSION['order_total'] = $total;
                $step = 2;
            }
        } elseif (isset($_POST['payment_choice'])) {
            $payment_choice = $_POST['payment_choice'];
            
            if (!in_array($payment_choice, ['yes', 'no'])) {
                $error_msg = "❌ Please choose Yes or No to continue.";
                $step = 2;
            } elseif ($payment_choice === 'no') {
                $payment_method = 'Cash on Delivery';
                $_SESSION['payment_method'] = $payment_method;
                $_SESSION['payment_total'] = $total;

                createOrder($conn, $user_id, $cart_items, $total, $payment_method);
                header('Location: orders.php');
                exit;
            } else {
                $step = 3;
            }
        }
    }

    // Step 3: User selects payment method and proceeds to payment page (order created after payment)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 3) {
        if (empty($_POST['payment_method'])) {
            $error_msg = "❌ Please select a payment method.";
            $step = 2;
        } else {
            $payment_method = $_POST['payment_method'];
            $_SESSION['payment_method'] = $payment_method;
            $_SESSION['payment_total'] = $total;

            createOrder($conn, $user_id, $cart_items, $total, $payment_method);
            header('Location: orders.php');
            exit;
        }
    }
} else {
    $error_msg = "❌ Please <a href='login.php'>login</a> to checkout.";
}

include("includes/header.php");
?>

<style>
.checkout-wrapper {
    width: 95%;
    max-width: 800px;
    margin: 50px auto;
    background: white;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.checkout-title {
    text-align: center;
    color: #1f2937;
    margin-bottom: 30px;
}

.step-indicator {
    display: flex;
    justify-content: space-between;
    margin-bottom: 40px;
    position: relative;
}

.step-indicator::before {
    content: '';
    position: absolute;
    top: 20px;
    left: 0;
    right: 0;
    height: 2px;
    background: #e5e7eb;
    z-index: 0;
}

.step-item {
    flex: 1;
    text-align: center;
    position: relative;
    z-index: 1;
}

.step-number {
    width: 40px;
    height: 40px;
    margin: 0 auto 10px;
    background: #e5e7eb;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: #666;
}

.step-item.active .step-number {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
}

.step-item.completed .step-number {
    background: #16a34a;
    color: white;
}

.step-label {
    font-size: 12px;
    color: #666;
    margin-top: 5px;
}

.success-msg {
    background: #dcfce7;
    color: #166534;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    border-left: 4px solid #16a34a;
}

.error-msg {
    background: #fee2e2;
    color: #991b1b;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    border-left: 4px solid #dc2626;
}

.error-msg a {
    color: #991b1b;
    font-weight: bold;
    text-decoration: none;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #1f2937;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
    font-family: Arial, sans-serif;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.cart-items {
    background: #f8fafc;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    border: 1px solid #e5e7eb;
}

.cart-items h3 {
    margin-top: 0;
    color: #1f2937;
    margin-bottom: 15px;
}

.cart-item-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #e5e7eb;
}

.cart-item-row:last-child {
    border-bottom: none;
}

.item-details {
    flex: 1;
}

.item-name {
    font-weight: bold;
    color: #1f2937;
}

.item-qty {
    font-size: 13px;
    color: #666;
}

.item-price {
    font-weight: bold;
    color: #2563eb;
    min-width: 80px;
    text-align: right;
}

.order-summary {
    background: #f0f9ff;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    border: 2px solid #2563eb;
}

.order-summary h3 {
    margin-top: 0;
    color: #1f2937;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #bfdbfe;
}

.summary-row:last-child {
    border-bottom: none;
}

.summary-total {
    font-weight: bold;
    color: #2563eb;
    font-size: 20px;
}

.payment-methods {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 20px;
}

.payment-option {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
    padding: 20px;
    border: 2px solid #e5e7eb;
    border-radius: 16px;
    cursor: pointer;
    transition: all 0.25s ease;
    background: white;
    min-height: 150px;
}

.payment-option:hover {
    border-color: #2563eb;
    transform: translateY(-2px);
    background: #f8fbff;
}

.payment-option.active {
    border-color: #2563eb;
    box-shadow: 0 18px 40px rgba(37, 99, 235, 0.12);
}

.payment-option input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.payment-option .option-top {
    display: flex;
    justify-content: space-between;
    width: 100%;
    align-items: center;
    gap: 14px;
}

.payment-option .payment-icon {
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: #1d4ed8;
    border-radius: 18px;
    background: #eff6ff;
}

.payment-info {
    flex: 1;
    width: 100%;
}

.payment-name {
    font-weight: 700;
    color: #111827;
    margin-bottom: 8px;
    font-size: 16px;
}

.payment-desc {
    font-size: 13px;
    color: #4b5563;
    line-height: 1.6;
}

.payment-details {
    background: #f8fafc;
    padding: 18px;
    border-radius: 14px;
    margin-bottom: 20px;
    display: none;
}

.payment-details.active {
    display: block;
}

.payment-details h4 {
    margin-top: 0;
    color: #1f2937;
}

.payment-details p {
    margin: 10px 0;
    color: #4b5563;
    font-size: 14px;
}

.btn-group {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.btn-checkout, .btn-back, .btn-confirm {
    flex: 1;
    padding: 14px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-checkout, .btn-confirm {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
}

.btn-checkout:hover, .btn-confirm:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
}

.btn-back {
    background: #e5e7eb;
    color: #1f2937;
}

.btn-back:hover {
    background: #d1d5db;
}

.btn-checkout:active, .btn-back:active, .btn-confirm:active {
    transform: translateY(0);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

@media (max-width: 600px) {
    .checkout-wrapper {
        margin: 20px auto;
        padding: 20px;
    }
    
    .step-indicator {
        margin-bottom: 30px;
    }
    
    .step-label {
        font-size: 11px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .btn-group {
        flex-direction: column;
    }
}
</style>

<div class="checkout-wrapper">
    <h1 class="checkout-title">🛒 Order Checkout</h1>
    
    <!-- Step Indicator -->
    <div class="step-indicator">
        <div class="step-item <?= $step >= 1 ? 'active' : '' ?> <?= $step > 1 ? 'completed' : '' ?>">
            <div class="step-number"><?= $step > 1 ? '✓' : '1' ?></div>
            <div class="step-label">Order Summary</div>
        </div>
        <div class="step-item <?= $step == 2 ? 'active' : '' ?> <?= $step > 2 ? 'completed' : '' ?>">
            <div class="step-number"><?= $step > 2 ? '✓' : '2' ?></div>
            <div class="step-label">Payment Option</div>
        </div>
        <div class="step-item <?= $step == 3 ? 'active' : '' ?>">
            <div class="step-number">3</div>
            <div class="step-label">Payment Method</div>
        </div>
    </div>
    
    <?php if (!empty($error_msg)): ?>
        <div class="error-msg">
            <?= $error_msg ?>
        </div>
    <?php endif; ?>
    
    <?php if ($user_id && $total > 0 && count($cart_items) > 0): ?>
        
        <!-- STEP 1: ORDER CONFIRMATION -->
        <?php if ($step == 1): ?>
            
            <div class="cart-items">
                <h3>📦 Order Items</h3>
                <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item-row">
                        <div class="item-details">
                            <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                            <div class="item-qty">Qty: <?= $item['quantity'] ?></div>
                        </div>
                        <div class="item-price">₹<?= number_format($item['price'] * $item['quantity'], 2) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="order-summary">
                <h3>💰 Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span>₹<?= number_format($total, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Delivery Charges:</span>
                    <span>Free</span>
                </div>
                <div class="summary-row">
                    <span style="font-weight: bold;">Total Amount:</span>
                    <span class="summary-total">₹<?= number_format($total, 2) ?></span>
                </div>
            </div>
            
            <form method="post" class="checkout-form">
                <input type="hidden" name="step" value="2">
                
                <div class="form-group">
                    <label>📍 Delivery Address <span style="color: #dc2626;">*</span></label>
                    <textarea name="delivery_address" placeholder="Enter your complete delivery address..." required style="min-height: 100px;"></textarea>
                </div>
                
                <button type="submit" class="btn-confirm" style="width: 100%;">✓ Confirm Order</button>
            </form>
            
        <!-- STEP 2: PAYMENT OPTION YES/NO -->
        <?php elseif ($step == 2): ?>
            
            <div class="order-summary">
                <h3>💰 Order Summary</h3>
                <div class="summary-row">
                    <span>Total Amount:</span>
                    <span class="summary-total">₹<?= number_format($total, 2) ?></span>
                </div>
            </div>
            
            <form method="post" class="checkout-form">
                <input type="hidden" name="step" value="2">
                
                <div class="form-group">
                    <label>📝 Would you like to select a payment option now?</label>
                    <label style="display:block; margin-bottom:10px; font-weight: normal;">
                        <input type="radio" name="payment_choice" value="yes" required> Yes, show payment options
                    </label>
                    <label style="display:block; font-weight: normal;">
                        <input type="radio" name="payment_choice" value="no"> No, place order with Cash on Delivery
                    </label>
                </div>

                <div class="btn-group">
                    <button type="button" class="btn-back" onclick="goBack()">← Back</button>
                    <button type="submit" class="btn-confirm">Continue</button>
                </div>
            </form>

        <!-- STEP 3: PAYMENT METHOD SELECTION -->
        <?php elseif ($step == 3): ?>
            
            <div class="order-summary">
                <h3>💰 Order Summary</h3>
                <div class="summary-row">
                    <span>Total Amount:</span>
                    <span class="summary-total">₹<?= number_format($total, 2) ?></span>
                </div>
            </div>
            
            <form method="post" class="checkout-form" id="paymentForm">
                <input type="hidden" name="step" value="3">
                
                <h3 style="margin-top: 0; color: #1f2937; margin-bottom: 20px;">💳 Select Payment Method</h3>
                
                <div class="payment-methods">
                    
                    <!-- Online Payment -->
                    <label class="payment-option <?= $selected_payment_method === 'Online Payment' ? 'active' : '' ?>" id="option-online">
                        <div class="option-top">
                            <input type="radio" name="payment_method" value="Online Payment" onchange="updatePaymentDetails('online')" <?= $selected_payment_method === 'Online Payment' ? 'checked' : '' ?> required>
                            <div class="payment-icon">🔒</div>
                        </div>
                        <div class="payment-info">
                            <div class="payment-name">Online Payment</div>
                            <div class="payment-desc">Credit/Debit Card or Net Banking</div>
                        </div>
                    </label>
                    
                    <!-- UPI Payment -->
                    <label class="payment-option <?= $selected_payment_method === 'UPI' ? 'active' : '' ?>" id="option-upi">
                        <div class="option-top">
                            <input type="radio" name="payment_method" value="UPI" onchange="updatePaymentDetails('upi')" <?= $selected_payment_method === 'UPI' ? 'checked' : '' ?>>
                            <div class="payment-icon">📱</div>
                        </div>
                        <div class="payment-info">
                            <div class="payment-name">UPI Payment</div>
                            <div class="payment-desc">Google Pay, PhonePe, Paytm, BHIM</div>
                        </div>
                    </label>
                    
                    <!-- Cash on Delivery -->
                    <label class="payment-option <?= $selected_payment_method === 'Cash on Delivery' ? 'active' : '' ?>" id="option-cod">
                        <div class="option-top">
                            <input type="radio" name="payment_method" value="Cash on Delivery" onchange="updatePaymentDetails('cod')" <?= $selected_payment_method === 'Cash on Delivery' ? 'checked' : '' ?>>
                            <div class="payment-icon">🚚</div>
                        </div>
                        <div class="payment-info">
                            <div class="payment-name">Cash on Delivery</div>
                            <div class="payment-desc">Pay when you receive your order</div>
                        </div>
                    </label>
                    
                    <!-- Net Banking -->
                    <label class="payment-option <?= $selected_payment_method === 'Net Banking' ? 'active' : '' ?>" id="option-net">
                        <div class="option-top">
                            <input type="radio" name="payment_method" value="Net Banking" onchange="updatePaymentDetails('net')" <?= $selected_payment_method === 'Net Banking' ? 'checked' : '' ?>>
                            <div class="payment-icon">🏦</div>
                        </div>
                        <div class="payment-info">
                            <div class="payment-name">Net Banking</div>
                            <div class="payment-desc">Use your bank account to pay securely</div>
                        </div>
                    </label>

                    <!-- Wallet -->
                    <label class="payment-option <?= $selected_payment_method === 'Wallet' ? 'active' : '' ?>" id="option-wallet">
                        <div class="option-top">
                            <input type="radio" name="payment_method" value="Wallet" onchange="updatePaymentDetails('wallet')" <?= $selected_payment_method === 'Wallet' ? 'checked' : '' ?>>
                            <div class="payment-icon">👛</div>
                        </div>
                        <div class="payment-info">
                            <div class="payment-name">Wallet</div>
                            <div class="payment-desc">Pay using saved wallets like Paytm</div>
                        </div>
                    </label>
                    
                </div>
                
                <!-- Payment Details Based on Selection -->
                <div id="online-details" class="payment-details <?= $selected_payment_method === 'Online Payment' ? 'active' : '' ?>">
                    <h4>💳 Online Payment</h4>
                    <p>✅ Secure payment gateway (SSL encrypted)</p>
                    <p>✅ Multiple payment options available</p>
                    <p>✅ Instant order confirmation</p>
                </div>
                
                <div id="upi-details" class="payment-details <?= $selected_payment_method === 'UPI' ? 'active' : '' ?>">
                    <h4>📱 UPI Payment</h4>
                    <p>✅ Quick and secure UPI payment</p>
                    <p>✅ Supports all major UPI apps</p>
                    <p>✅ Order confirmed instantly</p>
                </div>
                
                <div id="cod-details" class="payment-details <?= $selected_payment_method === 'Cash on Delivery' ? 'active' : '' ?>">
                    <h4>🚚 Cash on Delivery</h4>
                    <p>✅ Pay ₹<?= number_format($total, 2) ?> when you receive your order</p>
                    <p>⏱️ Delivery within 3-5 business days</p>
                    <p>📍 Address will be confirmed</p>
                </div>

                <div id="net-details" class="payment-details <?= $selected_payment_method === 'Net Banking' ? 'active' : '' ?>">
                    <h4>🏦 Net Banking</h4>
                    <p>✅ You'll be redirected to your bank's secure netbanking portal</p>
                    <p>✅ Select your bank and complete payment to confirm order</p>
                    <div class="form-group">
                        <label for="bank_select">Choose Bank</label>
                        <select id="bank_select" name="bank">
                            <option value="">-- Select Bank --</option>
                            <option value="hdfc">HDFC Bank</option>
                            <option value="icic">ICICI Bank</option>
                            <option value="sbi">State Bank of India</option>
                            <option value="axis">Axis Bank</option>
                        </select>
                    </div>
                </div>

                <div id="wallet-details" class="payment-details <?= $selected_payment_method === 'Wallet' ? 'active' : '' ?>">
                    <h4>👛 Wallet</h4>
                    <p>✅ Pay quickly using registered wallets like Paytm</p>
                    <div class="form-group">
                        <label for="wallet_provider">Wallet Provider</label>
                        <select id="wallet_provider" name="wallet_provider">
                            <option value="">-- Select Wallet --</option>
                            <option value="paytm">Paytm</option>
                            <option value="phonepe">PhonePe</option>
                            <option value="mobikwik">MobiKwik</option>
                        </select>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="button" class="btn-back" onclick="goBack()">← Back</button>
                    <button type="submit" class="btn-checkout">💳 Complete Payment</button>
                </div>
            </form>
            
            <script>
            function updatePaymentDetails(method) {
                document.getElementById('online-details').classList.remove('active');
                document.getElementById('upi-details').classList.remove('active');
                document.getElementById('cod-details').classList.remove('active');
                
                document.getElementById('option-online').classList.remove('active');
                document.getElementById('option-upi').classList.remove('active');
                document.getElementById('option-cod').classList.remove('active');
                document.getElementById('option-net') && document.getElementById('option-net').classList.remove('active');
                document.getElementById('option-wallet') && document.getElementById('option-wallet').classList.remove('active');

                const methodMap = {
                    'online': 'online-details',
                    'upi': 'upi-details',
                    'cod': 'cod-details',
                    'net': 'net-details',
                    'wallet': 'wallet-details'
                };
                
                const cardMap = {
                    'online': 'option-online',
                    'upi': 'option-upi',
                    'cod': 'option-cod',
                    'net': 'option-net',
                    'wallet': 'option-wallet'
                };

                if (methodMap[method]) {
                    document.getElementById(methodMap[method]).classList.add('active');
                }
                if (cardMap[method]) {
                    document.getElementById(cardMap[method]).classList.add('active');
                }
            }

            document.addEventListener('DOMContentLoaded', function() {
                const selectedMethod = <?= json_encode($selected_payment_method) ?>;
                let methodKey = 'online';

                if (selectedMethod === 'UPI') methodKey = 'upi';
                else if (selectedMethod === 'Cash on Delivery') methodKey = 'cod';
                else if (selectedMethod === 'Net Banking') methodKey = 'net';
                else if (selectedMethod === 'Wallet') methodKey = 'wallet';

                updatePaymentDetails(methodKey);
            });
            
            function goBack() {
                window.location.href = 'checkout.php';
            }
            </script>
            
        <?php endif; ?>
        
    <?php elseif ($user_id && ($total == 0 || count($cart_items) == 0)): ?>
        <div class="error-msg">
            ❌ Your cart is empty. <a href="index.php">Continue shopping</a>
        </div>
    <?php else: ?>
        <div class="error-msg">
            <?= $error_msg ?>
        </div>
    <?php endif; ?>
    
</div>

<?php include("includes/footer.php"); ?>

