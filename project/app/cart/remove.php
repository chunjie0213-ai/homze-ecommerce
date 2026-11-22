<?php
require '../base.php';

if (!current_user()) {
    redirect('/cart/cart.php');
}

if (!is_post()) {
    redirect('/cart/cart.php');
}

$user_id = $_SESSION['user']['id'];
$cart_id = post('cart_id');

if (!$cart_id) {
    temp('danger', 'Invalid request');
    redirect('/cart/cart.php');
}

// Delete the cart item (ensure it belongs to current user)
$stm = $_db->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
$stm->execute([$cart_id, $user_id]);

if ($stm->rowCount() > 0) {
    temp('success', 'Item removed from cart');
} else {
    temp('danger', 'Item not found');
}

    redirect('/cart/cart.php');
?>
