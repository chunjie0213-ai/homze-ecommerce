<?php
require '../base.php';

header('Content-Type: application/json');

$action = req('action') ?? 'add';

// Handle count action 
if ($action === 'count') {
    if (current_user()) {
        $user_id = $_SESSION['user']['id'];
        $stm = $_db->prepare("
            SELECT COUNT(*) 
            FROM wishlist w 
            JOIN wishlist_product wp ON w.id = wp.wishlist_id 
            WHERE w.user_id = ?
        ");
        $stm->execute([$user_id]);
        $count = $stm->fetchColumn();
        echo json_encode(['success' => true, 'count' => $count]);
    } else {
        echo json_encode(['success' => true, 'count' => 0]);
    }
    exit;
}

// Handle check action 
if ($action === 'check') {
    $product_ids_str = req('product_ids');
    $product_ids = explode(',', $product_ids_str);
    
    if (current_user() && !empty($product_ids)) {
        $user_id = $_SESSION['user']['id'];
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        $stm = $_db->prepare("
            SELECT DISTINCT wp.product_id
            FROM wishlist w 
            JOIN wishlist_product wp ON w.id = wp.wishlist_id 
            WHERE w.user_id = ? AND wp.product_id IN ($placeholders)
        ");
        $stm->execute(array_merge([$user_id], $product_ids));
        $items = $stm->fetchAll(PDO::FETCH_COLUMN);
        echo json_encode(['success' => true, 'items' => $items]);
    } else {
        echo json_encode(['success' => true, 'items' => []]);
    }
    exit;
}

// Check login for add/remove/toggle actions
if (!current_user()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to use wishlist']);
    exit;
}

$user_id = $_SESSION['user']['id'];
$product_id = req('product_id');

if (!$product_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Product ID is required']);
    exit;
}

// Get or create user's Wishlist
$stm = $_db->prepare("SELECT id FROM wishlist WHERE user_id = ? LIMIT 1");
$stm->execute([$user_id]);
$wishlist = $stm->fetch();

if (!$wishlist) {
    // Create default wishlist if it doesn't exist
    $stm = $_db->prepare("INSERT INTO wishlist (user_id, name, created_at) VALUES (?, 'My Wishlist', NOW())");
    $stm->execute([$user_id]);
    $wishlist_id = $_db->lastInsertId();
} else {
    $wishlist_id = $wishlist['id'];
}

// Check if product is in wishlist
$stm = $_db->prepare("SELECT id FROM wishlist_product WHERE wishlist_id = ? AND product_id = ?");
$stm->execute([$wishlist_id, $product_id]);
$exists = $stm->fetch();

if ($action === 'remove' || ($action === 'toggle' && $exists)) {
    // Remove from wishlist
    $stm = $_db->prepare("DELETE FROM wishlist_product WHERE wishlist_id = ? AND product_id = ?");
    $stm->execute([$wishlist_id, $product_id]);
    echo json_encode(['success' => true, 'message' => 'Product removed from wishlist', 'action' => 'removed']);
} else {
    // Add to wishlist
    if (!$exists) {
        $stm = $_db->prepare("INSERT INTO wishlist_product (wishlist_id, product_id, added_at) VALUES (?, ?, NOW())");
        $stm->execute([$wishlist_id, $product_id]);
    }
    echo json_encode(['success' => true, 'message' => 'Product added to wishlist', 'action' => 'added']);
}
?>