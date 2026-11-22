<?php
require '../base.php'; 
require __DIR__ . '/../lib/vendor/autoload.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$stripe_secret_key = STRIPE_SECRET_KEY; 
\Stripe\Stripe::setApiKey($stripe_secret_key);

$session_id = $_GET['session_id'] ?? null;

if ($session_id) {
    try {
        // 1. Get Session Details
        $session = \Stripe\Checkout\Session::retrieve([
            'id' => $session_id,
            'expand' => ['payment_intent.payment_method'] 
        ]);
        
        // Check session status and handle accordingly
        if ($session->status == 'complete') {
            $user_id = $session->metadata->user_id ?? null;
            $points_deducted = intval($session->metadata->points_deducted ?? 0);
            $points_earned = intval($session->metadata->points_earned ?? 0);
            
            $raw_voucher_id = $session->metadata->voucher_id ?? null;
            $voucher_id = !empty($raw_voucher_id) ? $raw_voucher_id : null;
            
            $selected_address_id = $session->metadata->selected_address_id ?? null;
            $total_paid = $session->amount_total / 100;
            $customer_email = $session->customer_details->email ?? $_SESSION['user']['email'];
            
            // Check if selected cart items exist (not all cart items)
            $cart_check = $_db->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ? AND is_selected = 1");
            $cart_check->execute([$user_id]);
            if ($cart_check->fetchColumn() == 0) {
                 header("Location: history.php");
                 exit();
            }

            // Get shipping address logic
            $shipping_address = null;
            if ($selected_address_id) {
                $addr_stmt = $_db->prepare("SELECT * FROM user_address WHERE id = ? AND user_id = ?");
                $addr_stmt->execute([$selected_address_id, $user_id]);
                $user_address = $addr_stmt->fetch();
                
                if ($user_address) {
                    $shipping_address = json_encode([
                        'name' => $user_address['name'],
                        'phone' => $user_address['phone'],
                        'line1' => $user_address['address'],
                        'line2' => '',
                        'city' => $user_address['city'],
                        'state' => $user_address['state'],
                        'postal_code' => $user_address['postcode'],
                        'country' => 'MY'
                    ]);
                }
            }
            
            if (!$shipping_address && isset($session->shipping_details)) {
                $shipping_address = json_encode([
                    'name' => $session->shipping_details->name ?? '',
                    'phone' => $session->customer_details->phone ?? '',
                    'line1' => $session->shipping_details->address->line1 ?? '',
                    'line2' => $session->shipping_details->address->line2 ?? '',
                    'city' => $session->shipping_details->address->city ?? '',
                    'state' => $session->shipping_details->address->state ?? '',
                    'postal_code' => $session->shipping_details->address->postal_code ?? '',
                    'country' => $session->shipping_details->address->country ?? 'MY'
                ]);
            }

            // Determine Payment Method Name
            $payment_method_obj = $session->payment_intent->payment_method;
            $actual_type = $payment_method_obj->type;
            $payment_method_db = 'Unknown'; 

            if ($actual_type == 'card') {
                if (isset($payment_method_obj->card->wallet->type)) {
                    $wallet_type = $payment_method_obj->card->wallet->type;
                    if ($wallet_type == 'google_pay') $payment_method_db = 'Google Pay';
                    elseif ($wallet_type == 'apple_pay') $payment_method_db = 'Apple Pay';
                    else $payment_method_db = 'E-Wallet (' . ucfirst($wallet_type) . ')';
                } else {
                    $payment_method_db = 'Credit / Debit Card';
                }
            } elseif ($actual_type == 'fpx') {
                $payment_method_db = 'FPX (Online Banking)';
            } elseif ($actual_type == 'grabpay') {
                $payment_method_db = 'GrabPay';
            } elseif ($actual_type == 'alipay') {
                $payment_method_db = 'Alipay';
            } else {
                $payment_method_db = ucfirst($actual_type);
            }

            if ($user_id) {
                // Get ONLY SELECTED Cart Items
                $stm = $_db->prepare('
                    SELECT c.product_id, c.quantity, p.name, p.price, p.stock 
                    FROM cart c 
                    JOIN product p ON c.product_id = p.id 
                    WHERE c.user_id = ? AND c.is_selected = 1
                ');
                $stm->execute([$user_id]);
                $cart_items = $stm->fetchAll();

                if ($cart_items) {
                    $_db->beginTransaction(); 

                    try {
                        // Set initial status to 'Pending' (will auto-confirm after 2 hours)
                        $order_no = 'ORD-' . strtoupper(uniqid()); 
                        $stm = $_db->prepare("
                            INSERT INTO orders 
                            (user_id, order_no, total_amount, payment_method, status, payment_status, shipping_address, created_at, user_voucher_id) 
                            VALUES (?, ?, ?, ?, 'Pending', 'Paid', ?, NOW(), ?)
                        ");
                        $stm->execute([
                            $user_id, 
                            $order_no, 
                            $total_paid, 
                            $payment_method_db, 
                            $shipping_address, 
                            $voucher_id
                        ]);
                        $order_id = $_db->lastInsertId(); 

                        // Insert Products & Deduct Stock
                        $email_items_html = "";
                        foreach ($cart_items as $item) {
                            $stm = $_db->prepare("INSERT INTO order_products (order_id, product_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?)");
                            $stm->execute([$order_id, $item['product_id'], $item['name'], $item['quantity'], $item['price']]);

                            $new_stock = max(0, $item['stock'] - $item['quantity']);
                            $updateStock = $_db->prepare("UPDATE product SET stock = ? WHERE id = ?");
                            $updateStock->execute([$new_stock, $item['product_id']]);

                            $email_items_html .= "<tr><td style='padding:8px; border-bottom:1px solid #eee;'>{$item['name']}</td><td style='padding:8px; border-bottom:1px solid #eee;'>x {$item['quantity']}</td><td style='padding:8px; border-bottom:1px solid #eee;'>RM " . number_format($item['price'], 2) . "</td></tr>";
                        }

                        // Insert Payment
                        $stm = $_db->prepare("INSERT INTO payment (order_id, amount, payment_method, payment_date) VALUES (?, ?, ?, NOW())");
                        $stm->execute([$order_id, $total_paid, $payment_method_db]);
                        $payment_id = $_db->lastInsertId(); 

                        // Insert Receipt
                        $receipt_no = 'RCP-' . date('Ymd') . '-' . str_pad($payment_id, 4, '0', STR_PAD_LEFT);
                        $stm = $_db->prepare("INSERT INTO receipt (payment_id, receipt_number, issued_at) VALUES (?, ?, NOW())");
                        $stm->execute([$payment_id, $receipt_no]);

                        // Update Points
                        $stmt = $_db->prepare("SELECT points FROM members WHERE user_id = ?");
                        $stmt->execute([$user_id]);
                        $member = $stmt->fetch();

                        if ($member) {
                            $new_balance = max(0, $member['points'] - $points_deducted + $points_earned);
                            $updateMember = $_db->prepare("UPDATE members SET points = ? WHERE user_id = ?");
                            $updateMember->execute([$new_balance, $user_id]);

                            update_member_tier($user_id, $new_balance);

                            if ($points_deducted > 0) {
                                $logStmt = $_db->prepare("INSERT INTO point_history (user_id, order_id, points, type, created_at) VALUES (?, ?, ?, 'used', NOW())");
                                $logStmt->execute([$user_id, $order_id, $points_deducted]);
                            }
                            
                            if ($points_earned > 0) {
                                $logStmt = $_db->prepare("INSERT INTO point_history (user_id, order_id, points, type, created_at) VALUES (?, ?, ?, 'earned', NOW())");
                                $logStmt->execute([$user_id, $order_id, $points_earned]);
                            }
                        }

                        // Clear ONLY SELECTED Cart Items
                        $clearCart = $_db->prepare("DELETE FROM cart WHERE user_id = ? AND is_selected = 1");
                        $clearCart->execute([$user_id]);

                        // Update Voucher (Only if ID exists)
                        if ($voucher_id) {
                            $updateVoucher = $_db->prepare("UPDATE user_vouchers SET status = 'used', redeemed_at = NOW() WHERE id = ? AND user_id = ?");
                            $updateVoucher->execute([$voucher_id, $user_id]);
                        }

                        $_db->commit(); 
                        $created_order_id = $order_id;

                        // Send Order Confirmation Email with E-Receipt
                        $send_email_enabled = true; // Enabled for testing
                        
                        if ($send_email_enabled) {
                            // Get customer details
                            $customer_stmt = $_db->prepare("SELECT username, email FROM user WHERE id = ?");
                            $customer_stmt->execute([$user_id]);
                            $customer = $customer_stmt->fetch();
                            $customer_name = $customer['username'] ?? 'Customer';
                            
                            $shipping_data = json_decode($shipping_address, true);
                            $ship_address = isset($shipping_data['line1']) ? 
                                $shipping_data['line1'] . ', ' . 
                                $shipping_data['city'] . ', ' . 
                                $shipping_data['state'] . ' ' . 
                                $shipping_data['postal_code'] : 'N/A';
                            
                            $subject = "Order Received - $order_no (Pending Confirmation)";
                            
                            $body = "
                            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; color: #333;'>
                                <div style='background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); padding: 30px; text-align: center;'>
                                    <h1 style='color: white; margin: 0; font-size: 28px;'>Order Received!</h1>
                                    <p style='color: #fff; margin-top: 10px; font-size: 16px;'>Thank you for shopping with HomeZ</p>
                                </div>
                                
                                <div style='padding: 30px; background: #ffffff;'>
                                    <p style='font-size: 16px; margin-bottom: 20px;'>Hi <strong>$customer_name</strong>,</p>
                                    <p style='line-height: 1.6; color: #555;'>Your order has been successfully received and payment confirmed. Your order is currently <strong>pending confirmation</strong> and will be processed shortly.</p>
                                    
                                    <div style='background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 20px 0;'>
                                        <p style='margin: 0; color: #856404;'><strong>⏳ Order Status: Pending Confirmation</strong><br>
                                        We will send you another email once your order is confirmed and ready for shipment.</p>
                                    </div>
                                    
                                    <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 25px 0;'>
                                        <h3 style='margin: 0 0 15px 0; color: #667eea; border-bottom: 2px solid #667eea; padding-bottom: 10px;'>Order Details</h3>
                                        <table style='width: 100%; border-collapse: collapse;'>
                                            <tr>
                                                <td style='padding: 8px 0; color: #666;'><strong>Order Number:</strong></td>
                                                <td style='padding: 8px 0; text-align: right;'>$order_no</td>
                                            </tr>
                                            <tr>
                                                <td style='padding: 8px 0; color: #666;'><strong>Receipt Number:</strong></td>
                                                <td style='padding: 8px 0; text-align: right;'>$receipt_no</td>
                                            </tr>
                                            <tr>
                                                <td style='padding: 8px 0; color: #666;'><strong>Order Date:</strong></td>
                                                <td style='padding: 8px 0; text-align: right;'>" . date('d M Y, h:i A') . "</td>
                                            </tr>
                                            <tr>
                                                <td style='padding: 8px 0; color: #666;'><strong>Payment Method:</strong></td>
                                                <td style='padding: 8px 0; text-align: right;'>$payment_method_db</td>
                                            </tr>
                                            <tr>
                                                <td style='padding: 8px 0; color: #666;'><strong>Payment Status:</strong></td>
                                                <td style='padding: 8px 0; text-align: right;'><span style='color: #28a745; font-weight: bold;'>✓ Paid</span></td>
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
                                    
                                    <div style='background: #667eea; color: white; padding: 15px; border-radius: 8px; text-align: right; margin: 20px 0;'>
                                        <p style='margin: 0; font-size: 18px;'><strong>Total Amount: RM " . number_format($total_paid, 2) . "</strong></p>
                                    </div>
                                    
                                    <div style='background: #e7f3ff; padding: 15px; border-left: 4px solid #2196F3; margin: 20px 0;'>
                                        <h4 style='margin: 0 0 10px 0; color: #1976D2;'>📦 Shipping Address</h4>
                                        <p style='margin: 0; line-height: 1.6; color: #555;'>
                                            <strong>{$shipping_data['name']}</strong><br>
                                            Phone: {$shipping_data['phone']}<br>
                                            $ship_address
                                        </p>
                                    </div>
                                    
                                    <div style='margin-top: 30px; padding-top: 20px; border-top: 1px dashed #dee2e6; text-align: center;'>
                                        <p style='color: #666; font-size: 14px; margin-bottom: 15px;'>Track your order anytime</p>
                                        <a href='http://localhost:8000/order/details.php?id=$order_id' 
                                           style='display: inline-block; background: #667eea; color: white; padding: 12px 30px; 
                                                  text-decoration: none; border-radius: 6px; font-weight: bold;'>
                                            View Order Details
                                        </a>
                                    </div>
                                </div>
                                
                                <div style='background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 13px;'>
                                    <p style='margin: 0 0 10px 0;'>Need help? Contact us at <a href='mailto:homezelectricalappliances@gmail.com' style='color: #667eea;'>support@homez.com</a></p>
                                    <p style='margin: 0;'>© 2025 HomeZ Electrical Appliances. All rights reserved.</p>
                                </div>
                            </div>";
                            
                            $result = send_email($customer_email, $subject, $body, 'HomeZ Online');
                            if ($result !== true) {
                                error_log("Email sending failed for Order #$order_id: " . $result);
                            }
                        }

                    } catch (Exception $e) {
                        $_db->rollBack();
                        die("Database Error: " . $e->getMessage());
                    }
                }
            }
        
            if (isset($created_order_id)) {
                temp('success', "Order placed successfully! A confirmation email has been sent to $customer_email.");
                header("Location: details.php?id=" . $created_order_id); 
            } else {
                header("Location: ../index.php"); 
            }
            exit();
        } else {
            // PAYMENT FAILED OR CANCELLED
            $payment_intent_id = $session->payment_intent ?? null;
            $_title = 'Payment Failed';
            include '../header.php';
            ?>
            
            <!-- Link to external CSS -->
            <link rel="stylesheet" href="../css/order.css">
            
            <?php
            // Determine error message based on session status
            $error_title = "Payment Failed";
            $error_message = "Your payment could not be processed.";
            $error_details = "";
            
            if ($session->status == 'expired') {
                $error_title = "Session Expired";
                $error_message = "Your payment session has expired. Please try again.";
                $error_details = "Payment sessions expire after 24 hours of inactivity.";
            } elseif ($payment_intent_id) {
                // Get payment intent to check for specific error
                try {
                    $payment_intent = \Stripe\PaymentIntent::retrieve($payment_intent_id);
                    
                    if ($payment_intent->status == 'canceled') {
                        $error_title = "Payment Cancelled";
                        $error_message = "You cancelled the payment process.";
                        $error_details = "No charges were made to your account.";
                    } elseif ($payment_intent->status == 'requires_payment_method') {
                        // This happens when test payment fails
                        $error_title = "Test Payment Failed";
                        $error_message = "This is a test payment that was intentionally failed.";
                        $error_details = "You clicked the 'FAIL TEST PAYMENT' button on Stripe's test page. This is used for testing error handling. In production, this would be a real payment failure.";
                    } else {
                        $last_error = $payment_intent->last_payment_error;
                        if ($last_error) {
                            $error_details = $last_error->message ?? "Unknown error occurred during payment processing.";
                        }
                    }
                } catch (Exception $e) {
                    $error_details = $e->getMessage();
                }
            }
            ?>
            
            <div class="payment-error-container">
                <div class="error-icon">
                    <i class="fas fa-times"></i>
                </div>
                
                <h1 class="error-title"><?= $error_title ?></h1>
                <p class="error-message"><?= $error_message ?></p>
                
                <?php if ($error_details): ?>
                    <div class="error-details">
                        <strong>📋 Details:</strong>
                        <p><?= htmlspecialchars($error_details) ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="session-info">
                    <i class="fas fa-info-circle"></i> 
                    <strong>Session ID:</strong> <?= htmlspecialchars($session_id) ?><br>
                    <strong>Status:</strong> <?= htmlspecialchars($session->status) ?>
                </div>
                
                <div class="action-buttons">
                    <a href="../cart/cart.php" class="btn btn-primary">
                        <i class="fas fa-shopping-cart"></i> Return to Cart
                    </a>
                    <a href="../index.php" class="btn btn-secondary">
                        <i class="fas fa-home"></i> Go to Home
                    </a>
                </div>
            </div>
            
            <?php
            include '../footer.php';
            exit();
        }
    } catch (Exception $e) {
        // Show detailed error page instead of just echo
        $_title = 'Payment Error';
        include '../header.php';
        ?>
        
        <!-- Link to external CSS -->
        <link rel="stylesheet" href="../css/order.css">
        
        <div class="payment-error-container">
            <div class="error-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h1 class="error-title">Stripe Error</h1>
            <p class="error-message">An error occurred while processing your payment.</p>
            <div class="error-details">
                <strong>📋 Error Details:</strong>
                <p style="font-family: monospace; word-break: break-word;"><?= htmlspecialchars($e->getMessage()) ?></p>
            </div>
            <div class="action-buttons">
                <a href="../cart/cart.php" class="btn btn-primary">
                    <i class="fas fa-shopping-cart"></i> Return to Cart
                </a>
                <a href="../index.php" class="btn btn-secondary">
                    <i class="fas fa-home"></i> Go to Home
                </a>
            </div>
        </div>
        <?php
        include '../footer.php';
        exit();
    }
} else {
    // No session_id provided
    $_title = 'Invalid Request';
    include '../header.php';
    ?>
    
    <!-- Link to external CSS -->
    <link rel="stylesheet" href="../css/order.css">
    
    <div class="payment-error-container">
        <div class="error-icon" style="background: #ffc107;">
            <i class="fas fa-question"></i>
        </div>
        <h1 class="error-title" style="color: #856404;">Invalid Payment Session</h1>
        <p class="error-message">No payment session found. This page requires a valid Stripe checkout session.</p>
        <div class="session-info">
            <i class="fas fa-info-circle"></i> Please start a new checkout session from your cart.
        </div>
        <div class="action-buttons">
            <a href="../cart/cart.php" class="btn btn-primary">
                <i class="fas fa-shopping-cart"></i> Go to Cart
            </a>
            <a href="../index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Go to Home
            </a>
        </div>
    </div>
    <?php
    include '../footer.php';
}
?>