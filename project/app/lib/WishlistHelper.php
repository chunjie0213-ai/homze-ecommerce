<?php
/**
 * WISHLIST HELPER CLASS
 * Handles all wishlist business logic
 * Keeps API endpoints clean by separating concerns
 */

class WishlistHelper {
    
    /**
     * Get or create wishlist ID for a user
     * @param PDO $db Database connection
     * @param int $userId User ID
     * @return int Wishlist ID
     */
    public static function getOrCreateWishlistId($db, $userId) {
        $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $wishlist = $stmt->fetch();
        
        if (!$wishlist) {
            $stmt = $db->prepare("INSERT INTO wishlist (user_id, name, created_at) VALUES (?, 'My Wishlist', NOW())");
            $stmt->execute([$userId]);
            return $db->lastInsertId();
        }
        return $wishlist['id'];
    }
    
    /**
     * Add a product to wishlist
     * @param PDO $db Database connection
     * @param int $wishlistId Wishlist ID
     * @param int $productId Product ID
     * @return array Response array with success status, message, and count
     */
    public static function addProduct($db, $wishlistId, $productId) {
        if (!$productId) {
            return ['success' => false, 'message' => 'Invalid product ID'];
        }
        
        // Check if already in wishlist
        $checkStmt = $db->prepare("SELECT id FROM wishlist_product WHERE wishlist_id = ? AND product_id = ?");
        $checkStmt->execute([$wishlistId, $productId]);
        
        if ($checkStmt->fetch()) {
            return ['success' => false, 'message' => 'Already in wishlist'];
        }
        
        // Insert into wishlist_product
        $stmt = $db->prepare("INSERT INTO wishlist_product (wishlist_id, product_id, added_at) VALUES (?, ?, NOW())");
        $stmt->execute([$wishlistId, $productId]);
        
        // Get new count
        $count = self::getCount($db, $wishlistId);
        
        return ['success' => true, 'message' => 'Added to wishlist', 'count' => $count];
    }
    
    /**
     * Remove a product from wishlist
     * @param PDO $db Database connection
     * @param int $wishlistId Wishlist ID
     * @param int $productId Product ID
     * @return array Response array with success status, message, and count
     */
    public static function removeProduct($db, $wishlistId, $productId) {
        if (!$productId) {
            return ['success' => false, 'message' => 'Invalid product ID'];
        }
        
        $stmt = $db->prepare("DELETE FROM wishlist_product WHERE wishlist_id = ? AND product_id = ?");
        $stmt->execute([$wishlistId, $productId]);
        
        // Get new count
        $count = self::getCount($db, $wishlistId);
        
        return ['success' => true, 'message' => 'Removed from wishlist', 'count' => $count];
    }
    
    /**
     * Get all items in wishlist
     * @param PDO $db Database connection
     * @param int $wishlistId Wishlist ID
     * @return array Response array with success status and items
     */
    public static function getItems($db, $wishlistId) {
        $stmt = $db->prepare("
            SELECT wp.id, wp.product_id, p.name, p.description, p.price
            FROM wishlist_product wp
            JOIN product p ON wp.product_id = p.id
            WHERE wp.wishlist_id = ?
            ORDER BY wp.added_at DESC
        ");
        $stmt->execute([$wishlistId]);
        $items = $stmt->fetchAll();
        
        return ['success' => true, 'items' => $items];
    }
    
    /**
     * Get count of items in wishlist
     * @param PDO $db Database connection
     * @param int $wishlistId Wishlist ID
     * @return int Count of items
     */
    public static function getCount($db, $wishlistId) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM wishlist_product WHERE wishlist_id = ?");
        $stmt->execute([$wishlistId]);
        return (int) $stmt->fetchColumn();
    }
    
    /**
     * Get count as response array
     * @param PDO $db Database connection
     * @param int $wishlistId Wishlist ID
     * @return array Response array with success status and count
     */
    public static function getCountResponse($db, $wishlistId) {
        $count = self::getCount($db, $wishlistId);
        return ['success' => true, 'count' => $count];
    }
    
    /**
     * Check which products are in wishlist
     * @param PDO $db Database connection
     * @param int $wishlistId Wishlist ID
     * @param array $productIds Array of product IDs to check
     * @return array Response array with success status and items (product IDs in wishlist)
     */
    public static function checkProducts($db, $wishlistId, $productIds) {
        if (empty($productIds)) {
            return ['success' => true, 'items' => []];
        }
        
        $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
        
        $stmt = $db->prepare("SELECT product_id FROM wishlist_product WHERE wishlist_id = ? AND product_id IN ($placeholders)");
        $stmt->execute(array_merge([$wishlistId], $productIds));
        $inWishlist = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        return ['success' => true, 'items' => $inWishlist];
    }
}
?>
