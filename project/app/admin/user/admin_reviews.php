<?php
$path_to_root = '..';
require '../../base.php';
require_admin();

if (is_post()) {
    $action = post('action');
    $review_id = post('review_id');
    if ($action == 'archive') {
        $stmt = $_db->prepare("UPDATE review SET status = 'archived' WHERE id = ?");
        $stmt->execute([$review_id]);
        temp('success', 'Review moved to archive.');
    } elseif ($action == 'restore') {
        $stmt = $_db->prepare("UPDATE review SET status = 'active' WHERE id = ?");
        $stmt->execute([$review_id]);
        temp('success', 'Review restored successfully.');
    }
    redirect("admin_reviews.php");
}

$search = trim(get('search', ''));
$rating_filter = get('rating', '');
$status_filter = get('status', 'active');

const REVIEWS_PER_PAGE = 5;
$current_page = max(1, intval(get('page', 1)));
$offset = ($current_page - 1) * REVIEWS_PER_PAGE;

$sort = get('sort', 'date');
$dir = get('dir', 'DESC');
$dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';
$sort_mapping = ['date' => 'r.created_at', 'rating' => 'r.rating', 'product' => 'p.name', 'user' => 'u.username'];
$sort_sql = $sort_mapping[$sort] ?? 'r.created_at';

$where_clauses = ["1=1"];
$params = [];
$where_clauses[] = "r.status = ?";
$params[] = $status_filter;
if ($rating_filter !== '') { $where_clauses[] = "r.rating = ?"; $params[] = $rating_filter; }
if ($search) { $where_clauses[] = "(u.username LIKE ? OR p.name LIKE ? OR r.comment LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$where_sql = implode(" AND ", $where_clauses);

$count_sql = "SELECT COUNT(*) FROM review r JOIN user u ON r.user_id = u.id JOIN product p ON r.product_id = p.id WHERE $where_sql";
$stmt = $_db->prepare($count_sql);
$stmt->execute($params);
$total_reviews = $stmt->fetchColumn();
$total_pages = ceil($total_reviews / REVIEWS_PER_PAGE);

$sql = "SELECT r.*, u.username, u.email, p.name as product_name, p.id as product_id, (SELECT filename FROM image WHERE product_id = p.id AND is_thumbnail = 1 LIMIT 1) as image_filename FROM review r JOIN user u ON r.user_id = u.id JOIN product p ON r.product_id = p.id WHERE $where_sql ORDER BY $sort_sql $dir LIMIT ? OFFSET ?";
$query_params = $params;
$query_params[] = REVIEWS_PER_PAGE;
$query_params[] = $offset;
$stmt = $_db->prepare($sql);
$stmt->execute($query_params);
$reviews = $stmt->fetchAll();

$stats = $_db->query("SELECT COUNT(*) as total, AVG(rating) as avg_rating, SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star, SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star FROM review WHERE status = 'active'")->fetch();

include '../admin_header.php';
?>

<div class="form-container">
    <h1 class="admin-title">Review Management</h1>
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Total Active</div><div class="stat-number"><?= $stats['total'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Avg Rating</div><div class="stat-number"><?= number_format($stats['avg_rating'] ?? 0, 1) ?></div></div>
        <div class="stat-card"><div class="stat-label">5 Star</div><div class="stat-number" style="color: #27ae60;"><?= $stats['five_star'] ?></div></div>
        <div class="stat-card"><div class="stat-label">1 Star</div><div class="stat-number" style="color: #e74c3c;"><?= $stats['one_star'] ?></div></div>
    </div>

    <div class="tab-nav">
        <a href="?status=active" class="tab-link <?= $status_filter == 'active' ? 'active' : '' ?>"><i class="fas fa-check-circle"></i> Active Reviews</a>
        <a href="?status=archived" class="tab-link <?= $status_filter == 'archived' ? 'active' : '' ?>"><i class="fas fa-archive"></i> Archived Reviews</a>
    </div>

    <form method="get" class="controls-bar">
        <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
        <div class="controls-group"><input type="text" name="search" placeholder="Search user, product..." value="<?= htmlspecialchars($search) ?>" style="width: 250px;"></div>
        <div class="controls-group">
            <select name="rating">
                <option value="">All Ratings</option>
                <?php for($i=5; $i>=1; $i--): ?><option value="<?= $i ?>" <?= $rating_filter == $i ? 'selected' : '' ?>><?= $i ?> Stars</option><?php endfor; ?>
            </select>
        </div>
        <div class="controls-group">
            <button type="submit" class="btn-submit"><i class="fas fa-filter"></i> Filter</button>
            <a href="admin_reviews.php?status=<?= $status_filter ?>" class="btn-submit btn-secondary"><i class="fas fa-undo"></i> Reset</a>
        </div>
    </form>

    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th onclick="sortReviewsTable(0)">Date</th>
                    <th>User</th>
                    <th>Product</th>
                    <th onclick="sortReviewsTable(3)">Rating</th>
                    <th style="width: 30%;">Comment</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($reviews) > 0): ?>
                    <?php foreach($reviews as $r): ?>
                    <?php
                        $img_src = '../../assets/images/blank.png'; 
                        if (!empty($r['image_filename'])) {
                            if (file_exists('../../images/products/' . $r['image_filename'])) {
                                $img_src = '../../images/products/' . $r['image_filename'];
                            }
                        }
                    ?>
                    <tr>
                        <td style="color: #666; font-size: 0.9em;"><?= date('d M Y', strtotime($r['created_at'])) ?><br><?= date('h:i A', strtotime($r['created_at'])) ?></td>
                        <td><strong><?= htmlspecialchars($r['username']) ?></strong><br><span style="font-size: 0.85em; color: #888;"><?= htmlspecialchars($r['email']) ?></span></td>
                        <td>
                            <div class="product-cell">
                                <img src="<?= $img_src ?>" class="product-thumb" alt="Product">
                                <span class="product-name-text"><?= htmlspecialchars($r['product_name']) ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="rating-stars"><?php for($i=1; $i<=5; $i++) echo ($i <= $r['rating']) ? '★' : '☆'; ?></div>
                            <span style="font-size: 0.8em; color: #666; font-weight: bold;">(<?= $r['rating'] ?>/5)</span>
                        </td>
                        <td><div style="max-height: 80px; overflow-y: auto; font-size: 0.95em; line-height: 1.5; color: #555;"><?= nl2br(htmlspecialchars($r['comment'])) ?></div></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
                                <?php if ($status_filter == 'active'): ?>
                                    <button type="submit" name="action" value="archive" class="btn-submit" style="background-color: #f39c12; padding: 6px 12px; font-size: 0.9em;" onclick="return confirm('Archive review?');"><i class="fas fa-archive"></i> Archive</button>
                                <?php else: ?>
                                    <button type="submit" name="action" value="restore" class="btn-submit" style="background-color: #27ae60; padding: 6px 12px; font-size: 0.9em;"><i class="fas fa-undo"></i> Restore</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align: center; padding: 40px; color: #999;">No reviews found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
        <?php if ($total_pages > 1): ?>
    <div class="pagination-controls" style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-top: 1px solid #eee;">
        <div class="pagination-info" style="color: #666; font-size: 0.9em;">
            Showing <?= $offset + 1 ?> - <?= min($offset + REVIEWS_PER_PAGE, $total_reviews) ?> of <?= $total_reviews ?> reviews • Page <?= $current_page ?> of <?= $total_pages ?>
        </div>
        
        <div class="pagination" style="display: flex; gap: 5px;">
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