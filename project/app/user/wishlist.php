<?php
require '../base.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    temp('warning', 'Please login to view your wishlist.');
    redirect('../login.php');
}

$user_id = $_SESSION['user']['id'];

// Get or create wishlist
$stmt = $_db->prepare("SELECT id FROM wishlist WHERE user_id = ? LIMIT 1");
$stmt->execute([$user_id]);
$wishlist = $stmt->fetch();

if (!$wishlist) {
    // Create default wishlist
    $stmt = $_db->prepare("INSERT INTO wishlist (user_id, name, created_at) VALUES (?, 'My Wishlist', NOW())");
    $stmt->execute([$user_id]);
    $wishlist_id = $_db->lastInsertId();
} else {
    $wishlist_id = $wishlist['id'];
}

// Fetch wishlist products
$stmt = $_db->prepare("
    SELECT 
        wp.id as wishlist_product_id,
        wp.product_id,
        wp.added_at,
        p.name,
        p.description,
        p.price,
        p.stock,
        (SELECT filename FROM image WHERE product_id = p.id AND is_thumbnail = 1 LIMIT 1) as product_image
    FROM wishlist_product wp
    JOIN product p ON wp.product_id = p.id
    WHERE wp.wishlist_id = ?
    ORDER BY wp.added_at DESC
");
$stmt->execute([$wishlist_id]);
$items = $stmt->fetchAll();

$_title = 'My Wishlist';
include '../header.php';
?>

<div class="wishlist-container">
    <div class="wishlist-header">
        <h1><i class="fas fa-heart"></i> My Wishlist</h1>
        <p class="wishlist-count"><?= count($items) ?> item(s) in your wishlist</p>
    </div>

    <?php if (empty($items)): ?>
        <div class="empty-wishlist">
            <i class="fas fa-heart-broken"></i>
            <h2>Your wishlist is empty</h2>
            
            <p>Start adding products you love!</p>
            
            <a href="../product/product_list.php" class="btn-wl-continue">
                <i class="fas fa-shopping-bag"></i> Browse Products
            </a>
        </div>
    <?php else: ?>
        <div class="wishlist-grid">
            <?php foreach ($items as $item): ?>
                <div class="wishlist-item">
                    <?php if (!empty($item['product_image'])): ?>
                        <img src="../images/products/<?= htmlspecialchars($item['product_image']) ?>" 
                             alt="<?= htmlspecialchars($item['name']) ?>" 
                             class="wishlist-item-image"
                             onerror="this.src='../images/logo.png'">
                    <?php else: ?>
                        <img src="../images/logo.png" alt="No image" class="wishlist-item-image">
                    <?php endif; ?>
                    
                    <div class="wishlist-item-info">
                        <div class="wishlist-item-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="wishlist-item-price">RM <?= number_format($item['price'], 2) ?></div>
                        
                        <div class="wishlist-item-stock">
                            <?php if ($item['stock'] > 0): ?>
                                <span class="in-stock"><i class="fas fa-check-circle"></i> In Stock</span>
                            <?php else: ?>
                                <span class="out-of-stock"><i class="fas fa-times-circle"></i> Out of Stock</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="wishlist-actions">
                            <a href="../product/product_details.php?id=<?= $item['product_id'] ?>" class="btn-wl-view">
                                <i class="fas fa-eye"></i> View
                            </a>
                            
                            <?php if ($item['stock'] > 0): ?>
                                <form method="post" action="../cart/add.php" style="flex: 1;">
                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <input type="hidden" name="redirect_to" value="<?= $_SERVER['PHP_SELF'] ?>">
                                    <button type="submit" class="btn-wl-add-cart">
                                        <i class="fas fa-cart-plus"></i> Add
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <button type="button" class="btn-wl-remove wishlist-remove-btn" data-product-id="<?= $item['product_id'] ?>">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="../js/user_wishlist.js"></script>

<?php include '../footer.php'; ?>