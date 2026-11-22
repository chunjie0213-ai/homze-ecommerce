<?php
$path_to_root = '..';
require_once '../../base.php';
require_admin();

require_specific_admin(['super_admin', 'admin']);

global $_db;

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0);
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;

// ========================
// 1. HANDLE STATUS UPDATES 
// ========================

// Handle Order Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    
    // Get current order status
    $check_stmt = $_db->prepare("SELECT status FROM orders WHERE id = ?");
    $check_stmt->execute([$order_id]);
    $current_order = $check_stmt->fetch();
    
    if ($current_order) {
        // Get allowed transitions for current status
        $allowed_transitions = getAllowedStatusTransitions($current_order['status']);
        
        if (in_array($new_status, $allowed_transitions)) {
            $stmt = $_db->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);
            
            // 📧 Send Order Confirmation Email when status changes to "Shipped"
            if ($new_status === 'Shipped') {
                // Get order details for email
                $email_stmt = $_db->prepare("
                    SELECT o.*, u.username, u.email 
                    FROM orders o 
                    JOIN user u ON o.user_id = u.id 
                    WHERE o.id = ?
                ");
                $email_stmt->execute([$order_id]);
                $email_order = $email_stmt->fetch();
                
                if ($email_order) {
                    // Get order items
                    $items_stmt = $_db->prepare("
                        SELECT product_name, quantity, price 
                        FROM order_products 
                        WHERE order_id = ?
                    ");
                    $items_stmt->execute([$order_id]);
                    $items = $items_stmt->fetchAll();
                    
                    // Build email HTML
                    $email_items_html = "";
                    foreach ($items as $item) {
                        $email_items_html .= "<tr><td style='padding:8px; border-bottom:1px solid #eee;'>{$item['product_name']}</td><td style='padding:8px; border-bottom:1px solid #eee;'>x {$item['quantity']}</td><td style='padding:8px; border-bottom:1px solid #eee;'>RM " . number_format($item['price'], 2) . "</td></tr>";
                    }
                    
                    // Get shipping address
                    $shipping_data = json_decode($email_order['shipping_address'], true);
                    $ship_address = isset($shipping_data['line1']) ? 
                        $shipping_data['line1'] . ', ' . 
                        $shipping_data['city'] . ', ' . 
                        $shipping_data['state'] . ' ' . 
                        $shipping_data['postal_code'] : 'N/A';
                    
                    try {
                        // Build email content
                        $subject = "Order Confirmed - {$email_order['order_no']} (Shipped)";
                        
                        $body = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; color: #333;'>
                            <div style='background: linear-gradient(135deg, #28a745 0%, #20c997 100%); padding: 30px; text-align: center;'>
                                <h1 style='color: white; margin: 0; font-size: 28px;'>🚚 Order Confirmed & Shipped!</h1>
                                <p style='color: #fff; margin-top: 10px; font-size: 16px;'>Your order is on its way!</p>
                            </div>
                            
                            <div style='padding: 30px; background: #ffffff;'>
                                <p style='font-size: 16px; margin-bottom: 20px;'>Hi <strong>{$email_order['username']}</strong>,</p>
                                <p style='line-height: 1.6; color: #555;'>Great news! Your order has been confirmed and shipped. It's on its way to you!</p>
                                
                                <div style='background: #d4edda; padding: 15px; border-left: 4px solid #28a745; margin: 20px 0;'>
                                    <p style='margin: 0; color: #155724;'><strong>✅ Order Status: Shipped</strong><br>
                                    Your package is on its way and will arrive soon!</p>
                                </div>
                                
                                <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 25px 0;'>
                                    <h3 style='margin: 0 0 15px 0; color: #28a745; border-bottom: 2px solid #28a745; padding-bottom: 10px;'>Order Details</h3>
                                    <table style='width: 100%; border-collapse: collapse;'>
                                        <tr>
                                            <td style='padding: 8px 0; color: #666;'><strong>Order Number:</strong></td>
                                            <td style='padding: 8px 0; text-align: right;'>{$email_order['order_no']}</td>
                                        </tr>
                                        <tr>
                                            <td style='padding: 8px 0; color: #666;'><strong>Order Date:</strong></td>
                                            <td style='padding: 8px 0; text-align: right;'>" . date('M d, Y', strtotime($email_order['created_at'])) . "</td>
                                        </tr>
                                        <tr>
                                            <td style='padding: 8px 0; color: #666;'><strong>Status:</strong></td>
                                            <td style='padding: 8px 0; text-align: right;'><span style='color: #28a745; font-weight: bold;'>Shipped</span></td>
                                        </tr>
                                    </table>
                                </div>
                                
                                <h3 style='color: #333; margin: 25px 0 15px 0;'>Order Items</h3>
                                <table style='width: 100%; border-collapse: collapse; margin-bottom: 20px;'>
                                    <thead>
                                        <tr style='background: #f1f3f5;'>
                                            <th style='padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;'>Product</th>
                                            <th style='padding: 12px; text-align: center; border-bottom: 2px solid #dee2e6;'>Qty</th>
                                            <th style='padding: 12px; text-align: right; border-bottom: 2px solid #dee2e6;'>Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {$email_items_html}
                                    </tbody>
                                </table>
                                
                                <div style='background: #28a745; color: white; padding: 15px; border-radius: 8px; text-align: right; margin: 20px 0;'>
                                    <p style='margin: 0; font-size: 18px;'><strong>Total Amount: RM " . number_format($email_order['total_amount'], 2) . "</strong></p>
                                </div>
                            </div>
                            
                            <div style='background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 13px;'>
                                <p style='margin: 0 0 10px 0;'>Thank you for shopping with HomeZ!</p>
                                <p style='margin: 0;'>© 2025 HomeZ Electrical Appliances. All rights reserved.</p>
                            </div>
                        </div>";
                        
                        $result = send_email($email_order['email'], $subject, $body, 'HomeZ Online');
                        
                        if ($result === true) {
                            temp('success', 'Order status updated to ' . $new_status . ' and confirmation email sent!');
                        } else {
                            error_log("Email sending failed: " . $result);
                            temp('success', 'Order status updated to ' . $new_status . ' (Email notification failed)');
                        }
                    } catch (Exception $e) {
                         // Should not happen as send_email catches exceptions, but keeping for safety
                         error_log("Email error: " . $e->getMessage());
                    }
                } else {
                    temp('success', 'Order status updated to ' . $new_status);
                }
            } elseif ($new_status === 'Delivered') {
                // 📧 Send Order Delivered Email when status changes to "Delivered"
                // Get order details for email
                $email_stmt = $_db->prepare("
                    SELECT o.*, u.username, u.email 
                    FROM orders o 
                    JOIN user u ON o.user_id = u.id 
                    WHERE o.id = ?
                ");
                $email_stmt->execute([$order_id]);
                $email_order = $email_stmt->fetch();
                
                if ($email_order) {
                    // Get order items
                    $items_stmt = $_db->prepare("
                        SELECT product_name, quantity, price 
                        FROM order_products 
                        WHERE order_id = ?
                    ");
                    $items_stmt->execute([$order_id]);
                    $items = $items_stmt->fetchAll();
                    
                    // Build email HTML
                    $email_items_html = "";
                    foreach ($items as $item) {
                        $email_items_html .= "<tr><td style='padding:8px; border-bottom:1px solid #eee;'>{$item['product_name']}</td><td style='padding:8px; border-bottom:1px solid #eee;'>x {$item['quantity']}</td><td style='padding:8px; border-bottom:1px solid #eee;'>RM " . number_format($item['price'], 2) . "</td></tr>";
                    }
                    
                    try {
                        // Build email content
                        $subject = "Order Delivered - {$email_order['order_no']}";
                        
                        $body = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; color: #333;'>
                            <div style='background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); padding: 30px; text-align: center;'>
                                <h1 style='color: white; margin: 0; font-size: 28px;'>📦 Order Delivered!</h1>
                                <p style='color: #fff; margin-top: 10px; font-size: 16px;'>Your package has arrived</p>
                            </div>
                            
                            <div style='padding: 30px; background: #ffffff;'>
                                <p style='font-size: 16px; margin-bottom: 20px;'>Hi <strong>{$email_order['username']}</strong>,</p>
                                <p style='line-height: 1.6; color: #555;'>Great news! Your order has been successfully delivered. We hope you enjoy your purchase!</p>
                                
                                <div style='background: #cfe2ff; padding: 15px; border-left: 4px solid #007bff; margin: 20px 0;'>
                                    <p style='margin: 0; color: #004085;'><strong>✅ Order Status: Delivered</strong><br>
                                    Your package has been delivered successfully!</p>
                                </div>
                                
                                <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 25px 0;'>
                                    <h3 style='margin: 0 0 15px 0; color: #007bff; border-bottom: 2px solid #007bff; padding-bottom: 10px;'>Order Details</h3>
                                    <table style='width: 100%; border-collapse: collapse;'>
                                        <tr>
                                            <td style='padding: 8px 0; color: #666;'><strong>Order Number:</strong></td>
                                            <td style='padding: 8px 0; text-align: right;'>{$email_order['order_no']}</td>
                                        </tr>
                                        <tr>
                                            <td style='padding: 8px 0; color: #666;'><strong>Order Date:</strong></td>
                                            <td style='padding: 8px 0; text-align: right;'>" . date('M d, Y', strtotime($email_order['created_at'])) . "</td>
                                        </tr>
                                        <tr>
                                            <td style='padding: 8px 0; color: #666;'><strong>Delivered On:</strong></td>
                                            <td style='padding: 8px 0; text-align: right;'>" . date('M d, Y') . "</td>
                                        </tr>
                                    </table>
                                </div>
                                
                                <h3 style='color: #333; margin: 25px 0 15px 0;'>Delivered Items</h3>
                                <table style='width: 100%; border-collapse: collapse; margin-bottom: 20px;'>
                                    <thead>
                                        <tr style='background: #f1f3f5;'>
                                            <th style='padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;'>Product</th>
                                            <th style='padding: 12px; text-align: center; border-bottom: 2px solid #dee2e6;'>Qty</th>
                                            <th style='padding: 12px; text-align: right; border-bottom: 2px solid #dee2e6;'>Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {$email_items_html}
                                    </tbody>
                                </table>
                                
                                <div style='background: #007bff; color: white; padding: 15px; border-radius: 8px; text-align: right; margin: 20px 0;'>
                                    <p style='margin: 0; font-size: 18px;'><strong>Total Amount: RM " . number_format($email_order['total_amount'], 2) . "</strong></p>
                                </div>
                                
                                <div style='background: #fff3cd; padding: 20px; border-left: 4px solid #ffc107; margin: 20px 0; text-align: center;'>
                                    <h4 style='margin: 0 0 10px 0; color: #856404;'>⭐ How was your experience?</h4>
                                    <p style='margin: 0 0 15px 0; color: #856404;'>We'd love to hear your feedback!</p>
                                    <a href='http://localhost:8000/user/my_reviews.php' style='display: inline-block; padding: 12px 30px; background: #ffc107; color: #000; text-decoration: none; border-radius: 6px; font-weight: bold;'>
                                        Leave a Review
                                    </a>
                                </div>
                            </div>
                            
                            <div style='background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 13px;'>
                                <p style='margin: 0 0 10px 0;'>Thank you for shopping with HomeZ!</p>
                                <p style='margin: 0;'>© 2025 HomeZ Electrical Appliances. All rights reserved.</p>
                            </div>
                        </div>";
                        
                        $result = send_email($email_order['email'], $subject, $body, 'HomeZ Online');
                        
                        if ($result === true) {
                            temp('success', 'Order status updated to ' . $new_status . ' and delivery confirmation email sent!');
                        } else {
                            error_log("Email sending failed: " . $result);
                            temp('success', 'Order status updated to ' . $new_status . ' (Email notification failed)');
                        }
                    } catch (Exception $e) {
                         error_log("Email error: " . $e->getMessage());
                    }
                } else {
                    temp('success', 'Order status updated to ' . $new_status);
                }
            } else {
                temp('success', 'Order status updated to ' . $new_status);
            }
        } else {
            temp('danger', 'Invalid status transition from ' . $current_order['status'] . ' to ' . $new_status);
        }
    }
    
    // Refresh the page to show changes
    header("Location: admin_order_details.php?id=" . $order_id . ($user_id ? "&user_id=$user_id" : ""));
    exit;
}

// ========================================================
// 2. FETCH ORDER DATA
// ========================================================

$stmt = $_db->prepare("
    SELECT 
        o.*,
        u.username,
        u.email,
        u.phone,
        p.payment_method,
        p.payment_date,
        r.receipt_number
    FROM orders o
    LEFT JOIN user u ON o.user_id = u.id
    LEFT JOIN payment p ON o.id = p.order_id
    LEFT JOIN receipt r ON p.id = r.payment_id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    temp('danger', 'Order not found');
    if ($user_id) {
        redirect('admin_user_orders.php?user_id=' . $user_id);
    } else {
        redirect('admin_orders.php');
    }
}

// Fetch order products
$stmt = $_db->prepare("
    SELECT op.*, 
           (SELECT filename FROM image WHERE product_id = op.product_id AND is_thumbnail = 1 LIMIT 1) as product_photo
    FROM order_products op
    WHERE op.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();

include '../admin_header.php';
?>

<style>
/* ... (Keep your existing styles) ... */
.order-detail-container { max-width: 1200px; margin: 0 auto; }
.back-btn { display: inline-block; margin-bottom: 20px; padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px; font-weight: 600; }
.back-btn:hover { background: #5a6268; }
.detail-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px; }
.detail-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.card-title { font-size: 18px; font-weight: 600; color: #33397d; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #f0f0f0; }
.info-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0; align-items: center; }
.info-label { font-weight: 600; color: #666; }
.info-value { color: #333; text-align: right; }
.product-item { display: flex; gap: 15px; padding: 15px; border-bottom: 1px solid #f0f0f0; }
.product-image { width: 80px; height: 80px; object-fit: cover; border-radius: 6px; border: 1px solid #e0e0e0; }
.product-info { flex: 1; }
.product-name { font-weight: 600; margin-bottom: 5px; }
.product-qty { color: #666; font-size: 0.9em; }
.product-price { text-align: right; font-weight: 600; color: #33397d; }
.total-row { display: flex; justify-content: space-between; padding: 20px; background: #f8f9fa; font-size: 1.2em; font-weight: 700; color: #33397d; }
.address-box { background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 4px solid #33397d; line-height: 1.8; }
.status-badge { display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 0.9em; font-weight: 600; text-transform: capitalize; }
.status-pending { background: #fff3cd; color: #856404; }
.status-to_receive { background: #cce5ff; color: #004085; }
.status-completed { background: #d4edda; color: #155724; }
.status-cancelled { background: #f8d7da; color: #721c24; }

/* New Styles for Forms */
.action-form { display: flex; gap: 5px; justify-content: flex-end; }
.action-select { padding: 5px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
.action-submit { padding: 5px 10px; background: #33397d; color: white; border: none; border-radius: 4px; cursor: pointer; }
.action-submit:hover { background: #252a5a; }
</style>

<div class="order-detail-container">
    <?php if ($user_id): ?>
        <a href="admin_user_orders.php?user_id=<?= $user_id ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to User Orders
        </a>
    <?php else: ?>
        <a href="admin_orders.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Orders
        </a>
    <?php endif; ?>

    <h1 class="admin-title">Order Details: <?= htmlspecialchars($order['order_no']) ?></h1>

    <div class="detail-grid">
        <div>
            <div class="detail-card">
                <h2 class="card-title">Order Items</h2>
                <?php foreach ($order_items as $item): ?>
                    <div class="product-item">
                        <?php if (!empty($item['product_photo'])): ?>
                            <img src="../../images/products/<?= htmlspecialchars($item['product_photo']) ?>" 
                                 alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                 class="product-image"
                                 onerror="this.src='../../image/blank.png'">
                        <?php else: ?>
                            <img src="../../image/blank.png" 
                                 alt="No image" 
                                 class="product-image">
                        <?php endif; ?>
                        <div class="product-info">
                            <div class="product-name"><?= htmlspecialchars($item['product_name']) ?></div>
                            <div class="product-qty">Quantity: <?= $item['quantity'] ?></div>
                            <div class="product-qty">Price: RM <?= number_format($item['price'], 2) ?></div>
                        </div>
                        <div class="product-price">
                            RM <?= number_format($item['price'] * $item['quantity'], 2) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="total-row">
                    <span>Total Amount:</span>
                    <span>RM <?= number_format($order['total_amount'], 2) ?></span>
                </div>
            </div>

            <div class="detail-card" style="margin-top: 20px;">
                <h2 class="card-title">Shipping Address</h2>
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
                    <div style="color: #999; font-style: italic;">No shipping address recorded</div>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <div class="detail-card">
                <h2 class="card-title">Order Information</h2>
                
                <div class="info-row">
                    <span class="info-label">Order Number:</span>
                    <span class="info-value"><strong><?= htmlspecialchars($order['order_no']) ?></strong></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Order Date:</span>
                    <span class="info-value"><?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Order Status:</span>
                    <span class="info-value">
                        <?php 
                        $status_colors = getStatusColor($order['status']);
                        $allowed_transitions = getAllowedStatusTransitions($order['status']);
                        ?>
                        
                        <?php if (empty($allowed_transitions)): ?>
                            <!-- Final state - cannot change -->
                            <span class="status-badge" style="background: <?= $status_colors['bg'] ?>; color: <?= $status_colors['text'] ?>;">
                                <?= htmlspecialchars($order['status']) ?>
                            </span>
                        <?php else: ?>
                            <!-- Allow admin to change status -->
                            <form method="POST" class="action-form">
                                <select name="status" class="action-select">
                                    <option value="<?= $order['status'] ?>" selected><?= htmlspecialchars($order['status']) ?> (Current)</option>
                                    <?php foreach ($allowed_transitions as $transition): ?>
                                        <option value="<?= $transition ?>"><?= htmlspecialchars($transition) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="update_status" class="action-submit">Update</button>
                            </form>
                        <?php endif; ?>
                    </span>
                </div>
            </div>

            <div class="detail-card" style="margin-top: 20px;">
                <h2 class="card-title">Customer Information</h2>
                <div class="info-row">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?= htmlspecialchars($order['username']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?= htmlspecialchars($order['email']) ?></span>
                </div>
                <?php if ($order['phone']): ?>
                    <div class="info-row">
                        <span class="info-label">Phone:</span>
                        <span class="info-value"><?= htmlspecialchars($order['phone']) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="detail-card" style="margin-top: 20px;">
                <h2 class="card-title">Payment Information</h2>
                
                <?php
                // Determine payment status
                // Logic: If Order Status is Cancelled/Cancel -> Refunded. Otherwise -> Paid.
                $status_check = strtolower(trim($order['status']));
                
                if ($status_check === 'cancelled' || $status_check === 'cancel') {
                    $payment_status = 'Refunded';
                    $payment_badge_style = 'background: #f8d7da; color: #721c24;'; // Light Red BG, Dark Red Text
                } else {
                    $payment_status = 'Paid';
                    $payment_badge_style = 'background: #28a745; color: white;'; // Green for Paid
                }
                ?>
                <div class="info-row">
                    <span class="info-label">Payment Status:</span>
                    <span class="info-value">
                        <span style="<?= $payment_badge_style ?> padding: 4px 12px; border-radius: 12px; font-size: 0.85em; font-weight: bold;">
                            <?= $payment_status ?>
                        </span>
                    </span>
                </div>

                <div class="info-row">
                    <span class="info-label">Payment Method:</span>
                    <span class="info-value"><?= htmlspecialchars($order['payment_method'] ?? 'N/A') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Payment Date:</span>
                    <span class="info-value">
                        <?= $order['payment_date'] ? date('M j, Y g:i A', strtotime($order['payment_date'])) : 'N/A' ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Receipt Number:</span>
                    <span class="info-value"><?= htmlspecialchars($order['receipt_number'] ?? 'N/A') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Amount Paid:</span>
                    <span class="info-value"><strong>RM <?= number_format($order['total_amount'], 2) ?></strong></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../admin_footer.php'; ?>