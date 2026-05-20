<?php
session_start();
include("includes/db.php");

$user_id = $_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0);

if (!$user_id) {
    header('Location: login.php');
    exit;
}

// Create order_tracking table if not exists
$conn->exec("CREATE TABLE IF NOT EXISTS order_tracking (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    status TEXT NOT NULL,
    status_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY(order_id) REFERENCES orders(id)
)");

// Update status if requested
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $order_id = (int) $_POST['order_id'];
    $new_status = $_POST['status'] ?? '';
    
    if (in_array($new_status, ['Confirmed', 'Processing', 'Shipped', 'Out for Delivery', 'Delivered', 'Cancelled'])) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$new_status, $order_id, $user_id]);
        
        $stmt = $conn->prepare("INSERT INTO order_tracking (order_id, status, notes) VALUES (?, ?, ?)");
        $stmt->execute([$order_id, $new_status, 'Status updated']);
    }
}

// Fetch order with tracking history
$order_id = isset($_GET['order_id']) ? (int) $_GET['order_id'] : null;
$order = null;
$tracking_history = [];
$order_items = [];

if ($order_id) {
    $stmt = $conn->prepare("
        SELECT id, total_amount, status, payment_mode, delivery_date, created_at 
        FROM orders 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        $stmt = $conn->prepare("
            SELECT status, status_date, notes 
            FROM order_tracking 
            WHERE order_id = ? 
            ORDER BY status_date ASC
        ");
        $stmt->execute([$order_id]);
        $tracking_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $conn->prepare("
            SELECT oi.product_id, p.name, oi.quantity, oi.price, p.image
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order_id]);
        $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Fetch all orders for list view
$stmt = $conn->prepare("
    SELECT id, total_amount, status, created_at 
    FROM orders 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$all_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

include("includes/header.php");
?>

<style>
body {
    background: #f3f6fb;
    font-family: Arial, sans-serif;
}

.tracker-wrapper {
    width: 95%;
    max-width: 1200px;
    margin: 40px auto;
}

.tracker-title {
    text-align: center;
    font-size: 42px;
    color: #1f2937;
    margin-bottom: 30px;
}

.tracker-container {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 30px;
}

.orders-list {
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    max-height: 600px;
    overflow-y: auto;
}

.orders-list h3 {
    margin-top: 0;
    color: #1f2937;
    border-bottom: 2px solid #2563eb;
    padding-bottom: 10px;
}

.order-item {
    padding: 12px;
    margin-bottom: 10px;
    background: #f8fafc;
    border-left: 4px solid #999;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s;
}

.order-item:hover {
    background: #e0f2fe;
    border-left-color: #2563eb;
}

.order-item.active {
    background: #dbeafe;
    border-left-color: #2563eb;
    font-weight: bold;
}

.order-item-id {
    font-weight: bold;
    color: #1f2937;
}

.order-item-status {
    font-size: 12px;
    color: #666;
    margin-top: 5px;
}

.tracker-detail {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

.tracker-detail h2 {
    color: #1f2937;
    margin-top: 0;
}

.order-header-info {
    display: flex;
    justify-content: space-between;
    padding: 15px;
    background: #f8fafc;
    border-radius: 10px;
    margin-bottom: 20px;
}

.header-item {
    flex: 1;
}

.header-item strong {
    color: #666;
    font-size: 12px;
}

.header-item-value {
    color: #1f2937;
    font-size: 16px;
    font-weight: bold;
}

.status-badge {
    display: inline-block;
    padding: 8px 16px;
    border-radius: 20px;
    font-weight: bold;
    font-size: 14px;
}

.status-pending {
    background: #fef3c7;
    color: #92400e;
}

.status-confirmed {
    background: #dbeafe;
    color: #1e40af;
}

.status-processing {
    background: #fce7f3;
    color: #831843;
}

.status-shipped {
    background: #dcfce7;
    color: #166534;
}

.status-delivery {
    background: #f3e8ff;
    color: #6b21a8;
}

.status-delivered {
    background: #dcfce7;
    color: #166534;
}

.status-cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.progress-container {
    margin: 30px 0;
}

.progress-title {
    font-weight: bold;
    color: #1f2937;
    margin-bottom: 15px;
}

.progress-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.progress-step {
    flex: 1;
    text-align: center;
    position: relative;
}

.progress-step-circle {
    width: 40px;
    height: 40px;
    margin: 0 auto 8px;
    border-radius: 50%;
    background: #e5e7eb;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    transition: all 0.3s;
}

.progress-step.active .progress-step-circle {
    background: #2563eb;
    box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
}

.progress-step.completed .progress-step-circle {
    background: #16a34a;
}

.progress-step-label {
    font-size: 12px;
    color: #666;
    font-weight: bold;
}

.progress-connector {
    height: 2px;
    background: #e5e7eb;
    flex: 0 1 20px;
}

.progress-connector.active {
    background: #2563eb;
}

.timeline {
    margin: 30px 0;
    border-left: 3px solid #2563eb;
    padding-left: 20px;
}

.timeline-item {
    margin-bottom: 25px;
    position: relative;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: -27px;
    top: 5px;
    width: 12px;
    height: 12px;
    background: #2563eb;
    border-radius: 50%;
    border: 3px solid white;
}

.timeline-date {
    font-size: 12px;
    color: #2563eb;
    font-weight: bold;
}

.timeline-status {
    font-size: 16px;
    color: #1f2937;
    font-weight: bold;
    margin: 5px 0;
}

.timeline-notes {
    font-size: 14px;
    color: #666;
}

.order-items {
    margin: 30px 0;
    padding: 15px;
    background: #f8fafc;
    border-radius: 10px;
}

.order-items h4 {
    color: #1f2937;
    margin-top: 0;
}

.item-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #e5e7eb;
}

.item-info {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
}

.item-image {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    object-fit: cover;
}

.item-name {
    font-weight: bold;
    color: #1f2937;
}

.item-qty {
    color: #666;
    font-size: 12px;
}

.item-price {
    font-weight: bold;
    color: #2563eb;
    min-width: 80px;
    text-align: right;
}

.no-tracker {
    text-align: center;
    padding: 60px 20px;
    color: #666;
}

.no-tracker-icon {
    font-size: 60px;
    margin-bottom: 20px;
}

.no-orders {
    text-align: center;
    padding: 60px 20px;
}

.no-orders-icon {
    font-size: 60px;
    margin-bottom: 20px;
}

.no-orders h2 {
    color: #1f2937;
}

.no-orders p {
    color: #666;
}

.btn-shop {
    display: inline-block;
    padding: 12px 24px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    margin-top: 15px;
    transition: 0.3s;
}

.btn-shop:hover {
    background: #1d4ed8;
}

@media (max-width: 900px) {
    .tracker-container {
        grid-template-columns: 1fr;
    }
    
    .progress-bar {
        flex-wrap: wrap;
    }
    
    .progress-connector {
        display: none;
    }
}
</style>

<div class="tracker-wrapper">
    <h1 class="tracker-title">📍 Order Tracker</h1>
    
    <?php if (empty($all_orders)): ?>
        <div class="no-orders">
            <div class="no-orders-icon">🛍️</div>
            <h2>No Orders Yet</h2>
            <p>You haven't placed any orders yet. Start shopping now!</p>
            <a href="index.php" class="btn-shop">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="tracker-container">
            
            <!-- LEFT: Orders List -->
            <div class="orders-list">
                <h3>📋 Your Orders</h3>
                <?php foreach ($all_orders as $o): ?>
                    <div class="order-item <?php echo ($order_id == $o['id']) ? 'active' : ''; ?>" onclick="window.location.href='tracker.php?order_id=<?= $o['id'] ?>'">
                        <div class="order-item-id">Order #<?= $o['id'] ?></div>
                        <div class="order-item-status">
                            Amount: ₹<?= number_format($o['total_amount'], 2) ?><br>
                            Status: <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $o['status'])) ?>"><?= htmlspecialchars($o['status']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- RIGHT: Tracker Detail -->
            <div class="tracker-detail">
                <?php if ($order): ?>
                    <h2>Order #<?= $order['id'] ?> - Tracking</h2>
                    
                    <div class="order-header-info">
                        <div class="header-item">
                            <strong>ORDER DATE</strong>
                            <div class="header-item-value"><?= date('M d, Y', strtotime($order['created_at'])) ?></div>
                        </div>
                        <div class="header-item">
                            <strong>TOTAL AMOUNT</strong>
                            <div class="header-item-value">₹<?= number_format($order['total_amount'], 2) ?></div>
                        </div>
                        <div class="header-item">
                            <strong>PAYMENT MODE</strong>
                            <div class="header-item-value"><?= htmlspecialchars($order['payment_mode'] ?: 'Online') ?></div>
                        </div>
                        <div class="header-item">
                            <strong>STATUS</strong>
                            <div class="header-item-value"><span class="status-badge status-<?= strtolower(str_replace(' ', '-', $order['status'])) ?>"><?= htmlspecialchars($order['status']) ?></span></div>
                        </div>
                    </div>
                    
                    <!-- Progress Bar -->
                    <div class="progress-container">
                        <div class="progress-title">📦 Delivery Progress</div>
                        <div class="progress-bar">
                            <?php
                            $statuses = ['Confirmed', 'Processing', 'Shipped', 'Out for Delivery', 'Delivered'];
                            $current_index = array_search($order['status'], $statuses);
                            if ($current_index === false) $current_index = 0;
                            
                            foreach ($statuses as $idx => $status):
                                $is_completed = $idx < $current_index;
                                $is_active = $idx == $current_index;
                            ?>
                                <div class="progress-step <?php echo $is_completed ? 'completed' : ($is_active ? 'active' : ''); ?>">
                                    <div class="progress-step-circle"><?= $idx + 1 ?></div>
                                    <div class="progress-step-label"><?= $status ?></div>
                                </div>
                                <?php if ($idx < count($statuses) - 1): ?>
                                    <div class="progress-connector <?php echo ($idx < $current_index) ? 'active' : ''; ?>"></div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Timeline -->
                    <?php if (!empty($tracking_history)): ?>
                        <div class="progress-container">
                            <div class="progress-title">⏱️ Tracking History</div>
                            <div class="timeline">
                                <?php foreach ($tracking_history as $track): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-date"><?= date('M d, Y h:i A', strtotime($track['status_date'])) ?></div>
                                        <div class="timeline-status"><?= htmlspecialchars($track['status']) ?></div>
                                        <?php if ($track['notes']): ?>
                                            <div class="timeline-notes"><?= htmlspecialchars($track['notes']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Order Items -->
                    <?php if (!empty($order_items)): ?>
                        <div class="order-items">
                            <h4>📦 Order Items</h4>
                            <?php foreach ($order_items as $item): ?>
                                <div class="item-row">
                                    <div class="item-info">
                                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="Product" class="item-image">
                                        <div>
                                            <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                                            <div class="item-qty">Qty: <?= $item['quantity'] ?> × ₹<?= number_format($item['price'], 2) ?></div>
                                        </div>
                                    </div>
                                    <div class="item-price">₹<?= number_format($item['quantity'] * $item['price'], 2) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="no-tracker">
                        <div class="no-tracker-icon">📭</div>
                        <p>Select an order to view tracking details</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include("includes/footer.php"); ?>
