<?php
require '../base.php';

if (!current_user()) {
    redirect('/cart/cart.php');
}

if (!is_post()) {
    redirect('/cart/cart.php');
}

$user_id = $_SESSION['user']['id'];

$stm = $_db->prepare('DELETE FROM cart WHERE user_id = ?');
$stm->execute([$user_id]);

temp('success', '🗑️ Cart cleared successfully!');

redirect('/cart/cart.php');
?>

