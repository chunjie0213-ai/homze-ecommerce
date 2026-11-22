<?php
/**
 * Auto-Confirm Pending Orders
 * 
 * This function automatically updates orders from 'Pending' to 'Order Confirmation'
 * if they were created more than 2 hours ago.
 */

function autoConfirmPendingOrders() {
    global $_db;
    
    try {
        // Find orders that are still Pending and meet the time condition
        // Check for Pending orders meeting time condition
        //AND created_at <= NOW() - INTERVAL 1 HOUR/SECOND(just change the time condition to 1 hour)
        $stmt = $_db->prepare("
            SELECT id, user_id, order_no, total_amount, created_at 
            FROM orders 
            WHERE status = 'Pending' 
            AND created_at <= NOW() - INTERVAL 10 SECOND
        ");
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($orders)) {
            return 0;
        }
        
        $count = 0;
        
        foreach ($orders as $order) {
            // Update Status individually
            $update = $_db->prepare("UPDATE orders SET status = 'Order Confirmation' WHERE id = ?");
            $update->execute([$order['id']]);
            
            // Send Confirmation Email
            sendOrderConfirmedEmail($order);
            
            $count++;
        }
        
        // Log the action
        if ($count > 0) {
            error_log("[Auto-Confirm] Confirmed $count orders at " . date('Y-m-d H:i:s'));
        }
        
        return $count;
        
    } catch (PDOException $e) {
        error_log("[Auto-Confirm Error] " . $e->getMessage());
        return 0;
    }
}

/**
 * Send Order Confirmation Email
 */
function sendOrderConfirmedEmail($order) {
    global $_db;
    
    // Get user details
    $stmt = $_db->prepare("SELECT username, email FROM user WHERE id = ?");
    $stmt->execute([$order['user_id']]);
    $user = $stmt->fetch();
    
    // Get order items for the email table
    $items_stmt = $_db->prepare("SELECT product_name, quantity, price FROM order_products WHERE order_id = ?");
    $items_stmt->execute([$order['id']]);
    $items = $items_stmt->fetchAll();
    
    // Build items HTML
    $email_items_html = "";
    foreach ($items as $item) {
        $email_items_html .= "<tr><td style='padding:8px; border-bottom:1px solid #eee;'>{$item['product_name']}</td><td style='padding:8px; border-bottom:1px solid #eee; text-align:center;'>x {$item['quantity']}</td><td style='padding:8px; border-bottom:1px solid #eee; text-align:right;'>RM " . number_format($item['price'], 2) . "</td></tr>";
    }
    
    if ($user) {
        $subject = "Order Confirmed - " . $order['order_no'];
        
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; color: #333;'>
            <div style='background: linear-gradient(135deg, #28a745 0%, #20c997 100%); padding: 30px; text-align: center;'>
                <h1 style='color: white; margin: 0; font-size: 28px;'>✅ Order Confirmed!</h1>
                <p style='color: #fff; margin-top: 10px; font-size: 16px;'>Your order is being processed</p>
            </div>
            
            <div style='padding: 30px; background: #ffffff;'>
                <p style='font-size: 16px; margin-bottom: 20px;'>Hi <strong>" . htmlspecialchars($user['username']) . "</strong>,</p>
                <p style='line-height: 1.6; color: #555;'>Great news! Your order <strong>{$order['order_no']}</strong> has been confirmed by our system and is now being prepared.</p>
                
                <div style='background: #d4edda; padding: 15px; border-left: 4px solid #28a745; margin: 20px 0;'>
                    <p style='margin: 0; color: #155724;'><strong>✅ Order Status: Confirmed</strong><br>
                    We are getting your items ready for shipment!</p>
                </div>
                
                <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 25px 0;'>
                    <h3 style='margin: 0 0 15px 0; color: #28a745; border-bottom: 2px solid #28a745; padding-bottom: 10px;'>Order Details</h3>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'><strong>Order Number:</strong></td>
                            <td style='padding: 8px 0; text-align: right;'>{$order['order_no']}</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'><strong>Order Date:</strong></td>
                            <td style='padding: 8px 0; text-align: right;'>" . date('M d, Y', strtotime($order['created_at'])) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'><strong>Status:</strong></td>
                            <td style='padding: 8px 0; text-align: right;'><span style='color: #28a745; font-weight: bold;'>Confirmed</span></td>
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
                        $email_items_html
                    </tbody>
                </table>
                
                <div style='background: #28a745; color: white; padding: 15px; border-radius: 8px; text-align: right; margin: 20px 0;'>
                    <p style='margin: 0; font-size: 18px;'><strong>Total Amount: RM " . number_format($order['total_amount'], 2) . "</strong></p>
                </div>
                
                <div style='text-align: center; margin-top: 30px;'>
                    <a href='http://localhost:8000/order/details.php?id={$order['id']}' 
                       style='background: #28a745; color: white; padding: 12px 25px; text-decoration: none; border-radius: 4px; font-weight: bold;'>
                        View Order Details
                    </a>
                </div>
            </div>
            
            <div style='background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 13px;'>
                <p style='margin: 0 0 10px 0;'>Thank you for shopping with HomeZ!</p>
                <p style='margin: 0;'>© 2025 HomeZ Electrical Appliances. All rights reserved.</p>
            </div>
        </div>";
        
        // Use send_email from base.php
        if (function_exists('send_email')) {
            send_email($user['email'], $subject, $body, 'HomeZ Online');
        }
    }
}


/**
 * Send Order Cancelled Email
 */
function sendOrderCancelledEmail($order) {
    global $_db;
    
    // Get user details
    $stmt = $_db->prepare("SELECT username, email FROM user WHERE id = ?");
    $stmt->execute([$order['user_id']]);
    $user = $stmt->fetch();
    
    // Get order items for the email table
    $items_stmt = $_db->prepare("SELECT product_name, quantity, price FROM order_products WHERE order_id = ?");
    $items_stmt->execute([$order['id']]);
    $items = $items_stmt->fetchAll();
    
    // Build items HTML
    $email_items_html = "";
    foreach ($items as $item) {
        $email_items_html .= "<tr><td style='padding:8px; border-bottom:1px solid #eee;'>{$item['product_name']}</td><td style='padding:8px; border-bottom:1px solid #eee; text-align:center;'>x {$item['quantity']}</td><td style='padding:8px; border-bottom:1px solid #eee; text-align:right;'>RM " . number_format($item['price'], 2) . "</td></tr>";
    }
    
    if ($user) {
        $subject = "Order Cancelled - " . $order['order_no'];
        
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; color: #333;'>
            <!-- Header (Red Gradient) -->
            <div style='background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); padding: 30px; text-align: center;'>
                <h1 style='color: white; margin: 0; font-size: 28px;'>❌ Order Cancelled</h1>
                <p style='color: #fff; margin-top: 10px; font-size: 16px;'>Your order has been updated</p>
            </div>
            
            <div style='padding: 30px; background: #ffffff;'>
                <p style='font-size: 16px; margin-bottom: 20px;'>Hi <strong>" . htmlspecialchars($user['username']) . "</strong>,</p>
                <p style='line-height: 1.6; color: #555;'>This email is to confirm that your order <strong>{$order['order_no']}</strong> has been cancelled.</p>
                
                <div style='background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545; margin: 20px 0;'>
                    <p style='margin: 0; color: #721c24;'><strong>❌ Cancelled Successful</strong><br>
                    Amount <strong>RM " . number_format($order['total_amount'], 2) . "</strong> will be refunded to your {$order['payment_method']} within 5-7 business days.</p>
                </div>
                
                <h3 style='color: #dc3545; margin: 25px 0 15px 0; border-bottom: 2px solid #dc3545; padding-bottom: 10px;'>Cancelled Items</h3>
                <table style='width: 100%; border-collapse: collapse; margin-bottom: 20px;'>
                    <thead>
                        <tr style='background: #f1f3f5;'>
                            <th style='padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;'>Product</th>
                            <th style='padding: 12px; text-align: center; border-bottom: 2px solid #dee2e6;'>Qty</th>
                            <th style='padding: 12px; text-align: right; border-bottom: 2px solid #dee2e6;'>Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        $email_items_html
                    </tbody>
                </table>
                
                <div style='background: #6c757d; color: white; padding: 15px; border-radius: 8px; text-align: right; margin: 20px 0;'>
                    <p style='margin: 0; font-size: 18px;'><strong>Refund Amount: RM " . number_format($order['total_amount'], 2) . "</strong></p>
                </div>
                
                <div style='text-align: center; margin-top: 30px;'>
                    <a href='http://localhost:8000/order/details.php?id={$order['id']}' 
                       style='background: #dc3545; color: white; padding: 12px 25px; text-decoration: none; border-radius: 4px; font-weight: bold;'>
                        View Order Details
                    </a>
                </div>
            </div>
            
            <div style='background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 13px;'>
                <p style='margin: 0 0 10px 0;'>Need help? Reply to this email.</p>
                <p style='margin: 0;'>© 2025 HomeZ Electrical Appliances.</p>
            </div>
        </div>";
        
        // Use send_email from base.php
        if (function_exists('send_email')) {
            send_email($user['email'], $subject, $body, 'HomeZ Online');
        }
    }
}

/**
 * Check if user can cancel order
 * 
 * @param string $status Current order status
 * @return bool True if cancellation is allowed
 */
function canCancelOrder($status) {
    // Only allow cancellation for Pending orders (before confirmation)
    return $status === 'Pending';
}

/**
 * Get status badge color
 * 
 * @param string $status Order status
 * @return array ['bg' => background color, 'text' => text color]
 */
function getStatusColor($status) {
    $colors = [
        'Pending' => ['bg' => '#ffc107', 'text' => '#000'],  // Orange/Yellow
        'Order Confirmation' => ['bg' => '#17a2b8', 'text' => '#fff'],  // Blue
        'Shipped' => ['bg' => '#6f42c1', 'text' => '#fff'],  // Purple
        'Delivered' => ['bg' => '#28a745', 'text' => '#fff'],  // Green
        'Cancel' => ['bg' => '#dc3545', 'text' => '#fff'],  // Red
        'Received' => ['bg' => '#155724', 'text' => '#fff'],  // Dark Green
    ];
    
    return $colors[$status] ?? ['bg' => '#6c757d', 'text' => '#fff'];  // Default gray
}

/**
 * Get allowed status transitions for admin
 * 
 * @param string $currentStatus Current order status
 * @return array Allowed next statuses
 */
function getAllowedStatusTransitions($currentStatus) {
    $transitions = [
        'Pending' => [],  // Admin cannot change Pending (auto-confirms)
        'Order Confirmation' => ['Shipped'],  // Can only proceed to Shipped
        'Shipped' => ['Delivered'],  // Can only proceed to Delivered
        'Delivered' => [],  // User marks as Received
        'Cancel' => [],  // Final state
        'Received' => [],  // Final state
    ];
    
    return $transitions[$currentStatus] ?? [];
}

/**
 * Get status display name in Chinese
 * 
 * @param string $status Order status
 * @return string Chinese name
 */
function getStatusNameChinese($status) {
    $names = [
        'Pending' => 'Pending',
        'Order Confirmation' => 'Order Confirmation',
        'Shipped' => 'Shipped',
        'Delivered' => 'Delivered',
        'Cancel' => 'Cancelled',
        'Received' => 'Received',
    ];
    
    return $names[$status] ?? $status;
}

/**
 * Check if "Confirm Receipt" button should be shown
 * 
 * @param string $status Order status
 * @return bool True if button should be shown
 */
function canConfirmReceipt($status) {
    return $status === 'Delivered';
}
?>
