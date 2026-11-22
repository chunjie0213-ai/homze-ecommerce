<?php
require '../base.php';

// Require user to be logged in
if (!current_user()) {
    $_SESSION['redirect_after_login'] = '/cart/';
    temp('warning', 'Please login to view your cart');
    redirect('../login.php');
}

$user_id = $_SESSION['user']['id'];

// Fetch cart items with is_selected column
$stm = $_db->prepare('
    SELECT c.*, p.name, p.price, p.stock, 
           (SELECT filename FROM image WHERE product_id = p.id AND is_thumbnail = 1 LIMIT 1) as thumbnail
    FROM cart c
    JOIN product p ON c.product_id = p.id 
    WHERE c.user_id = ?
    ORDER BY c.id DESC 
');
$stm->execute([$user_id]);
$cart_items = $stm->fetchAll();

// Calculate totals for SELECTED items only
$subtotal = 0;
$selected_count = 0;
$total_items = count($cart_items);

// Check if ALL items are selected
$all_selected = ($total_items > 0);
foreach ($cart_items as $item) {
    if ($item['is_selected']) {
        $subtotal += $item['price'] * $item['quantity'];
        $selected_count++;
    } else {
        $all_selected = false;
    }
}

$shipping = 0;
$total = $subtotal + $shipping;

$_title = 'Shopping Cart';
include '../header.php';
?>

<link rel="stylesheet" href="../css/cart.css">

<div class="cart-container">
    <h1 class="cart-title">🛒 Shopping Cart</h1>
    
    <?php if (isset($_SESSION['temp'])): ?>
        <div class="alert alert-<?= $_SESSION['temp']['type'] ?>">
            <?= $_SESSION['temp']['message'] ?>
        </div>
        <?php unset($_SESSION['temp']); ?>
    <?php endif; ?>
    
    <?php if (empty($cart_items)): ?>
        <div class="empty-cart">
            <i class="fas fa-shopping-cart"></i>
            <h3>Your cart is empty</h3>
            <p>Looks like you haven't added any items yet.</p>
            <a href="/product/product_list.php" class="btn-continue-shopping">Browse Products</a>
        </div>
    <?php else: ?>
        <div class="cart-content">
            <div class="cart-items">
                <div class="cart-header">
                    <div class="header-checkbox">
                        <form method="post" action="/cart/toggle_selection.php">
                            <input type="hidden" name="action" value="<?= $all_selected ? 'deselect_all' : 'select_all' ?>">
                            <input type="checkbox" 
                                   class="master-checkbox"
                                   <?= $all_selected ? 'checked' : '' ?>
                                   onchange="this.form.submit()">
                        </form>
                    </div>
                    <span class="header-product">Product</span>
                    <span class="header-price">Price</span>
                    <span class="header-quantity">Quantity</span>
                    <span class="header-total">Total</span>
                    <span class="header-action"></span>
                </div>
                
                <?php foreach ($cart_items as $item): ?>
                    <?php 
                        $item_total = $item['price'] * $item['quantity'];
                        $thumbnail = !empty($item['thumbnail']) ? '/images/products/' . $item['thumbnail'] : '/assets/images/blank.png';
                        $stock_warning = $item['quantity'] > $item['stock'];
                    ?>
                    <div class="cart-item <?= $stock_warning ? 'stock-warning' : '' ?> <?= $item['is_selected'] ? 'selected' : '' ?>">
                        
                        <div class="item-checkbox">
                            <form method="post" action="/cart/toggle_selection.php">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="cart_id" value="<?= $item['id'] ?>">
                                <input type="checkbox" 
                                       class="cart-checkbox"
                                       <?= $item['is_selected'] ? 'checked' : '' ?>
                                       onchange="this.form.submit()">
                            </form>
                        </div>
                        
                        <div class="item-product">
                            <img src="<?= $thumbnail ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-image">
                            <div class="item-details">
                                <a href="/product/product_details.php?id=<?= $item['product_id'] ?>" class="item-name">
                                    <?= htmlspecialchars($item['name']) ?>
                                </a>
                                <?php if ($stock_warning): ?>
                                    <span class="stock-alert">⚠ Only <?= $item['stock'] ?> in stock</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="item-price">
                            RM <?= number_format($item['price'], 2) ?>
                        </div>
                        
                        <div class="item-quantity">
                            <form method="post" action="/cart/update.php" class="quantity-form" id="form-<?= $item['id'] ?>">
                                <input type="hidden" name="cart_id" value="<?= $item['id'] ?>">
                                <button type="submit" name="action" value="decrease" class="qty-btn" style="background-color: #dc3545; color: white;">−</button>
                                <input type="number" 
                                       name="quantity" 
                                       value="<?= $item['quantity'] ?>" 
                                       min="1" 
                                       max="<?= $item['stock'] ?>" 
                                       class="qty-input"
                                       data-cart-id="<?= $item['id'] ?>"
                                       data-original="<?= $item['quantity'] ?>"
                                       id="qty-<?= $item['id'] ?>">
                                <button type="submit" name="action" value="increase" class="qty-btn" style="background-color: #28a745; color: white;">+</button>
                            </form>
                        </div>
                        
                        <div class="item-total">
                            RM <?= number_format($item_total, 2) ?>
                        </div>
                        
                        <div class="item-action">
                            <form method="post" action="/cart/remove.php">
                                <input type="hidden" name="cart_id" value="<?= $item['id'] ?>">
                                <button type="submit" class="btn-remove" onclick="return confirm('Remove this item from cart?')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="cart-summary">
                <h3>Order Summary</h3>
                
                <div class="summary-row">
                    <span>Selected Items</span>
                    <span><?= $selected_count ?></span>
                </div>
                
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>RM <?= number_format($subtotal, 2) ?></span>
                </div>
                
                <div class="summary-row total">
                    <span>Total</span>
                    <span>RM <?= number_format($total, 2) ?></span>
                </div>
                
                <?php if ($selected_count > 0): ?>
                    <a href="/order/checkout.php" class="btn-checkout">
                        Proceed to Checkout (<?= $selected_count ?> items)
                    </a>
                <?php else: ?>
                    <button class="btn-checkout" disabled style="opacity: 0.5; cursor: not-allowed;">
                        Select items to checkout
                    </button>
                <?php endif; ?>
                
                <a href="/product/product_list.php" class="btn-continue">
                    <i class="fas fa-shopping-bag"></i> Continue Shopping
                </a>
                
                <form method="post" action="/cart/clear.php" class="clear-cart-form">
                    <button type="submit" class="btn-clear-cart" onclick="return confirm('Clear all items from cart?')">
                        Clear Cart
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="../js/cart.js"></script>

<?php include '../footer.php'; ?>