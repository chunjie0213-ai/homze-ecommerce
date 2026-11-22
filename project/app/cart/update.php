<?php
require '../base.php';

// Require user to be logged in
if (!current_user()) {
    redirect('/login.php');
}

// Only accept POST requests
if (!is_post()) {
    redirect('/cart/cart.php');
}

$user_id = $_SESSION['user']['id'];
$cart_id = post('cart_id');
$action = post('action');
$quantity = (int) post('quantity');

// Validate cart_id
if (!$cart_id) {
    temp('danger', 'Invalid cart item');
    redirect('/cart/cart.php');
}

// Get cart item and verify ownership
$stm = $_db->prepare('
    SELECT c.*, p.stock 
    FROM cart c 
    JOIN product p ON c.product_id = p.id 
    WHERE c.id = ? AND c.user_id = ?
');
$stm->execute([$cart_id, $user_id]);
$cart_item = $stm->fetch();

if (!$cart_item) {
    temp('danger', 'Cart item not found');
    redirect('/cart/cart.php');
}

// Determine new quantity based on action
if ($action === 'increase') {
    $new_quantity = $cart_item['quantity'] + 1;
} elseif ($action === 'decrease') {
    $new_quantity = $cart_item['quantity'] - 1;
} else {
    $new_quantity = $quantity;
}

// Validate quantity
if ($new_quantity < 1) {
    // Remove item if quantity is 0 or less
    $stm = $_db->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
    $stm->execute([$cart_id, $user_id]);
    temp('success', 'Item removed from cart');
} elseif ($new_quantity > $cart_item['stock']) {
    // Cap at maximum stock
    $stm = $_db->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
    $stm->execute([$cart_item['stock'], $cart_id]);
    temp('warning', 'Quantity updated to maximum available stock (' . $cart_item['stock'] . ')');
} else {
    // Update quantity
    $stm = $_db->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
    $stm->execute([$new_quantity, $cart_id]);
    temp('success', 'Cart updated');
}

    redirect('/cart/cart.php');
?>

