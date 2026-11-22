<?php
$path_to_root = '..';
require_once '../../base.php';
require_admin();
require_specific_admin(['super_admin', 'product_admin']);

global $_db;

const DEFAULT_IMAGE_PATH = 'image/blank.png';

$success_message = '';
$error_message = '';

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
            $_db->beginTransaction();

            $last_id = $_db->query("SELECT id FROM product ORDER BY id DESC LIMIT 1")->fetchColumn();
            if ($last_id) {
                $new_id_number = intval(substr($last_id, 3)) + 1;
                $new_id = 'PRD' . str_pad($new_id_number, 7, '0', STR_PAD_LEFT);
            } else {
                $new_id = 'PRD0000001';
            }
            
            $stmt = $_db->prepare("SELECT category_id FROM type WHERE id = ?");
            $stmt->execute([$type_id]);
            $type_data = $stmt->fetch();
            
            if (!$type_data) {
                $error_message = 'Invalid type selected.';
                $_db->rollBack();
            } else {
                $category_id = $type_data['category_id'];
                
                $upload_dir = __DIR__ . '/../../images/products/';
                
                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0755, true)) {
                        throw new Exception("Failed to create directory '$upload_dir'. Check permissions.");
                    }
                }
                
                if (!is_writable($upload_dir)) {
                    chmod($upload_dir, 0755); 
                    if (!is_writable($upload_dir)) {
                        throw new Exception("Upload directory is not writable.");
                    }
                }

                $pending_images = []; 
                $main_image_path = DEFAULT_IMAGE_PATH; 

                if (isset($_FILES['image']) && !empty($_FILES['image']['name'][0])) {
                    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
                    
                    foreach ($_FILES['image']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['image']['error'][$key] === UPLOAD_ERR_OK) {
                            $file_type = $_FILES['image']['type'][$key];
                            
                            if (in_array($file_type, $allowed_types)) {
                                if ($_FILES['image']['size'][$key] <= 2 * 1024 * 1024) { 
                                    $file_extension = pathinfo($_FILES['image']['name'][$key], PATHINFO_EXTENSION);
                                    
                                    $filename = uniqid() . '.' . $file_extension;
                                    $target_path = $upload_dir . $filename;
                                    
                                    if (move_uploaded_file($tmp_name, $target_path)) {
                                        if (empty($pending_images)) {
                                            $main_image_path = 'images/products/' . $filename;
                                        }
                                        
                                        $pending_images[] = [
                                            'filename' => $filename,
                                            'is_thumbnail' => (empty($pending_images)) ? 1 : 0
                                        ];
                                    } else {
                                        throw new Exception("Failed to move uploaded file to $target_path");
                                    }
                                } else {
                                    throw new Exception("Image file size must not exceed 2MB.");
                                }
                            } else {
                                throw new Exception("Only JPEG and PNG images are allowed.");
                            }
                        }
                    }
                }

                $stmt = $_db->prepare("INSERT INTO product (id, name, price, stock, type_id, image_path, category_id, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$new_id, $name, $price, $stock, $type_id, $main_image_path, $category_id, $description]);
                
                if (!empty($pending_images)) {
                    $max_id_stmt = $_db->query("SELECT MAX(id) as max_id FROM image");
                    $max_id_val = $max_id_stmt->fetch()['max_id'] ?? 'IMG00000';
                    $current_num = intval(substr($max_id_val, 3));

                    foreach ($pending_images as $img_data) {
                        $current_num++; 
                        $new_image_id = 'IMG' . str_pad($current_num, 5, '0', STR_PAD_LEFT);
                        
                        $insert_stmt = $_db->prepare("INSERT INTO image (id, filename, product_id, is_thumbnail) VALUES (?, ?, ?, ?)");
                        $insert_stmt->execute([$new_image_id, $img_data['filename'], $new_id, $img_data['is_thumbnail']]);
                    }
                }
                
                $_db->commit();
                $success_message = 'Product "' . htmlspecialchars($name) . '" created successfully with ID: ' . $new_id;
                $_POST = []; 
            }
        } catch (Exception $e) {
            if ($_db->inTransaction()) $_db->rollBack();
            $error_message = 'Error creating product: ' . $e->getMessage();
        }
    }
}

$types = $_db->query("SELECT t.*, c.name as category_name FROM type t LEFT JOIN category c ON t.category_id = c.id ORDER BY c.name, t.name")->fetchAll();

include '../admin_header.php';
?>

<div class="form-container">
    <h1 class="admin-title">Create New Product</h1>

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

    <form method="POST" enctype="multipart/form-data" novalidate>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <label class="form-label">Product Name *</label>
                <input type="text" name="name" class="input-field" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required placeholder="Enter product name">

                <label class="form-label">Category *</label>
                <select name="type_id" class="input-field" required>
                    <option value="">Select Category</option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= $type['id'] ?>" <?= ($_POST['type_id'] ?? '') == $type['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($type['category_name'] . ' - ' . $type['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label class="form-label">Price (RM) *</label>
                <input type="text" name="price" class="input-field" value="<?= htmlspecialchars($_POST['price'] ?? '') ?>" required placeholder="0.00">

                <label class="form-label">Stock Quantity *</label>
                <input type="number" name="stock" class="input-field" min="0" value="<?= htmlspecialchars($_POST['stock'] ?? '0') ?>" required>
            </div>

            <div>
                <label class="form-label">Description</label>
                <textarea name="description" class="input-field" rows="4" style="width: 100%; resize: vertical; min-height: 120px;" placeholder="Product description"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <div>
                <label class="form-label">Product Image</label>
                <small style="color: #666; display: block; margin-bottom: 10px;">Max size: 2MB. Allowed: JPEG, PNG.</small>
                
                <div style="margin-bottom: 20px;">
                    <input type="file" name="image[]" id="imageUpload" class="input-field" accept="image/*" multiple style="display: none;">
                    
                    <label for="imageUpload" class="upload-preview" style="display: block; cursor: pointer;">
                        <div style="width: 100%; height: 200px; border: 2px dashed #ccc; border-radius: 8px; display: flex; flex-direction: column; justify-content: center; align-items: center; background: #f9f9f9;">
                            <img id="imagePreview" src="../../<?= DEFAULT_IMAGE_PATH ?>" alt="Preview" style="max-width: 100%; max-height: 160px; object-fit: contain; display: none;"> 
                            <div id="uploadPlaceholder" style="text-align: center;">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 40px; color: #ccc; margin-bottom: 10px;"></i>
                                <div style="color: #666; font-size: 14px;">Click to upload images</div>
                            </div>
                        </div>
                    </label>
                </div>
                
                <div id="imageInfo" style="display: none; background: #f5f5f5; padding: 10px; border-radius: 4px; margin-top: 10px;">
                    <span id="fileName" style="font-size: 13px;"></span>
                </div>
                
                <div id="multiplePreviews" style="margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px;"></div>
            </div>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 20px;">
            <button type="submit" class="btn-submit btn-create">Create Product</button>
            <a href="admin_p.php" class="btn-submit btn-secondary">Cancel</a>
            <a href="../admin_dashboard.php" class="btn-submit">Back to Dashboard</a>
        </div>
    </form>
</div>

<?php include '../admin_footer.php'; ?>