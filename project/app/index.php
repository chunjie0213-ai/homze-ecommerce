<?php 
session_start();
require 'base.php';

// Fetch categories from database
$categories = $_db->query('
    SELECT c.id, c.name,
           (SELECT COUNT(*) FROM product p 
            JOIN type t ON p.type_id = t.id 
            WHERE t.category_id = c.id) as product_count
    FROM category c 
    ORDER BY c.name
')->fetchAll();

include 'header.php'; 
?>

<main class="main-content">
    <!-- Welcome Section (Inside Container) -->
    <?php if (isset($_SESSION['username'])): ?>

    <div class="container">
        <div class="welcome-section">
            <?php if ($userAvatar): ?>
                <img src="<?php echo htmlspecialchars($userAvatar); ?>" alt="User Avatar" class="welcome-avatar">
            <?php endif; ?>
            <div class="welcome-text">
                <h2>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
                <p>Welcome back to our store.</p>
            </div>
        </div>
    </div>

    <?php else: ?>

    <div class="container">
        <h2>Welcome to HomeZ Electrical Appliances Online</h2>
        <p>Please <a href="/login.php">log in</a> or <a href="/user/register.php">register</a> to start shopping.</p>
    </div>

    <?php endif; ?>

    <!-- Browse Products Section -->
    <div class="container">
        <hr style="margin: 30px 0;">
        
        <div style="text-align: center; padding: 20px 0;">
            <h3>Browse Our Products</h3>
            <p style="margin: 20px 0; color: #666;">Discover our wide range of electrical appliances</p>
            <a href="product/product_list.php" class="btn-primary" style="display: inline-block; padding: 12px 30px; font-size: 16px;">
                View All Products
            </a>
        </div>
    </div>

    <!-- Category Section (Full Width) -->
    <section class="category-section">
        <div class="container">
            <div class="category-grid">
                <?php foreach ($categories as $cat): ?>
                    <a href="product/product_list.php?category_id=<?= $cat['id'] ?>" class="category-box">
                        <div class="category-icon">
                            
                            <?php 
                            // Create image filename from category name (lowercase, replace spaces with underscores)
                            $clean_name = trim($cat['name']);
                            $category_image = strtolower(str_replace(' ', '_', $clean_name)) . '.png';
                            $image_path = 'images/categories/' . $category_image;
                            
                            // Use default image if category image doesn't exist
                            if (!file_exists($image_path)) {
                                $image_path = 'images/categories/default.png';
                            }
                            ?>

                            <img src="<?= $image_path ?>" alt="<?= htmlspecialchars($cat['name']) ?>">
                        </div>

                        <div class="category-name"><?= htmlspecialchars($cat['name']) ?></div>
                        <div class="category-count"><?= $cat['product_count'] ?> Products</div>

                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Video Section (Full Width - OUTSIDE Container) -->
    <section class="video-section-container">
        <div class="container">
            <h2 class="video-section-title">Check Out Our Products in Action</h2>
        </div>

        <div class="video-wrapper">
            <iframe 
                class="video-iframe"
                src="https://www.youtube.com/embed/luxO0TGq1LU?autoplay=1&mute=1&loop=1&playlist=luxO0TGq1LU" 
                title="YouTube video player" 
                frameborder="0" 
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
                allowfullscreen>
            </iframe>
        </div>

    </section>

</main>

<!-- Member Modal (Outside main content) -->
<?php 
$is_deactivated = false;
if (isset($_SESSION['username']) && !is_member()) {
    // Check if the user has a record in the members table despite not being an "active" member
    $stmt = $_db->prepare("SELECT 1 FROM members WHERE user_id = ?");
    $stmt->execute([$_SESSION['user']['id']]);
    if ($stmt->fetch()) {
        $is_deactivated = true;
    }
}
?>

<?php if (isset($_SESSION['username']) && !is_member()): ?>
<div id="memberModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="document.getElementById('memberModal').style.display='none'">&times;</span>
        
        <h2 class="promo-title">🎉 Unlock Exclusive Benefits!</h2>
        
        <div class="promo-text">
            Join our <strong>VIP Membership</strong> today and start saving!
            <ul style="list-style: none; padding: 0; margin: 15px 0;">
                <li>💰 <strong>Earn Points:</strong> Get 100 points for every RM100 spent!</li>
                <li>🎁 <strong>Redeem Rewards:</strong> Use points to discount your next purchase (100 pts = RM1).</li>
                <li>🚀 <strong>Fast Checkout:</strong> Save your details for faster shopping.</li>
            </ul>
            It's free and takes only a minute!
        </div>
        
        <?php if ($is_deactivated): ?>
            <a href="javascript:void(0);" onclick="alert('Your membership has been deactivated. Please contact the admin to reactivate your account.');" class="join-btn">Yes, I want Discounts!</a>
        <?php else: ?>
            <a href="user/member_register.php" class="join-btn">Yes, I want Discounts!</a>
        <?php endif; ?>
        
        <br><br>
        <a href="#" onclick="document.getElementById('memberModal').style.display='none'" style="color:#999; font-size:14px;">No thanks, maybe later</a>
    </div>
</div>

<script>
    window.onload = function() {
        document.getElementById('memberModal').style.display = 'block';
    }
</script>

<?php endif; ?>

<?php include 'footer.php'; ?>