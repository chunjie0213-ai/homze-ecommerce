<?php
// search_products.php - AJAX Live Search with MULTI-WORD SUPPORT

// PREVENT PHP ERRORS FROM BREAKING JSON
error_reporting(0);
ini_set('display_errors', 0);

require '../base.php';

// CLEAN OUTPUT BUFFER
if (ob_get_level()) {
    ob_clean();
}

header('Content-Type: application/json');

// Get search query from GET request
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

// Initialize response array
$response = [
    'success' => false,
    'products' => [],
    'count' => 0
];

// Only search if query is at least 2 characters
if (strlen($search) < 2) {
    echo json_encode($response);
    exit;
}

try {
    // Check database connection
    if (!isset($_db) || !$_db) {
        $response['error'] = 'Database connection failed';
        echo json_encode($response);
        exit;
    }
    
    // MULTI-WORD SEARCH: Split search into individual words
    $searchWords = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);
    
    // Build WHERE clause for multiple words
    $whereConditions = [];
    $params = [];
    
    foreach ($searchWords as $word) {
        $whereConditions[] = "p.name LIKE ?";
        $params[] = '%' . $word . '%';
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Prepare SQL query
    $sql = "
        SELECT 
            p.id,
            p.name,
            p.price,
            p.stock,
            p.image_path,
            c.name as category_name
        FROM product p
        LEFT JOIN category c ON p.category_id = c.id
        WHERE $whereClause
        ORDER BY p.name ASC
        LIMIT 10
    ";
    
    $stmt = $_db->prepare($sql);
    $stmt->execute($params);
    
    $products = $stmt->fetchAll();
    
    // Get thumbnail image for each product
    foreach ($products as &$product) {
        // Try to get the thumbnail image
        $imgStmt = $_db->prepare("
            SELECT filename 
            FROM image 
            WHERE product_id = ? AND is_thumbnail = 1 
            LIMIT 1
        ");
        $imgStmt->execute([$product['id']]);
        $image = $imgStmt->fetch();
        
        if ($image) {
            // Check if image exists in common paths
            $possiblePaths = [
                '/images/products/' . $image['filename'],
                '/assets/images/' . $image['filename']
            ];
            
            $product['image'] = '/images/placeholder.png'; // Default fallback
            
            foreach ($possiblePaths as $path) {
                $filePath = __DIR__ . '/..' . $path;
                if (file_exists($filePath)) {
                    $product['image'] = $path;
                    break;
                }
            }
        } else {
            // Use image_path from product table if available
            $product['image'] = !empty($product['image_path']) 
                ? $product['image_path'] 
                : '/images/placeholder.png';
        }
        
        // Format price
        $product['price_formatted'] = 'RM ' . number_format($product['price'], 2);
        
        // Stock status
        if ($product['stock'] > 10) {
            $product['stock_status'] = 'In Stock';
            $product['stock_class'] = 'in-stock';
        } elseif ($product['stock'] > 0) {
            $product['stock_status'] = 'Low Stock';
            $product['stock_class'] = 'low-stock';
        } else {
            $product['stock_status'] = 'Out of Stock';
            $product['stock_class'] = 'out-of-stock';
        }
    }
    
    $response['success'] = true;
    $response['products'] = $products;
    $response['count'] = count($products);
    
} catch (PDOException $e) {
    $response['error'] = 'Database error occurred';
}

// ENSURE CLEAN JSON OUTPUT
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;