<?php
require '../base.php';

if (!current_user()) {
    $_SESSION['redirect_after_login'] = $_SERVER['HTTP_REFERER'] ?? '../product_list.php';
    temp('warning', 'Please login to add items to cart');
    redirect('../login.php');
}

if (!is_post()) {
    redirect('../product_list.php');
}

$user_id = $_SESSION['user']['id'];
$product_id = post('product_id');
$quantity = (int) post('quantity', 1);

$redirect_to = $_SERVER['HTTP_REFERER'] ?? '../product_list.php';

if (!$product_id) {
    temp('danger', 'Invalid product');
    redirect($redirect_to);
}

if ($quantity < 1) {
    $quantity = 1;
}

$stm = $_db->prepare('SELECT * FROM product WHERE id = ?');
$stm->execute([$product_id]);
$product = $stm->fetch();

if (!$product) {
    temp('danger', 'Product not found');
    redirect($redirect_to);
}

$current_stock = $product['stock'] ?? 0;

if ($current_stock < $quantity) {
    temp('danger', 'Not enough stock available. Only ' . $current_stock . ' left.');
    redirect($redirect_to);
}

$stm = $_db->prepare('SELECT * FROM cart WHERE user_id = ? AND product_id = ?');
$stm->execute([$user_id, $product_id]);
$cart_item = $stm->fetch();

if (isset($_POST['redirect_to'])) {
    $redirect_to = $_POST['redirect_to'];
}

if ($cart_item) {
    $new_quantity = $cart_item['quantity'] + $quantity;
    
    if ($new_quantity > $current_stock) {
        $new_quantity = $current_stock;
        temp('warning', 'Cart updated to maximum available stock (' . $current_stock . ')');
    } else {
        temp('success', '✅ Cart updated! Product quantity increased to ' . $new_quantity);
    }
    
    // 🔥 NEW: Don't change is_selected status when updating quantity
    $stm = $_db->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
    $stm->execute([$new_quantity, $cart_item['id']]);
    
    redirect($redirect_to);
} else {
    // 🔥 NEW: Add with is_selected = 0 (user must manually select)
    $stm = $_db->prepare('INSERT INTO cart (user_id, product_id, quantity, is_selected) VALUES (?, ?, ?, 0)');
    $stm->execute([$user_id, $product_id, $quantity]);
    
    $stm = $_db->prepare('SELECT COUNT(*) as count FROM cart WHERE user_id = ?');
    $stm->execute([$user_id]);
    $cart_count = $stm->fetch()['count'];
    
    temp('success', '✅ Product added to cart! You have ' . $cart_count . ' item(s) in your cart.');
    
    redirect($redirect_to);
}
?>
