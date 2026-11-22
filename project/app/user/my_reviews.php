<?php
require '../base.php';

// Require login
if (!current_user()) {
    $_SESSION['redirect_after_login'] = '/user/my_reviews.php';
    temp('warning', 'Please login to review your purchases');
    redirect('../login.php');
}

$user_id = $_SESSION['user']['id'];

// Check if coming from product_details.php with a specific product_id
$highlight_product_id = null;
if (isset($_GET['product_id']) && !empty($_GET['product_id'])) {
    $check_product_id = trim($_GET['product_id']);
    
    // Verify user has purchased this product and hasn't reviewed it yet
    $verify_stmt = $_db->prepare("
        SELECT COUNT(*) FROM order_products op
        JOIN orders o ON op.order_id = o.id
        WHERE o.user_id = ? AND op.product_id = ? AND o.status = 'Received'
    ");
    $verify_stmt->execute([$user_id, $check_product_id]);
    $has_purchased = $verify_stmt->fetchColumn() > 0;
    
    if (!$has_purchased) {
        temp('warning', 'You need to purchase this product before you can review it.');
        redirect('../product/product_details.php?id=' . urlencode($check_product_id));
    }
    
    // Check if already reviewed
    $review_check = $_db->prepare("SELECT id FROM review WHERE user_id = ? AND product_id = ?");
    $review_check->execute([$user_id, $check_product_id]);
    if ($review_check->fetch()) {
        temp('info', 'You have already reviewed this product.');
        redirect('my_reviews.php?filter=reviewed');
    }
    
    $highlight_product_id = $check_product_id;
}

// Handle new review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_review') {
    $product_id = trim($_POST['product_id']);
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);
    
    if ($rating >= 1 && $rating <= 5 && !empty($comment) && !empty($product_id)) {
        // Check if user has purchased this product
        $check_stmt = $_db->prepare("
            SELECT COUNT(*) FROM order_products op
            JOIN orders o ON op.order_id = o.id
            WHERE o.user_id = ? AND op.product_id = ? AND o.status = 'Received'
        ");
        $check_stmt->execute([$user_id, $product_id]);
        
        if ($check_stmt->fetchColumn() > 0) {
            // Check if review already exists
            $exist_stmt = $_db->prepare("SELECT id FROM review WHERE user_id = ? AND product_id = ?");
            $exist_stmt->execute([$user_id, $product_id]);
            
            if (!$exist_stmt->fetch()) {
                $insert_stmt = $_db->prepare("INSERT INTO review (user_id, product_id, rating, comment, created_at) VALUES (?, ?, ?, ?, NOW())");
                $insert_stmt->execute([$user_id, $product_id, $rating, $comment]);
                
                temp('success', 'Review submitted successfully!');
            } else {
                temp('error', 'You have already reviewed this product.');
            }
        } else {
            temp('error', 'You can only review products you have purchased.');
        }
    } else {
        temp('error', 'Please provide a valid rating (1-5 stars) and comment.');
    }
    
    redirect('my_reviews.php?filter=pending');
}

// Handle review update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_review') {
    $review_id = (int)$_POST['review_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);
    
    if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
        $update_stmt = $_db->prepare("UPDATE review SET rating = ?, comment = ? WHERE id = ? AND user_id = ?");
        $update_stmt->execute([$rating, $comment, $review_id, $user_id]);
        
        if ($update_stmt->rowCount() > 0) {
            temp('success', 'Review updated successfully!');
        } else {
            temp('error', 'Failed to update review.');
        }
    } else {
        temp('error', 'Please provide a valid rating and comment.');
    }
    
    redirect('my_reviews.php?filter=reviewed');
}

// Get filter from URL
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$edit_review_id = isset($_GET['edit']) ? (int)$_GET['edit'] : null;

// Get all products user has purchased (from received orders)
// FIX: Changed p.file_path to a subquery on the image table
$sql = "
    SELECT 
        op.product_id,
        p.name as product_name,
        p.price,
        (SELECT file_path FROM image WHERE product_id = p.id LIMIT 1) as image_path,
        MAX(o.created_at) as purchase_date,
        (SELECT r.id FROM review r WHERE r.user_id = ? AND r.product_id = op.product_id LIMIT 1) as review_id,
        (SELECT r.rating FROM review r WHERE r.user_id = ? AND r.product_id = op.product_id LIMIT 1) as user_rating,
        (SELECT r.comment FROM review r WHERE r.user_id = ? AND r.product_id = op.product_id LIMIT 1) as user_comment
    FROM order_products op
    JOIN orders o ON op.order_id = o.id
    JOIN product p ON op.product_id = p.id
    WHERE o.user_id = ? AND o.status = 'Received'
    GROUP BY op.product_id, p.name, p.price
    ORDER BY purchase_date DESC
";

$stmt = $_db->prepare($sql);
$stmt->execute([$user_id, $user_id, $user_id, $user_id]);
$all_products = $stmt->fetchAll();

// Filter products based on selection
if ($filter === 'pending') {
    $purchased_products = array_filter($all_products, fn($p) => empty($p['review_id']));
} elseif ($filter === 'reviewed') {
    $purchased_products = array_filter($all_products, fn($p) => !empty($p['review_id']));
} else {
    $purchased_products = $all_products;
}

// Count products by status
$pending_count = count(array_filter($all_products, fn($p) => empty($p['review_id'])));
$reviewed_count = count(array_filter($all_products, fn($p) => !empty($p['review_id'])));

$_title = 'My Reviews';
include '../header.php';
?>

<script src="../js/user_reviews.js"></script>
<?php if ($highlight_product_id): ?>
    
<script>
    document.addEventListener('DOMContentLoaded', function() {
        highlightProduct('<?= $highlight_product_id ?>');
    });
</script>
<?php endif; ?>

<div class="reviews-container">
    <h1 class="reviews-header-title">
        <i class="fas fa-star" style="color: #ffc107;"></i> My Reviews
    </h1>
    <p class="reviews-header-desc">Review products you've purchased</p>

    <div class="filter-tabs">
        <a href="/user/my_reviews.php" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">
            All Products <span class="count"><?= count($all_products) ?></span>
        </a>
        <a href="/user/my_reviews.php?filter=pending" class="filter-tab <?= $filter === 'pending' ? 'active' : '' ?>">
            To Review <span class="count"><?= $pending_count ?></span>
        </a>
        <a href="/user/my_reviews.php?filter=reviewed" class="filter-tab <?= $filter === 'reviewed' ? 'active' : '' ?>">
            My Reviews <span class="count"><?= $reviewed_count ?></span>
        </a>
    </div>

    <?php if (empty($purchased_products)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-bag"></i>
            <h3>
                <?php if ($filter === 'pending'): ?>
                    All Caught Up!
                <?php elseif ($filter === 'reviewed'): ?>
                    No Reviews Yet
                <?php else: ?>
                    No Purchases Yet
                <?php endif; ?>
            </h3>
            <p>
                <?php if ($filter === 'pending'): ?>
                    You've reviewed all your purchased products. Great job!

                <?php elseif ($filter === 'reviewed'): ?>
                    You haven't written any reviews yet. Purchase products and share your experience!
                    
                <?php else: ?>
                    You haven't purchased any products yet. Once you complete an order, you can review your items here.

                <?php endif; ?>

            </p>
            <?php if ($filter !== 'all'): ?>
                <a href="/user/my_reviews.php" class="btn-empty-state">
                    View All Products
                </a>

            <?php else: ?>
                <a href="../product/product_list.php" class="btn-empty-state">
                    Start Shopping
                </a>

            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="review-products-grid">
            <?php foreach ($purchased_products as $product): ?>
                <?php
                    $has_reviewed = !empty($product['review_id']);
                    $fileName = basename($product['image_path']); 
                    $image_path = $product['image_path'] ? '../images/products/' . $fileName : '../image/blank.png';
                ?>
                <div class="review-product-card">
                    <img src="<?= htmlspecialchars($image_path) ?>" alt="<?= htmlspecialchars($product['product_name']) ?>" class="review-product-image">
                    
                    <div class="review-product-name"><?= htmlspecialchars($product['product_name']) ?></div>
                    
                    <div class="review-product-info">
                        <div>Price: RM <?= number_format($product['price'], 2) ?></div>
                        <div>Purchased: <?= date('M d, Y', strtotime($product['purchase_date'])) ?></div>
                    </div>
                    
                    <?php if ($has_reviewed): ?>
                        <span class="review-status reviewed">
                            <i class="fas fa-check-circle"></i> Reviewed
                        </span>
                        
                        <div class="user-review-display">
                            <div class="user-review-stars">
                                <?php 
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $product['user_rating'] ? '★' : '☆';
                                }
                                ?>
                            </div>
                            <div><?= nl2br(htmlspecialchars($product['user_comment'])) ?></div>
                        </div>
                        
                        <div class="review-actions">
                            <button type="button" onclick="toggleEditForm('<?= $product['review_id'] ?>')" class="btn-review btn-edit-review" id="edit-btn-<?= $product['review_id'] ?>">
                                <i class="fas fa-edit"></i> Edit Review
                            </button>
                            <a href="../product/product_details.php?id=<?= htmlspecialchars($product['product_id']) ?>" class="btn-review btn-view-product">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </div>
                        
                        <div id="edit-form-<?= $product['review_id'] ?>" class="review-form-container" style="display: <?= $edit_review_id == $product['review_id'] ? 'block' : 'none' ?>;">
                            <h4 class="review-form-title">Edit Your Review</h4>
                            <form method="post">
                                <input type="hidden" name="action" value="update_review">
                                <input type="hidden" name="review_id" value="<?= $product['review_id'] ?>">
                                
                                <div class="form-group-review">
                                    <label class="form-label-review">Rating:</label>
                                    <div class="star-rating-input">
                                        <?php for($i=5; $i>=1; $i--): ?>
                                            <input type="radio" id="star-<?=$i?>-<?=$product['review_id']?>" name="rating" value="<?=$i?>" <?= $product['user_rating'] == $i ? 'checked' : '' ?> required>
                                            <label for="star-<?=$i?>-<?=$product['review_id']?>" title="<?=$i?> stars">★</label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                
                                <div class="form-group-review">
                                    <label class="form-label-review">Your Review:</label>
                                    <textarea name="comment" rows="5" class="review-textarea" required><?= htmlspecialchars($product['user_comment']) ?></textarea>
                                </div>
                                
                                <div class="form-actions-review">
                                    <button type="submit" class="btn-save-review">
                                        <i class="fas fa-save"></i> Save Changes
                                    </button>
                                    
                                    <button type="button" onclick="toggleEditForm('<?= $product['review_id'] ?>')" class="btn-cancel-review">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php else: ?>
                        
                        <span class="review-status pending">
                            <i class="fas fa-clock"></i> Not Reviewed
                        </span>
                        
                        <div class="review-actions">
                            <button type="button" onclick="toggleWriteForm('<?= $product['product_id'] ?>')" class="btn-review btn-write-review" id="write-btn-<?= $product['product_id'] ?>">
                                <i class="fas fa-star"></i> Write Review
                            </button>
                            
                            <a href="../product/product_details.php?id=<?= htmlspecialchars($product['product_id']) ?>" class="btn-review btn-view-product">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </div>
                        
                        <div id="write-form-<?= $product['product_id'] ?>" class="review-form-container">
                            <h4 class="review-form-title" style="color: #333;">Write Your Review</h4>
                            <form method="post">
                                <input type="hidden" name="action" value="create_review">
                                <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                
                                <div class="form-group-review">
                                    <label class="form-label-review">Rating *</label>
                                    <div class="rate">
                                        <input type="radio" id="star5-new-<?= $product['product_id'] ?>" name="rating" value="5" required/>
                                        <label for="star5-new-<?= $product['product_id'] ?>" title="5 stars">5 stars</label>
                                        <input type="radio" id="star4-new-<?= $product['product_id'] ?>" name="rating" value="4" />
                                        <label for="star4-new-<?= $product['product_id'] ?>" title="4 stars">4 stars</label>
                                        <input type="radio" id="star3-new-<?= $product['product_id'] ?>" name="rating" value="3" />
                                        <label for="star3-new-<?= $product['product_id'] ?>" title="3 stars">3 stars</label>
                                        <input type="radio" id="star2-new-<?= $product['product_id'] ?>" name="rating" value="2" />
                                        <label for="star2-new-<?= $product['product_id'] ?>" title="2 stars">2 stars</label>
                                        <input type="radio" id="star1-new-<?= $product['product_id'] ?>" name="rating" value="1" />
                                        <label for="star1-new-<?= $product['product_id'] ?>" title="1 star">1 star</label>
                                    </div>
                                </div>
                                
                                <div class="form-group-review">
                                    <label class="form-label-review">Your Review *</label>
                                    <textarea name="comment" rows="5" class="review-textarea" required placeholder="Share your experience with this product..."></textarea>
                                </div>
                                
                                <div class="form-actions-review">
                                    <button type="submit" class="btn-save-review">
                                        <i class="fas fa-paper-plane"></i> Submit Review
                                    </button>
                                    <button type="button" onclick="toggleWriteForm('<?= $product['product_id'] ?>')" class="btn-cancel-review">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../footer.php'; ?>