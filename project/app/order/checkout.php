<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start(); 
require '../base.php'; 
require_once __DIR__ . '/../lib/vendor/autoload.php';

// 1. Check Login
if (!isset($_SESSION['user'])) {
    die("Error: User is not logged in. Please log out and log back in.");
}

$user_id = $_SESSION['user']['id'];

// 2. Query all items from cart 
// This replaces the previous logic dependent on $_POST
$stm = $_db->prepare('
    SELECT c.quantity, p.name, p.price 
    FROM cart c 
    JOIN product p ON c.product_id = p.id 
    WHERE c.user_id = ? AND c.is_selected = 1
');
$stm->execute([$user_id]);
$cart_items = $stm->fetchAll();

// 3. If cart is empty, redirect back to cart
if (empty($cart_items)) {
    temp('warning', 'Please select items to checkout');
    header("Location: ../cart/");
    exit;
}

// 4. Calculate Subtotal
$subtotal = 0;
$product_names = [];

foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $product_names[] = $item['name'] . " (x" . $item['quantity'] . ")";
}

// Calculate Shipping (Keep logic consistent with cart.php or let Stripe decide)
// Note: If shipping_options are set in 'order summary' page, we can pass subtotal only,
// but to show consistent total, we assume base shipping is 0 here and let user select in Stripe.
// If you want to force charge RM10, add it here.
$shipping_cost = 0; // Let Stripe handle shipping
$total_myr = $subtotal + $shipping_cost;

// Convert to Cents for Stripe
$total_cents = intval(round($total_myr * 100));
$currency = 'myr';

// Generate a display product name list (e.g.: "Hair Dryer (x1), Iron (x2)...")
$display_product_name = implode(", ", $product_names);
if (strlen($display_product_name) > 100) {
    $display_product_name = "Cart Checkout (" . count($cart_items) . " items)";
}


// --- Member points and payment logic below ---

// Member Logic
$member = is_member(); 
$available_points = 0;

if ($member) {
    // Get points from members table (single source of truth)
    $stmt = $_db->prepare("SELECT points FROM members WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $member_data = $stmt->fetch();
    $available_points = $member_data ? $member_data['points'] : 0;
}

// Get user's available vouchers
$voucher_stmt = $_db->prepare("
    SELECT v.*, uv.id as user_voucher_id
    FROM user_vouchers uv
    JOIN vouchers v ON uv.voucher_id = v.id
    WHERE uv.user_id = ? AND uv.status = 'active'
    ORDER BY v.discount_amount DESC
");
$voucher_stmt->execute([$user_id]);
$available_vouchers = $voucher_stmt->fetchAll();

// Get user's basic information
$user_info_stmt = $_db->prepare("SELECT username, email, phone, address FROM user WHERE id = ?");
$user_info_stmt->execute([$user_id]);
$user_info = $user_info_stmt->fetch();

// Get user's saved addresses
$address_stmt = $_db->prepare("SELECT * FROM user_address WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$address_stmt->execute([$user_id]);
$saved_addresses = $address_stmt->fetchAll();

// If no saved addresses exist, create a default one from user profile
if (empty($saved_addresses) && !empty($user_info['address'])) {
    $saved_addresses = [[
        'id' => 0, // Temporary ID to indicate it's from profile
        'user_id' => $user_id,
        'name' => $user_info['username'] ?? 'User',
        'phone' => $user_info['phone'] ?? '',
        'address' => $user_info['address'] ?? '',
        'city' => '',
        'state' => '',
        'postcode' => '',
        'is_default' => 1,
        'created_at' => date('Y-m-d H:i:s')
    ]];
}

// DEBUG: Log address information
error_log("Checkout - User ID: $user_id");
error_log("Checkout - User info: " . print_r($user_info, true));
error_log("Checkout - Saved addresses count: " . count($saved_addresses));
error_log("Checkout - Saved addresses: " . print_r($saved_addresses, true));

// Calculate points value (100 Points = RM 1.00)
$points_value_myr = floor($available_points / 100);

// NEW: 20% Cap Logic
// Calculate 20% of the current total
$cap_limit_myr = $total_myr * 0.20;

// The allowed discount is the lesser of: the user's total points value OR the 20% cap
$max_discount_myr = min($points_value_myr, $cap_limit_myr);

// Stripe limit: ensure at least RM 2.00 remains
if (($total_myr - $max_discount_myr) < 2) {
    $max_discount_myr = $total_myr - 2;
}
if ($max_discount_myr < 0) {
    $max_discount_myr = 0;
}

    // --- Process Payment when "Pay Now" is clicked ---
    if (isset($_POST['action']) && $_POST['action'] === 'pay') {


        
        $use_points = isset($_POST['use_points']) ? 1 : 0;
        $voucher_code = isset($_POST['voucher_code']) ? trim($_POST['voucher_code']) : '';
        $selected_address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : null;
        
        $final_cents = $total_cents;
        $points_deducted = 0;
        $discount_amount_myr = 0;
        $voucher_discount_myr = 0;
        $used_voucher_id = null;
        
        // Apply voucher discount first
    if (!empty($voucher_code)) {
        $voucher_check = $_db->prepare("
            SELECT v.*, uv.id as user_voucher_id
            FROM user_vouchers uv
            JOIN vouchers v ON uv.voucher_id = v.id
            WHERE uv.user_id = ? AND v.code = ? AND uv.status = 'active'
        ");
        $voucher_check->execute([$user_id, $voucher_code]);
        $voucher = $voucher_check->fetch();
        
        if ($voucher) {
            // Check minimum spend
            if ($total_myr >= $voucher['min_spend']) {
                $voucher_discount_myr = $voucher['discount_amount'];
                $used_voucher_id = $voucher['user_voucher_id'];
            }
        }
    }
    
    // Apply points discount
    if ($use_points && $member) {
        // 1. Calculate the total AFTER voucher (the base for the 20% calculation)
        $current_total_myr = $total_myr - $voucher_discount_myr;
        
        // 2. Calculate the 20% limit based on this new total
        $limit_20_percent = $current_total_myr * 0.20;
        
        // 3. Get user's total available points value
        $user_points_value = floor($available_points / 100);
        
        // 4. Determine actual discount allowed
        $discount_amount_myr = min($user_points_value, $limit_20_percent);
        
        // 5. Ensure Stripe minimum charge (RM 2.00) logic still holds
        if (($current_total_myr - $discount_amount_myr) < 2) {
            $discount_amount_myr = $current_total_myr - 2;
        }
        
        if ($discount_amount_myr < 0) $discount_amount_myr = 0;

        $points_deducted = floor($discount_amount_myr * 100);
    }
    
    // Calculate final amount
    $total_discount_myr = $discount_amount_myr + $voucher_discount_myr;
    $discount_cents = $total_discount_myr * 100;
    $final_cents = $total_cents - $discount_cents;
    
    // Ensure minimum charge
    if ($final_cents < 200) {
        $final_cents = 200;
    }

    // Points Earned: RM 1 = 1 point (e.g., RM 1938 = 1938 points, RM 19.38 = 19.38 points, floored to 19)
    $final_myr = $final_cents / 100; // Convert cents to RM
    $points_earned = floor($final_myr); // RM 1938.50 gives 1938 points

    // Get selected address details if provided
    $prefill_address = null;
    if ($selected_address_id) {
        if ($selected_address_id == 0) {
            // Using profile address
            $prefill_address = [
                'name' => $user_info['username'] ?? 'User',
                'phone' => $user_info['phone'] ?? '',
                'address' => $user_info['address'] ?? ''
            ];
        } else {
            // Using saved address
            $addr_stmt = $_db->prepare("SELECT * FROM user_address WHERE id = ? AND user_id = ?");
            $addr_stmt->execute([$selected_address_id, $user_id]);
            $prefill_address = $addr_stmt->fetch();
        }
    }

    // Stripe Configuration
    $stripe_secret_key = STRIPE_SECRET_KEY; 
    \Stripe\Stripe::setApiKey($stripe_secret_key);

    // --- Auto-fill Phone Number Logic ---
    $stripe_customer_id = null;
    if (!empty($user_info['phone'])) {
        try {
            // Format phone to E.164 (e.g. 0123456789 -> +60123456789)
            $f_phone = preg_replace('/[^0-9]/', '', $user_info['phone']);
            if (substr($f_phone, 0, 1) === '0') {
                $f_phone = '+60' . substr($f_phone, 1);
            }

            // check existing customer
            $custs = \Stripe\Customer::all(['email' => $_SESSION['user']['email'], 'limit' => 1]);
            if (count($custs->data) > 0) {
                $stripe_customer_id = $custs->data[0]->id;
                // Update phone on Stripe side
                \Stripe\Customer::update($stripe_customer_id, [
                    'phone' => $f_phone, 
                    'name' => $user_info['username']
                ]);
            } else {
                // Create new customer
                $new_cust = \Stripe\Customer::create([
                    'email' => $_SESSION['user']['email'],
                    'phone' => $f_phone,
                    'name' => $user_info['username']
                ]);
                $stripe_customer_id = $new_cust->id;
            }
        } catch (Exception $e) {
            // If API fails, just ignore and fall back to email only
            error_log("Stripe Customer/Phone Error: " . $e->getMessage());
        }
    }

    try {
        $session_params = [
            "mode" => "payment",
            "locale" => "en",
            "ui_mode" => "embedded",
            "return_url" => "http://localhost:8000/order/return.php?session_id={CHECKOUT_SESSION_ID}",


        ];

        // Use Customer ID if available (pre-fills phone), otherwise just Email
        if ($stripe_customer_id) {
            $session_params['customer'] = $stripe_customer_id;
            $session_params['customer_update'] = [
                'address' => 'auto',
                'name' => 'auto'
            ];
        } else {
            $session_params['customer_email'] = $_SESSION['user']['email'];
        }

        // Merge remaining params
        $session_params += [
            
            "metadata" => [
                "user_id" => $user_id,
                "points_deducted" => $use_points ? $points_deducted : 0,
                "points_earned" => $points_earned,
                "voucher_id" => $used_voucher_id ? $used_voucher_id : "",
                "voucher_discount" => $voucher_discount_myr,
                "selected_address_id" => $selected_address_id ? $selected_address_id : ""
            ],
            
            "line_items" => [[
                "quantity" => 1,
                "price_data" => [ 
                    "currency" => $currency,
                    "unit_amount" => $final_cents,
                    "product_data" => [ 
                        "name" => "Order #" . time() . 
                            ($voucher_discount_myr > 0 ? " (Voucher -RM $voucher_discount_myr)" : "") .
                            ($use_points ? " (Points -RM $discount_amount_myr)" : "")
                    ]
                ]
            ]],

            // Shipping Options (address already collected in checkout page)
            // Note: Removed shipping_address_collection since we collect it on our checkout page
            'shipping_options' => [
                [
                    'shipping_rate_data' => [
                        'type' => 'fixed_amount',
                        'fixed_amount' => [
                            'amount' => 0,
                            'currency' => 'myr',
                        ],
                        'display_name' => 'Free shipping',
                        'delivery_estimate' => [
                            'minimum' => ['unit' => 'business_day', 'value' => 5],
                            'maximum' => ['unit' => 'business_day', 'value' => 7],
                        ],
                    ],
                ],
                [
                    'shipping_rate_data' => [
                        'type' => 'fixed_amount',
                        'fixed_amount' => [
                            'amount' => 1500, // RM 15.00
                            'currency' => 'myr',
                        ],
                        'display_name' => 'Express Shipping',
                        'delivery_estimate' => [
                            'minimum' => ['unit' => 'business_day', 'value' => 1],
                            'maximum' => ['unit' => 'business_day', 'value' => 2],
                        ],
                    ],
                ],
            ]
        ];
        
        // Note: Stripe Embedded Checkout doesn't support prefilling shipping address
        // The selected address will be stored and can be used for order processing
        
        $checkout_session = \Stripe\Checkout\Session::create($session_params);
        
        $clientSecret = $checkout_session->client_secret;

    } catch (Exception $e) {
        echo "<h2>Stripe API Error:</h2>";
        echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<pre>" . htmlspecialchars(print_r($session_params, true)) . "</pre>";
        die();
    }
    
    // Output Stripe UI
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Secure Payment</title>
        <script src="https://js.stripe.com/v3/"></script>
        <style>
            body { font-family: sans-serif; background-color: #f7fafc; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
            #checkout { width: 100%; max-width: 800px; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        </style>
    </head>
    <body>
        <div id="checkout"></div>
        <script>
            const stripe = Stripe("<?= htmlspecialchars(defined('STRIPE_PUBLISHABLE_KEY') ? STRIPE_PUBLISHABLE_KEY : '') ?>"); 
            async function initialize() {
                const checkout = await stripe.initEmbeddedCheckout({
                    clientSecret: "<?= $clientSecret ?>",
                });
                checkout.mount('#checkout');
            }
            initialize();
        </script>
    </body>
    </html>
    <?php
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Order</title>
    <link rel="stylesheet" href="../css/app.css">
</head>
<body>

    <?php include '../header.php'; ?>

    <link rel="stylesheet" href="../css/order.css">

    <div class="checkout-container">
        <div class="checkout-header">
            <h2>Order Summary</h2>
        </div>
        
        <div class="detail-row">
            <span>Items</span>
            <div style="text-align:right;">
                <div class="product-list">
                    <?= htmlspecialchars($display_product_name) ?>
                </div>
            </div>
        </div>
        
        <div class="detail-row">
            <span>Subtotal</span>
            <span>RM <?= number_format($total_myr, 2) ?></span>
        </div>

        <form method="post" id="paymentForm">
            <input type="hidden" name="action" value="pay">
            
            <div class="points-card" style="background-color: #f0f8ff; border-color: #6772e5;">
                <div class="points-header" style="color: #6772e5; cursor: pointer;" onclick="toggleAddressList()">
                    <i class="fas fa-map-marker-alt"></i> Select Shipping Address
                    <i id="addressToggleIcon" class="fas fa-chevron-down" style="margin-left: auto; font-size: 0.9em;"></i>
                </div>
                
                <?php if (!empty($saved_addresses)): ?>
                    <?php 
                    $default_address = null;
                    foreach ($saved_addresses as $addr) {
                        if ($addr['is_default']) {
                            $default_address = $addr;
                            break;
                        }
                    }
                    if (!$default_address) {
                        $default_address = $saved_addresses[0];
                    }
                    ?>
                    
                    <div id="defaultAddressDisplay" style="margin-top: 15px;">
                        <div class="address-card selected" style="cursor: default;">
                            <input type="radio" name="address_id" value="<?= $default_address['id'] ?>" checked style="display: none;">
                            <div style="width: 100%;">
                                <div class="address-name">
                                    <?= htmlspecialchars($default_address['name']) ?>
                                    <span class="address-badge">Default</span>
                                </div>
                                <div class="address-details">
                                    <?= htmlspecialchars($default_address['phone']) ?><br>
                                    <?= htmlspecialchars($default_address['address']) ?><br>
                                    <?php 
                                    $location_parts = array_filter([
                                        $default_address['city'] ?? '',
                                        $default_address['state'] ?? '',
                                        $default_address['postcode'] ?? ''
                                    ]);
                                    if (!empty($location_parts)) {
                                        echo htmlspecialchars(implode(', ', $location_parts));
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div id="allAddressesList" style="margin-top: 15px; display: none;">
                        <?php foreach ($saved_addresses as $addr): ?>
                            <label class="address-card" onclick="selectAddress(this)">
                                <input type="radio" name="address_id" value="<?= $addr['id'] ?>" <?= $addr['is_default'] ? 'checked' : '' ?>>
                                <div style="display: inline-block; width: calc(100% - 30px); vertical-align: top;">
                                    <div class="address-name">
                                        <?= htmlspecialchars($addr['name']) ?>
                                        <?php if ($addr['is_default']): ?>
                                            <span class="address-badge">Default</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="address-details">
                                        <?= htmlspecialchars($addr['phone']) ?><br>
                                        <?= htmlspecialchars($addr['address']) ?><br>
                                        <?php 
                                        $location_parts = array_filter([
                                            $addr['city'] ?? '',
                                            $addr['state'] ?? '',
                                            $addr['postcode'] ?? ''
                                        ]);
                                        if (!empty($location_parts)) {
                                            echo htmlspecialchars(implode(', ', $location_parts));
                                        }
                                        ?>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="margin-top: 15px; color: #777; font-size: 0.9em;">
                        You don't have any saved addresses.
                    </div>
                <?php endif; ?>
                
                <a href="../user/my_addresses.php" class="add-address-link" target="_blank">
                    <i class="fas fa-plus-circle"></i> Add New Address
                </a>
            </div>

            <?php if (!empty($available_vouchers)): ?>
                <div class="points-card" style="background-color: #fff9f0; border-color: #ff9800;">
                    <div class="points-header" style="color: #ff9800;">
                        <i class="fas fa-ticket-alt"></i> Apply Voucher
                    </div>
                    <div style="margin-top: 15px;">
                        <select name="voucher_code" id="voucherSelect" onchange="updateTotal()" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
                            <option value="">-- Select a voucher --</option>
                            <?php foreach ($available_vouchers as $v): ?>
                                <?php if ($total_myr >= $v['min_spend']): ?>
                                    <option value="<?= htmlspecialchars($v['code']) ?>" 
                                            data-discount="<?= $v['discount_amount'] ?>"
                                            data-min="<?= $v['min_spend'] ?>">
                                        <?= htmlspecialchars($v['code']) ?> - RM <?= number_format($v['discount_amount'], 2) ?> OFF 
                                        (Min: RM <?= number_format($v['min_spend'], 2) ?>)
                                    </option>
                                <?php else: ?>
                                    <option value="" disabled style="color: #999;">
                                        <?= htmlspecialchars($v['code']) ?> - Requires min RM <?= number_format($v['min_spend'], 2) ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <div id="voucherMessage" style="margin-top: 8px; font-size: 0.85em; color: #28a745; font-weight: 500;"></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($member): ?>
                <div class="points-card">
                    <div class="points-header">
                        <i class="fas fa-crown"></i> Membership Rewards
                    </div>
                    <div class="points-balance">
                        Available Points: <strong><?= number_format($available_points) ?></strong>
                    </div>
                    
                    <?php if ($max_discount_myr > 0): ?>
                        <div class="discount-option">
                            <label class="checkbox-label">
                                <input type="checkbox" name="use_points" id="usePoints" onchange="updateTotal()">
                                <span id="points-discount-text">
                                    Use <?= $max_discount_myr * 100 ?> points for <strong style="margin-left:5px;">RM <?= number_format($max_discount_myr, 2) ?> OFF</strong> (Max 20%)
                                </span>
                            </label>
                        </div>
                    <?php else: ?>
                        <div style="margin-top:10px; font-size:0.9em; color:#777;">
                            Minimum 100 points required to redeem discount.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

                <div class="detail-row total" style="align-items: flex-start;">
                    <span>Total to Pay</span>
                    <div id="displayTotal" style="text-align: right; display: flex; flex-direction: column; align-items: flex-end;">
                        RM <?= number_format($total_myr, 2) ?>
                    </div>
                </div>

                <?php if (empty($saved_addresses)): ?>
                    <div style="margin-top: 20px; padding: 15px; background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; border-radius: 5px; text-align: center;">
                        <i class="fas fa-exclamation-circle"></i> You have not set a shipping address and cannot make payment.
                    </div>
                    
                    <a href="../user/my_addresses.php" target="_blank" class="btn-pay" style="background-color: #28a745; text-align: center; text-decoration: none; display: block; margin-top: 10px;">
                        <i class="fas fa-plus-circle"></i> Add address now
                    </a>
                    
                    <div style="text-align: center; margin-top: 10px;">
                        <a href="javascript:location.reload();" style="color: #666; font-size: 0.9em; text-decoration: underline;">
                            Click here to refresh the page after adding.
                        </a>
                    </div>

                <?php else: ?>
                    <button type="submit" class="btn-pay">Proceed to Payment</button>
                <?php endif; ?>
        </form>
    </div>

    <script>
        window.checkoutData = {
            total: <?= json_encode($total_myr) ?>,
            orderId: null
        };
    </script>

    <script src="/js/order.js"></script>

    <?php include '../footer.php'; ?>
    
</body>
</html>