<?php
$path_to_root = '..';
require_once '../../base.php';
require_admin();
require_specific_admin(['super_admin', 'product_admin']);

global $_db;

$success_message = '';
$error_message = '';

// Helper function to validate English words only (no symbols)
function validateEnglishWord($text) {
    // Allow English letters, numbers, spaces, and hyphens
    return preg_match('/^[A-Za-z0-9\s\-]+$/', $text);
}

// Handle CREATE Main Category
if (is_post() && post('action') === 'create_category') {
    $name = trim(post('name'));
    
    // Validate not empty
    if (empty($name)) {
        $error_message = 'Category name cannot be empty.';
    } 
    // Validate English words only
    elseif (!validateEnglishWord($name)) {
        $error_message = 'Category name can only contain English letters, spaces, and hyphens. No symbols or numbers allowed.';
    }
    // Validate length
    elseif (strlen($name) > 100) {
        $error_message = 'Category name is too long (maximum 100 characters).';
    }
    else {
        try {
            // Check for duplicate (case-insensitive)
            $check_stmt = $_db->prepare("SELECT COUNT(*) FROM category WHERE LOWER(name) = LOWER(?)");
            $check_stmt->execute([$name]);
            $exists = $check_stmt->fetchColumn();
            
            if ($exists > 0) {
                $error_message = 'Category "' . encode($name) . '" already exists!';
            } else {
                // Generate new ID
                $last_id = $_db->query("SELECT id FROM category ORDER BY id DESC LIMIT 1")->fetchColumn();
                if ($last_id) {
                    $number = intval(substr($last_id, 3));
                    $new_number = $number + 1;
                    $new_id = 'CAT' . str_pad($new_number, 7, '0', STR_PAD_LEFT);
                } else {
                    $new_id = 'CAT0000001';
                }
                
                $stmt = $_db->prepare("INSERT INTO category (id, name) VALUES (?, ?)");
                $stmt->execute([$new_id, $name]);
                $success_message = 'Category "' . encode($name) . '" created successfully!';
            }
        } catch (PDOException $e) {
            $error_message = 'Database error: ' . $e->getMessage();
        }
    }
    
    if (empty($error_message)) {
        redirect('admin_categories.php'); 
    }
}

// Handle UPDATE Main Category
if (is_post() && post('action') === 'update_category') {
    $id = post('id');
    $name = trim(post('name'));
    
    // Validate not empty
    if (empty($id) || empty($name)) {
        $error_message = 'Category name cannot be empty.';
    }
    // Validate English words only
    elseif (!validateEnglishWord($name)) {
        $error_message = 'Category name can only contain English letters, spaces, and hyphens. No symbols or numbers allowed.';
    }
    // Validate length
    elseif (strlen($name) > 100) {
        $error_message = 'Category name is too long (maximum 100 characters).';
    }
    else {
        try {
            // Check for duplicate (case-insensitive, excluding current)
            $check_stmt = $_db->prepare("SELECT COUNT(*) FROM category WHERE LOWER(name) = LOWER(?) AND id != ?");
            $check_stmt->execute([$name, $id]);
            $exists = $check_stmt->fetchColumn();
            
            if ($exists > 0) {
                $error_message = 'Category "' . encode($name) . '" already exists!';
            } else {
                $stmt = $_db->prepare("UPDATE category SET name = ? WHERE id = ?");
                $stmt->execute([$name, $id]);
                $success_message = 'Category updated successfully!';
            }
        } catch (PDOException $e) {
            $error_message = 'Database error: ' . $e->getMessage();
        }
    }
    
    if (empty($error_message)) {
        redirect('admin_categories.php');
    }
}

// Handle DELETE Main Category
if (get('action') === 'delete_category' && !empty(get('id'))) {
    $id = get('id');
    try {
        $check_stmt = $_db->prepare("SELECT COUNT(*) FROM type WHERE category_id = ?");
        $check_stmt->execute([$id]);
        $has_types = $check_stmt->fetchColumn();
        
        if ($has_types > 0) {
            $error_message = 'Cannot delete category because it has associated types. Delete the types first.';
        } else {
            $stmt = $_db->prepare("DELETE FROM category WHERE id = ?");
            $stmt->execute([$id]);
            $success_message = 'Category deleted successfully!';
        }
    } catch (PDOException $e) {
        $error_message = 'Error: Cannot delete category - ' . $e->getMessage();
    }
    redirect('admin_categories.php'); 
}

// Handle CREATE Type (Sub-category)
if (is_post() && post('action') === 'create_type') {
    $name = trim(post('type_name'));
    $category_id = post('category_id');
    
    // Validate not empty
    if (empty($name) || empty($category_id)) {
        $error_message = 'Type name and category cannot be empty.';
    }
    // Validate English words only
    elseif (!validateEnglishWord($name)) {
        $error_message = 'Type name can only contain English letters, spaces, and hyphens. No symbols or numbers allowed.';
    }
    // Validate length
    elseif (strlen($name) > 100) {
        $error_message = 'Type name is too long (maximum 100 characters).';
    }
    else {
        try {
            // Check for duplicate in the same category (case-insensitive)
            $check_stmt = $_db->prepare("SELECT COUNT(*) FROM type WHERE LOWER(name) = LOWER(?) AND category_id = ?");
            $check_stmt->execute([$name, $category_id]);
            $exists = $check_stmt->fetchColumn();
            
            if ($exists > 0) {
                $error_message = 'Type "' . encode($name) . '" already exists in this category!';
            } else {
                // Generate new ID
                $last_id = $_db->query("SELECT id FROM type ORDER BY id DESC LIMIT 1")->fetchColumn();
                if ($last_id) {
                    $number = intval(substr($last_id, 3));
                    $new_number = $number + 1;
                    $new_id = 'TYP' . str_pad($new_number, 7, '0', STR_PAD_LEFT);
                } else {
                    $new_id = 'TYP0000001';
                }
                
                $stmt = $_db->prepare("INSERT INTO type (id, name, category_id) VALUES (?, ?, ?)");
                $stmt->execute([$new_id, $name, $category_id]);
                $success_message = 'Type "' . encode($name) . '" created successfully!';
            }
        } catch (PDOException $e) {
            $error_message = 'Database error: ' . $e->getMessage();
        }
    }
    
    if (empty($error_message)) {
        redirect('admin_categories.php'); 
    }
}

// Handle UPDATE Type (Sub-category)
if (is_post() && post('action') === 'update_type') {
    $id = post('type_id');
    $name = trim(post('type_name'));
    $category_id = post('category_id');
    
    // Validate not empty
    if (empty($id) || empty($name) || empty($category_id)) {
        $error_message = 'Type name and category cannot be empty.';
    }
    // Validate English words only
    elseif (!validateEnglishWord($name)) {
        $error_message = 'Type name can only contain English letters, spaces, and hyphens. No symbols or numbers allowed.';
    }
    // Validate length
    elseif (strlen($name) > 100) {
        $error_message = 'Type name is too long (maximum 100 characters).';
    }
    else {
        try {
            // Check for duplicate in the same category (case-insensitive, excluding current)
            $check_stmt = $_db->prepare("SELECT COUNT(*) FROM type WHERE LOWER(name) = LOWER(?) AND category_id = ? AND id != ?");
            $check_stmt->execute([$name, $category_id, $id]);
            $exists = $check_stmt->fetchColumn();
            
            if ($exists > 0) {
                $error_message = 'Type "' . encode($name) . '" already exists in this category!';
            } else {
                $stmt = $_db->prepare("UPDATE type SET name = ?, category_id = ? WHERE id = ?");
                $stmt->execute([$name, $category_id, $id]);
                $success_message = 'Type updated successfully!';
            }
        } catch (PDOException $e) {
            $error_message = 'Database error: ' . $e->getMessage();
        }
    }
    
    if (empty($error_message)) {
        redirect('admin_categories.php');
    }
}

// Handle DELETE Type (Sub-category)
if (get('action') === 'delete_type' && !empty(get('id'))) {
    $id = get('id');
    try {
        $check_stmt = $_db->prepare("SELECT COUNT(*) FROM product WHERE type_id = ?");
        $check_stmt->execute([$id]);
        $has_products = $check_stmt->fetchColumn();
        
        if ($has_products > 0) {
            $error_message = 'Cannot delete type because it has associated products. Delete the products first.';
        } else {
            $stmt = $_db->prepare("DELETE FROM type WHERE id = ?");
            $stmt->execute([$id]);
            $success_message = 'Type deleted successfully!';
        }
    } catch (PDOException $e) {
        $error_message = 'Error: Cannot delete type - ' . $e->getMessage();
    }
    redirect('admin_categories.php'); 
}

$categories = $_db->query("SELECT * FROM category ORDER BY name ASC")->fetchAll();
$types = $_db->query("
    SELECT t.*, c.name as category_name 
    FROM type t 
    LEFT JOIN category c ON t.category_id = c.id 
    ORDER BY c.name, t.name
")->fetchAll();

include '../admin_header.php';
?>

<div class="form-container">
    <h1 class="admin-title">Category & Type Management</h1>

    <?php if($success_message): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i>
            <?= encode($success_message) ?>
        </div>
    <?php endif; ?>
    
    <?php if($error_message): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle"></i>
            <?= encode($error_message) ?>
        </div>
    <?php endif; ?>

    <div class="section-category-main">
        <h3 style="color: #28a745; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-folder"></i> Main Categories
        </h3>
        
        <div class="add-form-container">
            <h4 class="list-title" style="display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-plus-circle"></i> Add New Category
            </h4>
            <form method="POST" style="display: flex; gap: 15px; align-items: flex-end;" onsubmit="return validateCategoryForm(this)">
                <input type="hidden" name="action" value="create_category">
                <div style="flex: 1;">
                    <label class="form-label">Category Name</label>
                    <input type="text" name="name" class="input-field input-lg" 
                            placeholder="Enter main category name" 
                            pattern="[A-Za-z0-9\s\-]+"
                            title="Only English letters, numbers, spaces and hyphens are allowed"
                            required>
                    <div class="validation-hint" style="font-size: 0.85em; color: #666; margin-top: 5px;">
                        <i class="fas fa-info-circle"></i> Only English letters allowed.
                    </div>
                </div>
                <button type="submit" class="btn-submit" style="background-color: #28a745; padding: 12px 25px; font-size: 1.1em;">
                    <i class="fas fa-plus"></i> Add Category
                </button>
            </form>
        </div>

        <?php if (empty($categories)): ?>
            <div style="text-align: center; padding: 20px; color: #666;">
                <i class="fas fa-folder-open" style="font-size: 2em; margin-bottom: 10px; display: block; color: #bdc3c7;"></i>
                <p>No main categories found. Create your first category above.</p>
            </div>
        <?php else: ?>
            <div style="display: grid; gap: 15px;">
                <?php foreach ($categories as $cat): ?>
                    <div class="category-list-item">
                        <div style="flex: 1;">
                            <div class="list-title">
                                <?= encode($cat['name']) ?>
                            </div>
                            <div style="color: #666; font-size: 0.9em;">
                                ID: <?= encode($cat['id']) ?>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <form method="POST" style="margin: 0; display: flex; gap: 10px; align-items: center;" onsubmit="return validateCategoryForm(this)">
                                <input type="hidden" name="action" value="update_category">
                                <input type="hidden" name="id" value="<?= encode($cat['id']) ?>">
                                <input type="text" 
                                       name="name" 
                                       value="<?= encode($cat['name']) ?>" 
                                       pattern="[A-Za-z\s\-]+"
                                       title="Only English letters allowed"
                                       required 
                                       style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; min-width: 200px;">
                                <button type="submit" class="btn-submit btn-edit" style="font-size: 0.9em;">
                                    <i class="fas fa-save"></i> Save
                                </button>
                            </form>
                            
                            <a href="admin_categories.php?action=delete_category&id=<?= urlencode($cat['id']) ?>" 
                               class="btn-submit btn-delete"
                               style="text-decoration: none; font-size: 0.9em;"
                               onclick="return confirm('Are you sure you want to delete this category? All associated types will also be deleted.')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="section-category-sub">
        <h3 style="color: #ffc107; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-tag"></i> Types (Sub-categories)
        </h3>
        
        <div class="add-form-container">
            <h4 class="list-title" style="display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-plus-circle"></i> Add New Type
            </h4>
            <form method="POST" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 15px; align-items: flex-end;" onsubmit="return validateTypeForm(this)">
                <input type="hidden" name="action" value="create_type">
                <div>
                    <label class="form-label">Type Name</label>
                    <input type="text" name="type_name" class="input-field" 
                           placeholder="Enter type name" 
                           pattern="[A-Za-z\s\-]+"
                           title="Only English letters allowed"
                           required style="padding: 12px 15px;">
                    <div class="validation-hint" style="font-size: 0.85em; color: #666; margin-top: 5px;">
                        <i class="fas fa-info-circle"></i> Only English letters allowed.
                    </div>
                </div>
                <div>
                    <label class="form-label">Under Category</label>
                    <select name="category_id" class="input-field" required style="padding: 12px 15px;">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= encode($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-submit" style="background-color: #ffc107; color: #000; padding: 12px 25px; font-size: 1.1em;">
                    <i class="fas fa-plus"></i> Add Type
                </button>
            </form>
        </div>

        <?php if (empty($types)): ?>
            <div style="text-align: center; padding: 20px; color: #666;">
                <i class="fas fa-tags" style="font-size: 2em; margin-bottom: 10px; display: block; color: #bdc3c7;"></i>
                <p>No types found. Create your first type above.</p>
            </div>
        <?php else: ?>
            <div style="display: grid; gap: 15px;">
                <?php foreach ($types as $type): ?>
                    <div class="type-list-item">
                        <div style="flex: 1;">
                            <div class="list-title">
                                <?= encode($type['name']) ?>
                            </div>
                            <div style="color: #666; font-size: 0.9em;">
                                ID: <?= encode($type['id']) ?> | 
                                Category: <?= encode($type['category_name']) ?>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <form method="POST" style="margin: 0; display: flex; gap: 10px; align-items: center;" onsubmit="return validateTypeForm(this)">
                                <input type="hidden" name="action" value="update_type">
                                <input type="hidden" name="type_id" value="<?= encode($type['id']) ?>">
                                
                                <input type="text" 
                                       name="type_name" 
                                       value="<?= encode($type['name']) ?>" 
                                       pattern="[A-Za-z\s\-]+"
                                       title="Only English letters, spaces, and hyphens are allowed"
                                       required 
                                       style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; min-width: 150px;">
                                
                                <select name="category_id" required style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; min-width: 150px;">
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $type['category_id'] ? 'selected' : '' ?>>
                                            <?= encode($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <button type="submit" class="btn-submit" style="background-color: #ffc107; color: #000; padding: 8px 15px; font-size: 0.9em;">
                                    <i class="fas fa-save"></i> Save
                                </button>
                            </form>
                            
                            <a href="admin_categories.php?action=delete_type&id=<?= urlencode($type['id']) ?>" 
                               class="btn-submit btn-delete"
                               style="text-decoration: none; font-size: 0.9em;"
                               onclick="return confirm('Are you sure you want to delete this type?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div style="display: flex; gap: 15px; margin-top: 30px; flex-wrap: wrap;">
        <a href="admin_dashboard.php" class="btn-submit btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <a href="admin_p.php" class="btn-submit" style="background-color: #17a2b8;">
            <i class="fas fa-box"></i> View Products
        </a>
    </div>
</div>

<?php include '../admin_footer.php'; ?>