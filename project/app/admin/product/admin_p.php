<?php
$path_to_root = '..';
require_once '../../base.php';
require_admin();

require_specific_admin(['super_admin', 'product_admin']);

global $_db;

const PRODUCTS_PER_PAGE = 10;
const LOW_STOCK_THRESHOLD = 10;
const DEFAULT_IMAGE_PATH = 'image/blank.png';

// Handle Stock Adjustment 
if (is_post() && post('action') === 'adjust_stock') {
    $product_id = post('product_id');
    $adjustment = post('adjustment');
    $quantity = intval(post('quantity'));

    if (!empty($product_id) && $quantity > 0) {
        try {
            if ($adjustment === 'subtract') {
                $check_stmt = $_db->prepare("SELECT stock FROM product WHERE id = ?");
                $check_stmt->execute([$product_id]);
                $current_stock = $check_stmt->fetchColumn();
                
                if ($current_stock >= $quantity) {
                    $stmt = $_db->prepare("UPDATE product SET stock = stock - ? WHERE id = ?");
                    $stmt->execute([$quantity, $product_id]);
                }
            } elseif ($adjustment === 'add') {
                $stmt = $_db->prepare("UPDATE product SET stock = stock + ? WHERE id = ?");
                $stmt->execute([$quantity, $product_id]);
            }
        } catch (PDOException $e) {
        }
    }
    
    header('Location: ' . basename($_SERVER['PHP_SELF']) . '?' . http_build_query($_GET));
    exit;
}

// Handle Delete Product Photo 
if (isset($_GET['action']) && $_GET['action'] === 'delete_photo' && isset($_GET['id'])) {
    $product_id = $_GET['id'];
    try {
        $stmt = $_db->prepare("SELECT filename FROM image WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $images = $stmt->fetchAll();
        
        foreach ($images as $image) {
            if (!empty($image['filename'])) {
                $photo_path1 = '../../images/products/' . $image['filename'];
                $photo_path2 = '../../image/' . $image['filename'];
                if (file_exists($photo_path1) && is_file($photo_path1)) unlink($photo_path1);
                elseif (file_exists($photo_path2) && is_file($photo_path2)) unlink($photo_path2);
            }
        }
        $delete_stmt = $_db->prepare("DELETE FROM image WHERE product_id = ?");
        $delete_stmt->execute([$product_id]);
    } catch (PDOException $e) { }
    
    $base_params = $_GET;
    unset($base_params['action'], $base_params['id']);
    header('Location: ' . basename($_SERVER['PHP_SELF']) . '?' . http_build_query($base_params));
    exit;
}

$categories = $_db->query("SELECT id, name FROM category ORDER BY name ASC")->fetchAll();

$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$price_min = floatval($_GET['price_min'] ?? 0);
$price_max = floatval($_GET['price_max'] ?? 0);
$stock_filter = $_GET['stock_filter'] ?? 'all';

$sort = $_GET['sort'] ?? 'p.id';
$dir = ($_GET['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';

$allowed_sorts = ['p.id', 'p.name', 'p.price', 'p.stock', 'c.name'];
if (!in_array($sort, $allowed_sorts)) {
    $sort = 'p.id';
}

if (($price_min > 0 || $price_max > 0) && !isset($_GET['sort'])) {
    $sort = 'p.price';
    $dir = 'ASC';
}

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR p.id LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($category_filter)) {
    $where_conditions[] = "t.category_id = ?";
    $params[] = $category_filter;
}

if ($price_min > 0) {
    $where_conditions[] = "p.price >= ?";
    $params[] = $price_min;
}

if ($price_max > 0) {
    $where_conditions[] = "p.price <= ?";
    $params[] = $price_max;
}

if ($stock_filter === 'low') {
    $where_conditions[] = "p.stock > 0 AND p.stock <= " . LOW_STOCK_THRESHOLD;
} elseif ($stock_filter === 'zero') {
    $where_conditions[] = "p.stock = 0";
}

$where_sql = '';
if (!empty($where_conditions)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_conditions);
}

$current_page = max(1, intval($_GET['page'] ?? 1));
$offset = ($current_page - 1) * PRODUCTS_PER_PAGE;

$count_sql = "SELECT COUNT(DISTINCT p.id) 
              FROM product p 
              LEFT JOIN type t ON p.type_id = t.id 
              LEFT JOIN category c ON t.category_id = c.id 
              $where_sql";
$count_stmt = $_db->prepare($count_sql);
$count_stmt->execute($params);
$total_products = $count_stmt->fetchColumn();
$total_pages = ceil($total_products / PRODUCTS_PER_PAGE);

$sql = "SELECT p.*, c.name as category_name,
               (SELECT GROUP_CONCAT(filename ORDER BY is_thumbnail DESC SEPARATOR '||') 
                FROM image 
                WHERE product_id = p.id) as image_filenames,
               (SELECT GROUP_CONCAT(is_thumbnail ORDER BY is_thumbnail DESC SEPARATOR '||') 
                FROM image 
                WHERE product_id = p.id) as thumbnail_flags
        FROM product p 
        LEFT JOIN type t ON p.type_id = t.id 
        LEFT JOIN category c ON t.category_id = c.id 
        $where_sql 
        ORDER BY $sort $dir 
        LIMIT ? OFFSET ?";

$query_params = $params;
$query_params[] = PRODUCTS_PER_PAGE;
$query_params[] = $offset;

$stmt = $_db->prepare($sql);
$stmt->execute($query_params);
$products = $stmt->fetchAll();

include '../admin_header.php';
?>

<div class="form-container">
    <h1 class="admin-title">Product Maintenance</h1>
    
    <div style="display: flex; gap: 15px; margin-bottom: 30px; flex-wrap: wrap;">
        <a href="../admin_dashboard.php" class="btn-submit btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <a href="admin_product_create.php" class="btn-submit btn-create">
            <i class="fas fa-plus"></i> Add New Product
        </a>
    </div>

    <form method="GET" action="<?= basename($_SERVER['PHP_SELF']) ?>" class="controls-bar">
        <div class="controls-group">
            <input type="text" name="search" placeholder="Search products by name or ID" 
                   value="<?= htmlspecialchars($search) ?>" class="input-search-lg">
        </div>

        <div class="controls-group">
            <label>Category:</label>
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $category_filter == $cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="controls-group">
            <label>Price Range:</label>
            <input type="number" name="price_min" placeholder="Min" value="<?= $price_min > 0 ? $price_min : '' ?>" step="any" min="0" class="input-price-sm">
            <span style="color: #33397d; font-weight: bold;">-</span>
            <input type="number" name="price_max" placeholder="Max" value="<?= $price_max > 0 ? $price_max : '' ?>" step="any" min="0" class="input-price-sm">
        </div>

        <div class="controls-group">
            <label>Stock:</label>
            <select name="stock_filter">
                <option value="all" <?= $stock_filter == 'all' ? 'selected' : '' ?>>All</option>
                <option value="low" <?= $stock_filter == 'low' ? 'selected' : '' ?>>Low Stock</option>
                <option value="zero" <?= $stock_filter == 'zero' ? 'selected' : '' ?>>Out of Stock</option>
            </select>
        </div>

        <div class="controls-group">
            <button type="submit" class="btn-submit">
                <i class="fas fa-filter"></i> Apply
            </button>
            <a href="<?= basename($_SERVER['PHP_SELF']) ?>" class="btn-submit btn-secondary">
                <i class="fas fa-refresh"></i> Reset
            </a>
        </div>
    </form>

    <div id="imageZoomModal" class="image-zoom-modal">
        <span class="close-zoom">&times;</span>
        <div class="nav-arrow prev-arrow" onclick="changeZoomImage(-1)">&#10094;</div>
        <div class="image-zoom-content">
            <img id="zoomedImage" src="" alt="Zoomed Product Image">
        </div>
        <div class="nav-arrow next-arrow" onclick="changeZoomImage(1)">&#10095;</div>
        <div id="imageCounter" class="image-counter"></div>
    </div>

    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>
                        <?php
                        $new_dir = ($sort == 'p.id' && $dir == 'ASC') ? 'desc' : 'asc';
                        $url = '?' . http_build_query(array_merge($_GET, ['sort' => 'p.id', 'dir' => $new_dir, 'page' => 1]));
                        ?>
                        <a href="<?= $url ?>">
                            ID <?= $sort == 'p.id' ? ($dir == 'ASC' ? '▴' : '▾') : '' ?>
                        </a>
                    </th>
                    <th>
                        <?php
                        $new_dir = ($sort == 'p.name' && $dir == 'ASC') ? 'desc' : 'asc';
                        $url = '?' . http_build_query(array_merge($_GET, ['sort' => 'p.name', 'dir' => $new_dir, 'page' => 1]));
                        ?>
                        <a href="<?= $url ?>">
                            Product Name <?= $sort == 'p.name' ? ($dir == 'ASC' ? '▴' : '▾') : '' ?>
                        </a>
                    </th>
                    <th>Category</th>
                    <th>
                        <?php
                        $new_dir = ($sort == 'p.price' && $dir == 'ASC') ? 'desc' : 'asc';
                        $url = '?' . http_build_query(array_merge($_GET, ['sort' => 'p.price', 'dir' => $new_dir, 'page' => 1]));
                        ?>
                        <a href="<?= $url ?>">
                            Price <?= $sort == 'p.price' ? ($dir == 'ASC' ? '▴' : '▾') : '' ?>
                        </a>
                    </th>
                    <th>
                        <?php
                        $new_dir = ($sort == 'p.stock' && $dir == 'ASC') ? 'desc' : 'asc';
                        $url = '?' . http_build_query(array_merge($_GET, ['sort' => 'p.stock', 'dir' => $new_dir, 'page' => 1]));
                        ?>
                        <a href="<?= $url ?>">
                            Stock <?= $sort == 'p.stock' ? ($dir == 'ASC' ? '▴' : '▾') : '' ?>
                        </a>
                    </th>
                    <th>Image</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 40px; color: #666;">
                            <i class="fas fa-search" style="font-size: 3em; margin-bottom: 20px; display: block; color: #bdc3c7;"></i>
                            <h3 style="margin-bottom: 10px;">No products found</h3>
                            <p>Try adjusting your search criteria or <a href="admin_product_create.php" style="color: #3498db;">create a new product</a>.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <?php
                        $product_id = $product['id'] ?? '';
                        $product_name = $product['name'] ?? '';
                        $category_name = $product['category_name'] ?? 'N/A';
                        $price = $product['price'] ?? 0;
                        $stock = $product['stock'] ?? 0;
                        
                        $image_filenames = $product['image_filenames'] ?? '';
                        $thumbnail_flags = $product['thumbnail_flags'] ?? '';
                        $display_image = DEFAULT_IMAGE_PATH;
                        
                        if (!empty($image_filenames)) {
                            $filenames = explode('||', $image_filenames);
                            $flags = explode('||', $thumbnail_flags);
                            $thumbnail_index = array_search('1', $flags);
                            if ($thumbnail_index !== false && isset($filenames[$thumbnail_index])) {
                                $display_image = '/images/products/' . trim($filenames[$thumbnail_index]);
                            } else {
                                $display_image = '/images/products/' . trim($filenames[0]);
                            }
                        } else {
                            $display_image = '/' . DEFAULT_IMAGE_PATH;
                        }
                        
                        $stock_class = '';
                        $stock_status = '';
                        if ($stock == 0) {
                            $stock_class = 'stock-zero';
                            $stock_status = 'out-of-stock';
                        } elseif ($stock <= LOW_STOCK_THRESHOLD) {
                            $stock_class = 'stock-low';
                            $stock_status = 'low-stock';
                        }
                        ?>
                        <tr class="<?= $stock_class ?>">
                            <td><strong>#<?= htmlspecialchars($product_id) ?></strong></td>
                            <td>
                                <div style="font-weight: 600; color: #2c3e50;"><?= htmlspecialchars($product_name) ?></div>
                            </td>
                            <td>
                                <?= htmlspecialchars($category_name) ?>
                            </td>
                            <td>
                                <span style="font-size: 1.1em; font-weight: 700; color: #000000ff;">
                                    RM <?= number_format($price, 2) ?>
                                </span>
                            </td>
                            <td>
                                <div class="stock-control">
                                    <form method="POST" action="<?= basename($_SERVER['PHP_SELF']) ?>?<?= http_build_query($_GET) ?>" style="display: inline-block; margin-right: 5px;">
                                        <input type="hidden" name="action" value="adjust_stock">
                                        <input type="hidden" name="product_id" value="<?= $product_id ?>">
                                        <input type="hidden" name="adjustment" value="subtract">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="stock-btn-custom minus" title="Decrease Stock">-</button>
                                    </form>

                                    <span class="stock-quantity-display"><?= $stock ?></span>

                                    <form method="POST" action="<?= basename($_SERVER['PHP_SELF']) ?>?<?= http_build_query($_GET) ?>" style="display: inline-block; margin-left: 5px;">
                                        <input type="hidden" name="action" value="adjust_stock">
                                        <input type="hidden" name="product_id" value="<?= $product_id ?>">
                                        <input type="hidden" name="adjustment" value="add">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="stock-btn-custom plus" title="Increase Stock">+</button>
                                    </form>
                                    
                                    <div class="stock-status <?= $stock_status ?>" style="margin-top: 8px;">
                                        <?php if ($stock == 0): ?>
                                            <i class="fas fa-exclamation-triangle"></i> Out of Stock
                                        <?php elseif ($stock <= LOW_STOCK_THRESHOLD): ?>
                                            <i class="fas fa-exclamation-circle"></i> Low Stock
                                        <?php else: ?>
                                            <i class="fas fa-check-circle"></i> In Stock
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="product-image-container">
                                    <img src="../../<?= htmlspecialchars($display_image) ?>" 
                                        data-debug-raw="<?= htmlspecialchars($display_image) ?>"
                                        data-filenames="<?= htmlspecialchars($image_filenames) ?>"
                                        alt="Product Image" 
                                        class="product-image-thumbnail"
                                        onerror="this.onerror=null; this.src='../../<?= DEFAULT_IMAGE_PATH ?>';">
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 8px;">
                                    <a href="admin_product_edit.php?id=<?= $product_id ?>" class="btn-submit btn-edit" style="text-align: center;">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
        <div class="pagination-controls">
            <div class="pagination-info">
                Showing <?= count($products) ?> of <?= $total_products ?> products • Page <?= $current_page ?> of <?= $total_pages ?>
            </div>
            
            <div class="pagination">
                <?php if ($current_page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page - 1])) ?>" title="Previous Page">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php else: ?>
                    <a class="disabled"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>

                <?php
                $start_page = max(1, $current_page - 2);
                $end_page = min($total_pages, $start_page + 4);
                $start_page = max(1, $end_page - 4);
                
                for ($i = $start_page; $i <= $end_page; $i++):
                    $page_url = '?' . http_build_query(array_merge($_GET, ['page' => $i]));
                ?>
                    <a href="<?= $page_url ?>" class="<?= $i == $current_page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if ($current_page < $total_pages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page + 1])) ?>" title="Next Page">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <a class="disabled"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../admin_footer.php'; ?>