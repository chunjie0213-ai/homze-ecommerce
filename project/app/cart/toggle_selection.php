<?php
require '../base.php';

// Require login
if (!current_user()) {
    redirect('/login.php');
}

// Only accept POST
if (!is_post()) {
    redirect('/cart/cart.php');
}

$user_id = $_SESSION['user']['id'];
$action = post('action'); // 'toggle', 'select_all', 'deselect_all'
$cart_id = post('cart_id'); // Only for 'toggle'

try {
    if ($action === 'toggle') {
        // Toggle single item
        if (!$cart_id) {
            temp('danger', 'Invalid cart item');
    redirect('/cart/cart.php');
        }
        
        // Verify ownership
        $stm = $_db->prepare('SELECT * FROM cart WHERE id = ? AND user_id = ?');
        $stm->execute([$cart_id, $user_id]);
        $cart_item = $stm->fetch();
        
        if (!$cart_item) {
            temp('danger', 'Cart item not found');
    redirect('/cart/cart.php');
        }
        
        // Toggle selection
        $new_status = $cart_item['is_selected'] ? 0 : 1;
        $stm = $_db->prepare('UPDATE cart SET is_selected = ? WHERE id = ?');
        $stm->execute([$new_status, $cart_id]);
        
    } elseif ($action === 'select_all') {
        // Select all items
        $stm = $_db->prepare('UPDATE cart SET is_selected = 1 WHERE user_id = ?');
        $stm->execute([$user_id]);
        temp('success', 'All items selected');
        
    } elseif ($action === 'deselect_all') {
        // Deselect all items
        $stm = $_db->prepare('UPDATE cart SET is_selected = 0 WHERE user_id = ?');
        $stm->execute([$user_id]);
        temp('success', 'All items deselected');
    }
    
    redirect('/cart/cart.php');
    
} catch (Exception $e) {
    temp('danger', 'An error occurred');
    redirect('/cart/cart.php');
}
?>

