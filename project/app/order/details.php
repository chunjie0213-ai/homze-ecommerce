<?php
require '../base.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    redirect('../login.php');
}

$user_id = $_SESSION['user']['id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch order details
$stmt = $_db->prepare("
    SELECT 
        o.*,
        p.payment_method,
        p.payment_date,
        r.receipt_number
    FROM orders o
    LEFT JOIN payment p ON o.id = p.order_id
    LEFT JOIN receipt r ON p.id = r.payment_id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    redirect('history.php');
}

// Fetch order products
$stmt = $_db->prepare("
    SELECT 
        op.*,
        (SELECT filename FROM image WHERE product_id = op.product_id AND is_thumbnail = 1 LIMIT 1) as product_photo
    FROM order_products op
    WHERE op.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();

include '../header.php';
?>

<link rel="stylesheet" href="../css/order.css">

<div class="order-details-container">
    <a href="history.php" class="back-button">
        <i class="fas fa-arrow-left"></i> Back to Order History
    </a>

    <div class="order-details-header">
        <h1><i class="fas fa-receipt"></i> Order Details</h1>
        <div style="color: #666; margin-bottom: 10px;">
            Order Number: <strong><?= htmlspecialchars($order['order_no']) ?></strong>
        </div>
        <span class="status-badge status-<?= strtolower($order['status']) ?>">
            <?= htmlspecialchars($order['status']) ?>
        </span>

        <div class="order-meta">
            <div class="meta-item">
                <div class="meta-label">Order Date</div>
                <div class="meta-value">
                    <i class="far fa-calendar"></i> 
                    <?= date('F j, Y', strtotime($order['created_at'])) ?>
                </div>
            </div>
            <div class="meta-item">
                <div class="meta-label">Payment Method</div>
                <div class="meta-value">
                    <i class="far fa-credit-card"></i> 
                    <?= htmlspecialchars($order['payment_method'] ?? 'N/A') ?>
                </div>
            </div>
            <div class="meta-item">
                <div class="meta-label">Receipt Number</div>
                <div class="meta-value">
                    <i class="fas fa-file-invoice"></i> 
                    <?= htmlspecialchars($order['receipt_number'] ?? 'N/A') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="details-section">
        <h2 class="section-title"><i class="fas fa-box"></i> Order Items</h2>
        <?php foreach ($order_items as $item): ?>
            <div class="product-item">
                <?php if (!empty($item['product_photo'])): ?>
                    <img src="/images/products/<?= htmlspecialchars($item['product_photo']) ?>" 
                         alt="<?= htmlspecialchars($item['product_name']) ?>" 
                         class="product-image"
                         onerror="this.src='/assets/images/blank.png'">
                <?php else: ?>
                    <img src="/assets/images/blank.png" 
                         alt="No image" 
                         class="product-image">
                <?php endif; ?>
                <div class="product-info">
                    <div class="product-name"><?= htmlspecialchars($item['product_name']) ?></div>
                    <div class="product-quantity">Quantity: <?= $item['quantity'] ?></div>
                </div>
                <div class="product-price">
                    RM <?= number_format($item['price'], 2) ?><br>
                    <small style="color: #666;">Subtotal: RM <?= number_format($item['price'] * $item['quantity'], 2) ?></small>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div class="total-section">
            <div class="total-amount">
                Total: RM <?= number_format($order['total_amount'], 2) ?>
            </div>
        </div>
    </div>

    <div class="details-section">
        <h2 class="section-title"><i class="fas fa-map-marker-alt"></i> Shipping Address</h2>
        <?php if ($order['shipping_address']): ?>
            <div class="address-box">
                <?php
                $address = json_decode($order['shipping_address'], true);
                if ($address):
                ?>
                    <div><strong><?= htmlspecialchars($address['name'] ?? 'N/A') ?></strong></div>
                    <div><?= htmlspecialchars($address['phone'] ?? 'N/A') ?></div>
                    <div><?= htmlspecialchars($address['line1'] ?? '') ?></div>
                    <?php if (!empty($address['line2'])): ?>
                        <div><?= htmlspecialchars($address['line2']) ?></div>
                    <?php endif; ?>
                    <div>
                        <?= htmlspecialchars($address['city'] ?? '') ?>, 
                        <?= htmlspecialchars($address['state'] ?? '') ?> 
                        <?= htmlspecialchars($address['postal_code'] ?? '') ?>
                    </div>
                    <div><?= htmlspecialchars($address['country'] ?? 'MY') ?></div>
                <?php else: ?>
                    <div><?= htmlspecialchars($order['shipping_address']) ?></div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div style="color: #666; font-style: italic;">No shipping address recorded</div>
        <?php endif; ?>
    </div>

    <div class="details-section">
        <h2 class="section-title"><i class="fas fa-credit-card"></i> Payment Information</h2>
        <div class="info-grid">
            <div class="info-label">Payment Status:</div>
            
            <div class="info-value">
                <?php 
                // Use the actual payment_status from database (supports: Pending, Paid, Refund, etc.)
                $payment_status = $order['payment_status'] ?? 'Pending';
                
                // Determine badge color based on status
                $badge_colors = [
                    'Paid' => ['bg' => '#d4edda', 'color' => '#155724'],
                    'Refund' => ['bg' => '#f8d7da', 'color' => '#721c24'],
                    'Pending' => ['bg' => '#fff3cd', 'color' => '#856404'],
                ];
                
                $colors = $badge_colors[$payment_status] ?? ['bg' => '#e2e3e5', 'color' => '#383d41'];
                ?>
                
                <span class="status-badge" 
                      style="background-color: <?= $colors['bg'] ?>; 
                             color: <?= $colors['color'] ?>;">
                    <?= htmlspecialchars($payment_status) ?>
                </span>
            </div>
            
            <div class="info-label">Payment Method:</div>
            <div class="info-value"><?= htmlspecialchars($order['payment_method'] ?? 'Stripe') ?></div>
            
            <div class="info-label">Payment Date:</div>
            <div class="info-value">
                <?= $order['payment_date'] ? date('F j, Y g:i A', strtotime($order['payment_date'])) : 'N/A' ?>
            </div>
            
            <div class="info-label">Amount Paid:</div>
            <div class="info-value"><strong>RM <?= number_format($order['total_amount'], 2) ?></strong></div>
        </div>
    </div>
</div>

<script src="../js/order.js"></script>

<?php include '../footer.php'; ?>