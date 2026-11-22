<?php
$path_to_root = '..';
require_once '../../base.php';
require_admin();
require_specific_admin(['super_admin', 'product_admin']);

global $_db;

const DEFAULT_IMAGE_PATH = 'image/blank.png';  
const LOW_STOCK_THRESHOLD = 10;

$product_id = $_GET['id'] ?? '';
$success_message = '';
$error_message = '';

if (empty($product_id)) {
    header('Location: admin_p.php');
    exit;
}

$stmt = $_db->prepare("SELECT * FROM product WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: admin_p.php');
    exit;
}

$stmt = $_db->prepare("SELECT * FROM image WHERE product_id = ? ORDER BY id ASC");
$stmt->execute([$product_id]);
$images = $stmt->fetchAll();

if (isset($_GET['delete_image_id'])) {
    $image_id = $_GET['delete_image_id'];
    try {
        $stmt = $_db->prepare("SELECT filename FROM image WHERE id = ? AND product_id = ?");
        $stmt->execute([$image_id, $product_id]);
        $image = $stmt->fetch();
        
        if ($image && !empty($image['filename'])) {
            $photo_path = '../../images/products/' . $image['filename'];
            if (file_exists($photo_path) && is_file($photo_path)) {
                unlink($photo_path);
            }
            $delete_stmt = $_db->prepare("DELETE FROM image WHERE id = ? AND product_id = ?");
            $delete_stmt->execute([$image_id, $product_id]);
            $success_message = 'Image deleted successfully!';
            
            $stmt = $_db->prepare("SELECT * FROM image WHERE product_id = ? ORDER BY id ASC");
            $stmt->execute([$product_id]);
            $images = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        $error_message = 'Error deleting image: ' . $e->getMessage();
    }
    header('Location: admin_product_edit.php?id=' . $product_id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $type_id = $_POST['type_id'] ?? '';
    $price_input = $_POST['price'] ?? '';
    $stock = intval($_POST['stock'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    
    $price_valid = false;
    $price = 0;
    
    if (!empty($price_input)) {
        if (preg_match('/^\d+(\.\d{1,2})?$/', $price_input)) {
            $price_float = floatval($price_input);
            if ($price_float >= 0.01 && $price_float <= 999999.99) {
                $price_valid = true;
                $price = $price_float;
            }
        }
    }

    if (empty($name) || empty($type_id) || !$price_valid || $stock < 0) {
        $error_message = 'Please fill in all required fields correctly.';
    } else {
        try {
            $stmt = $_db->prepare("UPDATE product SET name = ?, type_id = ?, price = ?, stock = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $type_id, $price, $stock, $description, $product_id]);
            
            $uploaded_count = 0;
            $replace_image_id = $_POST['replace_image_id'] ?? null;
            
            if (isset($_FILES['image']) && !empty($_FILES['image']['name'][0])) {
                $upload_dir = __DIR__ . '/../../images/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
                
                foreach ($_FILES['image']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['image']['error'][$key] === UPLOAD_ERR_OK) {
                        $file_type = $_FILES['image']['type'][$key];
                        
                        if (in_array($file_type, $allowed_types)) {
                            if ($_FILES['image']['size'][$key] <= 2 * 1024 * 1024) { 
                                $file_extension = pathinfo($_FILES['image']['name'][$key], PATHINFO_EXTENSION);
                                $filename = uniqid() . '.' . $file_extension;
                                $upload_path = $upload_dir . $filename;
                                
                                if (move_uploaded_file($tmp_name, $upload_path)) {
                                    if ($replace_image_id && $key == 0) {
                                        $old_stmt = $_db->prepare("SELECT filename FROM image WHERE id = ? AND product_id = ?");
                                        $old_stmt->execute([$replace_image_id, $product_id]);
                                        $old_image = $old_stmt->fetch();
                                        
                                        if ($old_image && !empty($old_image['filename'])) {
                                            $old_path = $upload_dir . $old_image['filename'];
                                            if (file_exists($old_path)) {
                                                unlink($old_path);
                                            }
                                        }
                                        $update_stmt = $_db->prepare("UPDATE image SET filename = ? WHERE id = ? AND product_id = ?");
                                        $update_stmt->execute([$filename, $replace_image_id, $product_id]);
                                    } else {
                                        $max_id_stmt = $_db->query("SELECT MAX(id) as max_id FROM image");
                                        $max_id_result = $max_id_stmt->fetch();
                                        $max_id = $max_id_result['max_id'] ?? 'IMG00000';
                                        
                                        $num_part = intval(substr($max_id, 3));
                                        $next_num = $num_part + 1;
                                        $new_image_id = 'IMG' . str_pad($next_num, 5, '0', STR_PAD_LEFT);
                                        
                                        $insert_stmt = $_db->prepare("INSERT INTO image (id, filename, product_id) VALUES (?, ?, ?)");
                                        $insert_stmt->execute([$new_image_id, $filename, $product_id]);
                                    }
                                    $uploaded_count++;
                                }
                            } else {
                                $error_message = 'Image file size must not exceed 2MB.';
                            }
                        } else {
                            $error_message = 'Only JPEG, PNG images are allowed.';
                        }
                    }
                }
            }

            if ($uploaded_count > 0) {
                if ($replace_image_id) {
                    $success_message = 'Image replaced successfully!';
                } else {
                    $success_message = $uploaded_count . ' image(s) uploaded successfully!';
                }
            } else {
                $success_message = 'Product updated successfully!';
            }
            
            $stmt = $_db->prepare("SELECT * FROM product WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            $stmt = $_db->prepare("SELECT * FROM image WHERE product_id = ? ORDER BY id ASC");
            $stmt->execute([$product_id]);
            $images = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            $error_message = 'Error updating product: ' . $e->getMessage();
        }
    }
}

$types_stmt = $_db->query("SELECT t.*, c.name as category_name FROM type t LEFT JOIN category c ON t.category_id = c.id ORDER BY c.name, t.name");
$types = $types_stmt->fetchAll();

include '../admin_header.php';
?>

<div class="form-container">
    <h1 class="form-title">Edit Product</h1>

    <div style="display: flex; gap: 15px; margin-bottom: 30px; flex-wrap: wrap;">
        <a href="../admin_dashboard.php" class="btn-submit btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <a href="admin_p.php" class="btn-submit">
            <i class="fas fa-list"></i> View All Products
        </a>
    </div>

    <?php if ($success_message): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" novalidate id="productForm">
        <div class="form-two-columns">
            <div>
                <div class="form-group">
                    <label class="form-label">Product Name *</label>
                    <input type="text" name="name" class="input-field" 
                        value="<?= htmlspecialchars($product['name'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <small style="color: #666; display: block; margin-top: 5px;">Format: 10 or 10.99</small>
                    <label class="form-label">Price (RM) *</label>
                    <input type="text" name="price" class="input-field" 
                        value="<?= isset($product['price']) ? number_format($product['price'], 2, '.', '') : '' ?>" 
                        required>
                </div>

                <div class="form-group">
                    <label class="form-label">Stock Quantity *</label>
                    <input type="number" name="stock" class="input-field" min="0" 
                        value="<?= $product['stock'] ?? 0 ?>" required>
                    
                    <div style="margin-top: 10px; padding: 12px; border-radius: 10px; font-size: 0.95em; font-weight: 600; text-align: center;"
                        class="<?= ($product['stock'] ?? 0) == 0 ? 'stock-zero-alert' : (($product['stock'] ?? 0) <= LOW_STOCK_THRESHOLD ? 'stock-low-alert' : 'stock-ok-alert') ?>">
                        <?php if (($product['stock'] ?? 0) == 0): ?>
                            ⚠️ Out of Stock
                        <?php elseif (($product['stock'] ?? 0) <= LOW_STOCK_THRESHOLD): ?>
                            ⚠️ Low Stock (<?= $product['stock'] ?? 0 ?> left)
                        <?php else: ?>
                            ✓ In Stock (<?= $product['stock'] ?? 0 ?> available)
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Category *</label>
                    <select name="type_id" class="input-field" required>
                        <option value="">Select Category</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= $type['id'] ?>" 
                                <?= ($type['id'] == ($product['type_id'] ?? '')) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($type['category_name'] . ' - ' . $type['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="input-field" rows="4" 
                            style="width: 100%; resize: vertical; min-height: 120px;"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div style="margin-top: 30px;">
            <h3 style="margin-bottom: 20px; color: #333; font-size: 1.3em;">
                <i class="fas fa-cloud-upload-alt"></i> Upload New Images
                <span style="font-size: 14px; color: #666; margin-left: 10px; font-weight: normal;">
                    (You can upload multiple images at once)
                </span>
            </h3>
            
            <div class="form-group">
                <input type="file" name="image[]" id="imageUpload" class="input-field" accept="image/*" multiple style="display: none;">
                
                <label for="imageUpload" class="upload-preview" style="display: block; cursor: pointer; border: 2px dashed #ccc; padding: 40px 20px; text-align: center; border-radius: 8px; background: #f9f9f9;">
                    <div style="font-size: 48px; color: #666; margin-bottom: 15px;">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <div style="color: #666; font-size: 16px; font-weight: 600;">
                        Click to upload new images
                    </div>
                    <div style="color: #999; font-size: 14px; margin-top: 8px;">
                        You can select multiple images (JPEG, PNG, max 2MB each)
                    </div>
                </label>
                
                <div id="imagePreviewsContainer" style="margin-top: 20px; display: flex; flex-wrap: wrap; gap: 15px;"></div>
            </div>
        </div>

        <div style="margin-top: 40px;">
            <h3 style="margin-bottom: 20px; color: #333; font-size: 1.3em;">
                <i class="fas fa-images"></i> Existing Product Images
                <?php if (!empty($images)): ?>
                    <span style="font-size: 14px; color: #666; margin-left: 10px; font-weight: normal;">
                        (Click "Replace" button to replace an existing image with a new one)
                    </span>
                <?php endif; ?>
            </h3>
            
            <?php if (empty($images)): ?>
                <div class="no-images-message" style="text-align: center; padding: 40px; background: #f9f9f9; border-radius: 8px;">
                    <i class="fas fa-image" style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                    <p style="color: #666; margin-bottom: 10px;">No images uploaded for this product yet.</p>
                    <small style="color: #999;">Upload images using the button above.</small>
                </div>
            <?php else: ?>
                <div class="image-grid-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 20px;">
                    <?php foreach ($images as $img): ?>
                        <div class="image-item" style="border: 1px solid #eee; border-radius: 8px; padding: 15px; text-align: center; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                            <img src="../../images/products/<?= htmlspecialchars($img['filename']) ?>" 
                                 alt="Product Image"
                                 style="width: 100%; height: 150px; object-fit: cover; border-radius: 4px; margin-bottom: 10px; cursor: pointer;"
                                 data-image-id="<?= $img['id'] ?>"
                                 data-filename="<?= htmlspecialchars($img['filename']) ?>">
                            
                            <div style="font-size: 12px; color: #666; margin-bottom: 10px; padding: 5px; background: #f5f5f5; border-radius: 4px;">
                                ID: <?= $img['id'] ?>
                            </div>
                            
                            <div style="display: flex; gap: 8px; justify-content: center;">
                                <button type="button" onclick="setReplaceImage('<?= $img['id'] ?>')" 
                                        class="btn-submit btn-edit" 
                                        style="padding: 6px 12px; font-size: 12px; background: #3498db;">
                                    <i class="fas fa-exchange-alt"></i> Replace
                                </button>
                                <a href="admin_product_edit.php?id=<?= $product_id ?>&delete_image_id=<?= $img['id'] ?>" 
                                   class="btn-submit btn-secondary" 
                                   style="padding: 6px 12px; font-size: 12px; background: #e74c3c;"
                                   onclick="return confirm('Are you sure you want to delete this image?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div style="display: flex; gap: 15px; margin-top: 40px; padding-top: 25px; border-top: 1px solid #dee2e6;">
            <button type="submit" class="btn-submit">
                <i class="fas fa-save"></i> Save Changes
            </button>
            <a href="admin_p.php" class="btn-submit btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<div id="imagePreviewModal" class="image-zoom-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 1000; justify-content: center; align-items: center;">
    <span class="close-zoom" onclick="closePreview()" style="position: absolute; top: 20px; right: 30px; color: white; font-size: 40px; cursor: pointer; z-index: 1001;">&times;</span>
    <div class="image-zoom-content" style="max-width: 90%; max-height: 90%;">
        <img id="previewedImage" src="" alt="Preview" style="max-width: 100%; max-height: 100%; border-radius: 4px;">
    </div>
</div>

<?php include '../admin_footer.php'; ?>