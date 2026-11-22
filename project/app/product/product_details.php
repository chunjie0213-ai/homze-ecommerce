<?php
require '../base.php';

$id = req('id');

if (!$id) {
    redirect('product_list.php');
}

// Fetch product details
$stm = $_db->prepare('SELECT * FROM product WHERE id = ?');
$stm->execute([$id]);
$product = $stm->fetch();

if (!$product) {
    temp('danger', 'Product not found');
    redirect('product_list.php');
}

// Get type and category details
$stm = $_db->prepare('SELECT t.*, c.name as category_name FROM type t LEFT JOIN category c ON t.category_id = c.id WHERE t.id = ?');
$stm->execute([$product['type_id']]);
$type = $stm->fetch();
$categoryName = $type['category_name'] ?? 'Unknown Category';

// Fetch product images
$stm = $_db->prepare('SELECT filename, is_thumbnail FROM image WHERE product_id = ? ORDER BY is_thumbnail DESC, id ASC');
$stm->execute([$id]);
$imageRecords = $stm->fetchAll();

$images = [];
foreach ($imageRecords as $img) {
    // Try two common paths to ensure image display
    $paths = [
        '../images/products/' . $img['filename'],
        '../images/' . $img['filename']
    ];
    
    foreach ($paths as $p) {
        if (file_exists($p)) {
            $images[] = $p;
            break; 
        }
    }
}

if (empty($images)) {
    $images[] = "../images/logo.png";
}

// ======================================
// CHECK IF PRODUCT IS IN USER'S WISHLIST
// ======================================
$in_wishlist = false;
if (current_user()) {
    $wishlist_check = $_db->prepare("
        SELECT wp.id 
        FROM wishlist w
        JOIN wishlist_product wp ON w.id = wp.wishlist_id
        WHERE w.user_id = ? AND wp.product_id = ?
    ");
    $wishlist_check->execute([current_user()['id'], $id]);
    $in_wishlist = $wishlist_check->fetch() ? true : false;
}

// ============================================
// FETCH RATINGS STATISTICS (Calculate Average)
// ============================================
$stat_stm = $_db->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM review WHERE product_id = ? AND status = 'active'");
$stat_stm->execute([$id]);
$stats = $stat_stm->fetch();
$avgRating = round($stats['avg_rating'] ?? 0, 1);
$totalReviews = $stats['total_reviews'];

// ==============================
// FETCH REVIEWS FOR THIS PRODUCT
// ==============================
$review_stm = $_db->prepare("
    SELECT r.*, u.username, u.avatar_path 
    FROM review r 
    JOIN user u ON r.user_id = u.id 
    WHERE r.product_id = ? AND r.status = 'active'
    ORDER BY r.created_at DESC
");
$review_stm->execute([$id]);
$reviews = $review_stm->fetchAll();

// ====================================================================
// Review submission removed - users can only review from my_reviews.php
// ====================================================================

$_title = htmlspecialchars($product['name']) . ' | Product Details';
include '../header.php';
?>

<link rel="stylesheet" href="../css/product.css">

<div class="details-container">
    <a href="product_list.php" class="back-btn">← Back to Products</a>

    <?php if (isset($_SESSION['temp'])): ?>
        <div class="message <?= $_SESSION['temp']['type'] ?>">
            <?= htmlspecialchars($_SESSION['temp']['message']) ?>
        </div>
        <?php unset($_SESSION['temp']); ?>
    <?php endif; ?>

    <div class="product-details">
        <div class="image-gallery">
            <img id="mainImage" src="<?= $images[0] ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="main-image">
            
            <?php if (count($images) > 1): ?>
            <div class="thumbnail-container">
                <?php foreach ($images as $index => $img): ?>
                    <img src="<?= $img ?>" 
                         alt="<?= htmlspecialchars($product['name']) ?> - Image <?= $index + 1 ?>" 
                         class="thumbnail <?= $index === 0 ? 'active' : '' ?>"
                         onclick="changeImage('<?= $img ?>', this)">
                <?php endforeach ?>
            </div>
            <?php endif ?>

            <div class="description-container">
                <h3>Product Description</h3>
                <div class="description-text">
                    <?= nl2br(htmlspecialchars($product['description'] ?? 'No description available.')) ?>
                </div>
            </div>
            </div>

        <div class="info-panel">
            <span class="badge-category"><?= htmlspecialchars($categoryName) ?></span>
            
            <h1><?= htmlspecialchars($product['name']) ?></h1>

            <div style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                <div class="star-display">
                    <?php 
                    for ($i = 1; $i <= 5; $i++) {
                        echo $i <= $avgRating ? '<span class="filled">★</span>' : '★';
                    }
                    ?>
                </div>
                <span style="color: #666; font-size: 0.95em;">
                    <?= $avgRating ?> / 5.0 (<?= $totalReviews ?> reviews)
                </span>
            </div>

            <div class="price-display">
                RM <?= number_format($product['price'], 2) ?>
            </div>

            <div class="info-group">
                <label>Category</label>
                <div class="value"><?= htmlspecialchars($categoryName) ?></div>
            </div>

            <div class="info-group">
                <label>Availability</label>
                <div class="value">
                    <?php if ($product['stock'] > 10): ?>
                        <span class="stock-info in-stock">✓ In Stock (<?= $product['stock'] ?> available)</span>
                    <?php elseif ($product['stock'] > 0): ?>
                        <span class="stock-info low-stock">⚠ Low Stock (<?= $product['stock'] ?> left)</span>
                    <?php else: ?>
                        <span class="stock-info out-of-stock">✗ Out of Stock</span>
                    <?php endif ?>
                </div>
            </div>

            <div class="cart-section">
                <?php if ($product['stock'] > 0): ?>
                    <!-- Add to Cart Form -->
                    <form method="post" action="../cart/add.php" style="margin-bottom: 10px;">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        
                        <div class="quantity-selector">
                            <label for="quantity">Quantity:</label>
                            <input type="number" 
                                name="quantity" 
                                id="quantity" 
                                value="1" 
                                min="1" 
                                max="<?= $product['stock'] ?>">
                        </div>
                        
                        <button type="submit" class="add-to-cart-btn">
                            🛒 Add to Cart
                        </button>
                    </form>
                    
                    <!-- Buy Now Form -->
                    <form method="post" action="../cart/buy_now.php">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <button type="submit" class="buy-now-btn">
                            ⚡ Buy Now
                        </button>
                    </form>
                <?php else: ?>
                    <button type="button" class="add-to-cart-btn" disabled>
                        Out of Stock
                    </button>
                <?php endif; ?>
            </div>

            <div class="text-link-container">
                <?php if (isset($_SESSION['user'])): ?>
                    <button class="wishlist-btn-inline" 
                            data-product-id="<?= $product['id'] ?>" 
                            style="background: none; border: none; cursor: pointer; padding: 0; font-size: 1em; <?= $in_wishlist ? 'color: #dc3545;' : 'color: #007bff;' ?>">
                        
                        <i class="<?= $in_wishlist ? 'fas' : 'far' ?> fa-heart" 
                        style="<?= $in_wishlist ? 'color: #dc3545;' : '' ?>"></i> 
                        
                        <span class="wishlist-text">
                            <?= $in_wishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>
                        </span>

                    </button>
                <?php else: ?>
                    <a href="../login.php" class="simple-text-link">
                        <i class="far fa-heart"></i> Add to Wishlist
                    </a>
                <?php endif; ?>

                <button type="button" class="btn-chat-product" onclick="startProductChat('<?= htmlspecialchars($product['name']) ?>')">
                    <i class="fas fa-comments"></i> Chat Now
                </button>
            </div>
            
            <hr style="margin: 35px 0; border: 0; border-top: 1px solid #eee;">
        </div>
    </div>

    <div class="reviews-section">
        <h2>📝 Customer Reviews (<?= count($reviews) ?>)</h2>
        
        <div class="review-form" style="background-color: #f8f9fa; border-left: 4px solid #17a2b8;">
            <h3 style="color: #17a2b8;">💬 Have a Question?</h3>
            <p style="color: #666; margin-bottom: 20px;">Ask us anything about this product</p>
            <a href="../user/enquiry.php?product_id=<?= htmlspecialchars($product['id']) ?>" 
               class="btn-primary" 
               style="display: inline-block; padding: 12px 30px; background-color: #17a2b8; color: white; text-decoration: none; border-radius: 5px; font-weight: 600;">
                <i class="fas fa-envelope"></i> Send Enquiry
            </a>
        </div>
        
        <?php if (current_user()): ?>
            <?php
            // Check if user has purchased this product
            $user_id = $_SESSION['user']['id'];
            $purchase_check = $_db->prepare("
                SELECT COUNT(*) 
                FROM order_products op
                JOIN orders o ON op.order_id = o.id
                WHERE o.user_id = ? AND op.product_id = ? AND o.status = 'completed'
            ");
            $purchase_check->execute([$user_id, $id]);
            $has_purchased = $purchase_check->fetchColumn() > 0;
            
            // Check if user already reviewed this product
            $review_check = $_db->prepare("SELECT id FROM review WHERE user_id = ? AND product_id = ?");
            $review_check->execute([$user_id, $id]);
            $has_reviewed = $review_check->fetchColumn() > 0;
            ?>
            
            <?php if ($has_purchased && !$has_reviewed): ?>
                <div class="review-form" style="background-color: #e7f3ff; border-left: 4px solid #007bff;">
                    <h3 style="color: #0056b3;">✍️ Want to Write a Review?</h3>
                    <p style="color: #333; margin-bottom: 15px;">
                        You can write reviews for products you've purchased in your <strong>My Reviews</strong> page.
                    </p>
                    <a href="../user/my_reviews.php?filter=pending&product_id=<?= htmlspecialchars($id) ?>" 
                       class="btn-primary" 
                       style="display: inline-block; padding: 12px 30px; background-color: #007bff; color: white; text-decoration: none; border-radius: 5px; font-weight: 600;">
                        <i class="fas fa-star"></i> Go to My Reviews
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="reviews-list">
            <?php if (count($reviews) > 0): ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="review-item" id="review-<?= $review['id'] ?>">
                        <div class="review-header">
                            <?php 
                                // Avatar path in DB is relative to app/user/ (e.g. "uploads/xyz.jpg")
                                $avatarDB = $review['avatar_path'];
                                $avatarRelPath = '../user/' . ltrim($avatarDB, '/');
                                
                                $avatar = !empty($avatarDB) && file_exists($avatarRelPath) 
                                    ? $avatarRelPath 
                                    : '../image/defaultAvatar.jpg';
                                
                                $is_own_review = current_user() && current_user()['id'] == $review['user_id'];
                            ?>
                            <img src="<?= htmlspecialchars($avatar) ?>" alt="User Avatar" class="review-avatar">
                            <div class="review-user-info">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div class="review-username"><?= htmlspecialchars($review['username']) ?></div>
                                    
                                    <div class="star-display" style="font-size: 0.9em;">
                                        <?php 
                                        $r_rating = $review['rating'] ?? 0;
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo $i <= $r_rating ? '<span class="filled">★</span>' : '★';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="review-date"><?= date('F d, Y', strtotime($review['created_at'])) ?></div>
                            </div>
                        </div>
                        <div class="review-comment" id="comment-text-<?= $review['id'] ?>">
                            <?= nl2br(htmlspecialchars($review['comment'])) ?>
                        </div>
                        
                        <?php if ($is_own_review): ?>
                            <div class="review-actions" style="margin-top: 15px; padding-top: 10px; border-top: 1px solid #eee;">
                                <a href="../user/my_reviews.php?filter=reviewed&edit=<?= $review['id'] ?>" 
                                   style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; background-color: #ffc107; color: #333; text-decoration: none; border-radius: 5px; font-weight: 600; font-size: 0.9em;">
                                    <i class="fas fa-edit"></i> Edit Review
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-reviews">
                    💬 No reviews yet. Be the first to review this product!
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="../js/product.js"></script>
<script src="../js/wishlist.js"></script>

<?php include '../footer.php'; ?>