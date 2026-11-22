<?php
require '../base.php';

// Require login
if (!current_user()) {
    $_SESSION['redirect_after_login'] = $_SERVER['HTTP_REFERER'] ?? '../product_list.php';
    temp('warning', 'Please login to buy products');
    redirect('../login.php');
}

// Only accept POST
if (!is_post()) {
    redirect('../product_list.php');
}

$user_id = $_SESSION['user']['id'];
$product_id = post('product_id');

if (!$product_id) {
    temp('danger', 'Invalid product');
    redirect('../product_list.php');
}

// Verify product exists and has stock
$stm = $_db->prepare('SELECT * FROM product WHERE id = ?');
$stm->execute([$product_id]);
$product = $stm->fetch();

if (!$product) {
    temp('danger', 'Product not found');
    redirect('../product_list.php');
}

if ($product['stock'] < 1) {
    temp('danger', 'Product is out of stock');
    redirect("../product_details.php?id=$product_id");
}

try {
    $_db->beginTransaction();
    
    // Step 1: Deselect ALL existing cart items for this user
    $stm = $_db->prepare('UPDATE cart SET is_selected = 0 WHERE user_id = ?');
    $stm->execute([$user_id]);
    
    // Step 2: Check if product already in cart
    $stm = $_db->prepare('SELECT * FROM cart WHERE user_id = ? AND product_id = ?');
    $stm->execute([$user_id, $product_id]);
    $existing_item = $stm->fetch();
    
    if ($existing_item) {
        // Product exists - Update to quantity = 1 and select it
        $stm = $_db->prepare('UPDATE cart SET quantity = 1, is_selected = 1 WHERE id = ?');
        $stm->execute([$existing_item['id']]);
        
        temp('success', '🛒 Ready to checkout! Product selected in cart.');
    } else {
        // Product doesn't exist - Add it with quantity = 1 and selected
        $stm = $_db->prepare('INSERT INTO cart (user_id, product_id, quantity, is_selected) VALUES (?, ?, 1, 1)');
        $stm->execute([$user_id, $product_id]);
        
        temp('success', '🛒 Product added and ready for checkout!');
    }
    
    $_db->commit();
    
    // Redirect to cart page
    redirect('/cart/cart.php');
    
} catch (Exception $e) {
    $_db->rollBack();
    temp('danger', 'An error occurred. Please try again.');
    redirect("../product_details.php?id=$product_id");
}
?>

