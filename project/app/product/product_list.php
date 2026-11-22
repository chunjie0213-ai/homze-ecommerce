<?php
require '../base.php';
require_once '../lib/SimplePager.php';

// Get search params
$page = req('page', 1);
$name = req('name');
$type_ids = req('type_ids', []);
$min_price = req('min_price');
$max_price = req('max_price');
$sort = req('sort', 'default');

$category_id = req('category_id');

// If category_id is provided, get all type_ids for that category
if ($category_id) {
    $stmt = $_db->prepare('SELECT id FROM type WHERE category_id = ?');
    $stmt->execute([$category_id]);
    $category_types = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Merge with existing type_ids
    $type_ids = array_unique(array_merge($type_ids, $category_types));
}

// Fetch categories with their types
$_cats = $_db->query('
    SELECT c.id, c.name, 
           (SELECT COUNT(*) FROM product p 
            JOIN type t ON p.type_id = t.id 
            WHERE t.category_id = c.id) as product_count
    FROM category c 
    ORDER BY c.name
')->fetchAll();

// Fetch types grouped by category
$_types_by_cat = [];
$_all_types = $_db->query('
    SELECT t.id, t.name, t.category_id,
           COUNT(p.id) as product_count 
    FROM type t 
    LEFT JOIN product p ON t.id = p.type_id 
    GROUP BY t.id, t.name, t.category_id 
    ORDER BY t.name
')->fetchAll();

foreach ($_all_types as $type) {
    $_types_by_cat[$type['category_id']][] = $type;
}

// Fetch all product thumbnails
$_thumbnails = $_db->query('
    SELECT product_id, filename 
    FROM image 
    WHERE is_thumbnail = 1
')->fetchAll(PDO::FETCH_KEY_PAIR);

// Build query conditions
$conditions = [];
$params = [];

if ($name) {
    $conditions[] = "name LIKE ?";
    $params[] = "%$name%";
}

if (!empty($type_ids)) {
    $placeholders = implode(',', array_fill(0, count($type_ids), '?'));
    $conditions[] = "type_id IN ($placeholders)";
    $params = array_merge($params, $type_ids);
}

if ($min_price !== '' && $min_price !== null && $min_price >= 0) {
    $conditions[] = "price >= ?";
    $params[] = $min_price;
}

if ($max_price !== '' && $max_price !== null && $max_price >= 0) {
    $conditions[] = "price <= ?";
    $params[] = $max_price;
}

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$order_by = match($sort) {
    'name_asc' => 'ORDER BY name ASC',
    'name_desc' => 'ORDER BY name DESC',
    'price_asc' => 'ORDER BY price ASC',
    'price_desc' => 'ORDER BY price DESC',
    default => 'ORDER BY id ASC'
};

$p = new SimplePager("SELECT * FROM product $where $order_by", $params, '10', $page);
$arr = $p->result;

// Build $href for pager links
$href_params = [];
if ($name) $href_params['name'] = $name;
if ($min_price !== '' && $min_price !== null && $min_price >= 0) $href_params['min_price'] = $min_price;
if ($max_price !== '' && $max_price !== null && $max_price >= 0) $href_params['max_price'] = $max_price;
if ($sort && $sort !== 'default') $href_params['sort'] = $sort;

$href = http_build_query($href_params);

foreach ($type_ids as $tid) {
    $href .= ($href ? '&' : '') . 'type_ids[]=' . urlencode($tid);
}

$_title = 'Product Catalog';
include '../header.php';
?>

<link rel="stylesheet" href="../css/product.css">

<div class="catalog-wrapper">
    <!-- Sidebar -->
    <aside class="catalog-sidebar">
        <form method="get" id="filterForm">
            <!-- All Categories Header -->
            <div class="sidebar-header-main">
                <i class="fas fa-bars"></i>
                <span>All Categories</span>
            </div>
            
            <!-- Nested Category Tree -->
            <div class="category-tree">
                <ul>
                    <?php foreach ($_cats as $cat): ?>
                        <?php 
                            $cat_types = $_types_by_cat[$cat['id']] ?? [];
                            $cat_has_types = !empty($cat_types);
                        ?>
                        <li class="category-item">
                            <!-- Category Level -->
                            <label class="category-checkbox-item">
                                <input type="checkbox" 
                                       class="category-checkbox"
                                       data-category-id="<?= $cat['id'] ?>"
                                       onchange="toggleCategory(this)">
                                <span class="category-name">
                                    <?= htmlspecialchars($cat['name']) ?>
                                    <span class="product-count">(<?= $cat['product_count'] ?>)</span>
                                </span>
                            </label>
                            
                            <!-- Type Level (nested) -->
                            <?php if ($cat_has_types): ?>
                                <ul>
                                    <?php foreach ($cat_types as $type): ?>
                                        <li>
                                            <label class="type-checkbox-item">
                                                <input type="checkbox" 
                                                       name="type_ids[]" 
                                                       class="type-checkbox"
                                                       data-category-id="<?= $cat['id'] ?>"
                                                       value="<?= $type['id'] ?>"
                                                       <?= in_array($type['id'], $type_ids) ? 'checked' : '' ?>
                                                       onchange="handleTypeChange(this)">
                                                <span class="type-name">
                                                    <?= htmlspecialchars($type['name']) ?>
                                                    <span class="product-count">(<?= $type['product_count'] ?>)</span>
                                                </span>
                                            </label>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <!-- Search Filter Section -->
            <div class="filter-section">
                <div class="filter-header">
                    <i class="fas fa-filter"></i>
                    <span>SEARCH FILTER</span>
                </div>
                
                <div class="filter-group">
                    <label>Product Name</label>
                    <input type="text" 
                           name="name" 
                           placeholder="Search..." 
                           value="<?= htmlspecialchars($name ?? '') ?>">
                </div>

                <div class="filter-group">
                    <label>Price Range</label>
                    <div class="price-inputs">
                        <input type="number" 
                               name="min_price" 
                               placeholder="RM MIN" 
                               min="0"
                               step="any" 
                               value="<?= htmlspecialchars($min_price ?? '') ?>">
                        <span class="separator">—</span>
                        <input type="number" 
                               name="max_price" 
                               placeholder="RM MAX" 
                               min="0"
                               step="any" 
                               value="<?= htmlspecialchars($max_price ?? '') ?>">
                    </div>
                </div>

                <input type="hidden" name="sort" id="sortInput" value="<?= htmlspecialchars($sort) ?>">

                <div class="filter-buttons">
                    <button type="submit" class="btn-apply">APPLY</button>
                    <a href="product_list.php" class="btn-clear">Clear</a>
                </div>
            </div>
        </form>
    </aside>

    <!-- Main Content -->
    <main class="catalog-main">
        <!-- Sort Bar -->
        <div class="sort-bar">
            <div class="sort-left">
                <span class="sort-label">SORT BY:</span>
                <select class="sort-select" id="sortSelect" onchange="changeSort(this.value)">
                    <option value="default" <?= $sort === 'default' ? 'selected' : '' ?>>DEFAULT</option>
                    <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>NAME (A - Z)</option>
                    <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>NAME (Z - A)</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>PRICE (LOW &gt; HIGH)</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>PRICE (HIGH &gt; LOW)</option>
                </select>
            </div>
            
            <div class="pager">
                <?php 
                    $prev_page = $page > 1 ? $page - 1 : 1;
                    $next_page = $page < $p->page_count ? $page + 1 : $p->page_count;
                    $base_url = "product_list.php?" . ($href ? $href . "&" : "");
                ?>
                
                <span class="pager-info"><?= $p->page ?>/<?= $p->page_count ?></span>
                
                <a href="<?= $base_url ?>page=<?= $prev_page ?>" 
                   class="pager-btn <?= $page <= 1 ? 'disabled' : '' ?>">
                    &lt;
                </a>
                
                <a href="<?= $base_url ?>page=<?= $next_page ?>" 
                   class="pager-btn <?= $page >= $p->page_count ? 'disabled' : '' ?>">
                    &gt;
                </a>
            </div>
        </div>

        <!-- Products Display -->
        <?php if (empty($arr)): ?>
            <div class="no-results">
                <h3>No products found</h3>
                <p>Try adjusting your filters or search terms.</p>
            </div>
        <?php else: ?>
            <div class="catalog-grid">
                <?php foreach ($arr as $prod): ?>
            <?php
            $prod_id = is_object($prod) ? $prod->id : $prod['id'];
            $prod_name = is_object($prod) ? $prod->name : $prod['name'];
            $prod_price = is_object($prod) ? $prod->price : $prod['price'];
            $prod_stock = is_object($prod) ? $prod->stock : $prod['stock'];
            
            $productImg = '../images/products/default.png';
            if (isset($_thumbnails[$prod_id])) {
                $thumbnailFile = '../images/products/' . $_thumbnails[$prod_id];
                if (file_exists($thumbnailFile) || file_exists($_thumbnails[$prod_id])) {
                    $productImg = $thumbnailFile;
                }
            }
            
            $prodLink = "product_details.php?id=" . urlencode($prod_id) . "&" . $href . "&page=" . $page;
            ?>
            <div class="catalog-card">
                <div class="catalog-card-img">
                    <a href="<?= $prodLink ?>" class="card-img-link">
                        <img src="<?= htmlspecialchars($productImg) ?>" alt="<?= htmlspecialchars($prod_name) ?>">
                    </a>
                    
                    <?php if (isset($_SESSION['user'])): ?>
                        <button class="wishlist-btn" data-product-id="<?= $prod_id ?>" title="Add to Wishlist">
                            <i class="far fa-heart"></i>
                        </button>
                    <?php else: ?>
                        <a href="../login.php" class="wishlist-btn" title="Login to Wishlist">
                            <i class="far fa-heart"></i>
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="catalog-card-info">
                    <h3 class="catalog-card-name">
                        <a href="<?= $prodLink ?>"><?= htmlspecialchars($prod_name) ?></a>
                    </h3>
                    <div class="card-bottom-row">
                        <div class="price-box">
                            <p class="catalog-card-price">RM <?= number_format($prod_price, 2) ?></p>
                            <div class="catalog-card-meta">
                                <span><?= htmlspecialchars($prod_stock) ?> in stock</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
            </div>
        <?php endif ?>
    </main>
</div>

<script src="../js/product.js"></script>

<?php
include '../footer.php';
?>