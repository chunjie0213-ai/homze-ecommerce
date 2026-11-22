<?php
$path_to_root = '..';
require_once '../../base.php';

if (!is_super_admin()) {
    redirect('../admin_dashboard.php');
}

global $_db;

if (is_post()) {
    $action = post('action');
    
    if ($action === 'add_admin') {
        $username = trim(post('username'));
        $email = trim(post('email'));
        $password = post('password');
        $role = post('role');
        $super_admin_password = post('super_admin_password'); // For super admin verification
        
        // Simple validation
        $errors = [];
        
        if (empty($username)) {
            $errors['username'] = "Please enter username";
        }
        
        if (empty($email)) {
            $errors['email'] = "Please enter email";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Please enter a valid email address";
        }
        
        if (empty($password)) {
            $errors['password'] = "Please enter password";
        } else {
            // Password security validation
            if (strlen($password) < 8) {
                $errors['password'] = "Password must be at least 8 characters long";
            }
            if (!preg_match('/[A-Z]/', $password)) {
                $errors['password'] = "Password must contain at least one uppercase letter";
            }
            if (!preg_match('/[a-z]/', $password)) {
                $errors['password'] = "Password must contain at least one lowercase letter";
            }
            if (!preg_match('/[0-9]/', $password)) {
                $errors['password'] = "Password must contain at least one number";
            }
            if (!preg_match('/[^A-Za-z0-9]/', $password)) {
                $errors['password'] = "Password must contain at least one special character";
            }
        }
        
        if (empty($role)) {
            $errors['role'] = "Please select role";
        } elseif ($role === 'super_admin') {
            // Verify CURRENT super admin password for creating super admin
            if (empty($super_admin_password)) {
                $errors['super_admin_password'] = "Super admin password is required to create a super admin";
            } else {
                // Get CURRENT super admin's password for verification
                $current_admin_id = current_user()['id'];
                $stmt = $_db->prepare("SELECT password FROM user WHERE id = ? AND usertype = 'super_admin'");
                $stmt->execute([$current_admin_id]);
                $current_super_admin = $stmt->fetch();
                
                if (!$current_super_admin || !password_verify($super_admin_password, $current_super_admin['password'])) {
                    $errors['super_admin_password'] = "Invalid super admin password";
                }
            }
        }
        
        // Check for duplicate username
        if (empty($errors['username'])) {
            $stmt = $_db->prepare("SELECT id FROM user WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors['username'] = "Username already exists";
            }
        }
        
        // Check for duplicate email
        if (empty($errors['email'])) {
            $stmt = $_db->prepare("SELECT id FROM user WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors['email'] = "Email already exists";
            }
        }
        
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $_db->prepare("INSERT INTO user (username, email, password, usertype) VALUES (?, ?, ?, ?)");
                $stmt->execute([$username, $email, $hashed_password, $role]);
                $_SESSION['success'] = "Admin added successfully!";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Failed to add admin: " . $e->getMessage();
            }
        } else {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data'] = [
                'username' => $username,
                'email' => $email,
                'role' => $role
            ];
        }
    } elseif ($action === 'delete_admin') {
        $admin_id = post('admin_id');
        $current_id = current_user()['id'];
        
        if ($admin_id != $current_id) {
            try {
                $stmt = $_db->prepare("DELETE FROM user WHERE id = ? AND usertype IN ('super_admin', 'admin', 'product_admin')");
                $stmt->execute([$admin_id]);
                $_SESSION['success'] = "Admin deleted successfully!";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Failed to delete admin.";
            }
        } else {
            $_SESSION['error'] = "You cannot delete your own account!";
        }
    } elseif ($action === 'edit_admin') {
        $admin_id = post('admin_id');
        $username = trim(post('username'));
        $email = trim(post('email'));
        $password = post('password');
        $role = post('role');
        $super_admin_password = post('super_admin_password'); // For role change verification
        
        // Simple validation
        $errors = [];
        
        if (empty($username)) {
            $errors['username'] = "Please enter username";
        }
        
        if (empty($email)) {
            $errors['email'] = "Please enter email";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Please enter a valid email address";
        }
        
        if (empty($role)) {
            $errors['role'] = "Please select role";
        }
        
        // Check password if provided
        if (!empty($password)) {
            // Password security validation
            if (strlen($password) < 8) {
                $errors['password'] = "Password must be at least 8 characters long";
            }
            if (!preg_match('/[A-Z]/', $password)) {
                $errors['password'] = "Password must contain at least one uppercase letter";
            }
            if (!preg_match('/[a-z]/', $password)) {
                $errors['password'] = "Password must contain at least one lowercase letter";
            }
            if (!preg_match('/[0-9]/', $password)) {
                $errors['password'] = "Password must contain at least one number";
            }
            if (!preg_match('/[^A-Za-z0-9]/', $password)) {
                $errors['password'] = "Password must contain at least one special character";
            }
        }
        
        // Check for duplicate username (excluding current admin)
        if (empty($errors['username'])) {
            $stmt = $_db->prepare("SELECT id FROM user WHERE username = ? AND id != ?");
            $stmt->execute([$username, $admin_id]);
            if ($stmt->fetch()) {
                $errors['username'] = "Username already exists";
            }
        }
        
        // Check for duplicate email (excluding current admin)
        if (empty($errors['email'])) {
            $stmt = $_db->prepare("SELECT id FROM user WHERE email = ? AND id != ?");
            $stmt->execute([$email, $admin_id]);
            if ($stmt->fetch()) {
                $errors['email'] = "Email already exists";
            }
        }
        
        // Check if role is being changed to super_admin
        if (empty($errors['role'])) {
            $stmt = $_db->prepare("SELECT usertype FROM user WHERE id = ?");
            $stmt->execute([$admin_id]);
            $current_admin = $stmt->fetch();
            
            if ($current_admin && $current_admin['usertype'] !== $role && $role === 'super_admin') {
                // Require CURRENT super admin password verification for role upgrade
                if (empty($super_admin_password)) {
                    $errors['super_admin_password'] = "Super admin password is required to change role to super admin";
                } else {
                    // Get CURRENT super admin's password for verification
                    $current_admin_id = current_user()['id'];
                    $stmt = $_db->prepare("SELECT password FROM user WHERE id = ? AND usertype = 'super_admin'");
                    $stmt->execute([$current_admin_id]);
                    $current_super_admin = $stmt->fetch();
                    
                    if (!$current_super_admin || !password_verify($super_admin_password, $current_super_admin['password'])) {
                        $errors['super_admin_password'] = "Invalid super admin password";
                    }
                }
            }
        }
        
        if (empty($errors)) {
            try {
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $_db->prepare("UPDATE user SET username = ?, email = ?, password = ?, usertype = ? WHERE id = ?");
                    $stmt->execute([$username, $email, $hashed_password, $role, $admin_id]);
                } else {
                    $stmt = $_db->prepare("UPDATE user SET username = ?, email = ?, usertype = ? WHERE id = ?");
                    $stmt->execute([$username, $email, $role, $admin_id]);
                }
                $_SESSION['success'] = "Admin updated successfully!";
                // Clear any stored edit ID from session after successful update
                if (isset($_SESSION['edit_id'])) {
                    unset($_SESSION['edit_id']);
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Failed to update admin: " . $e->getMessage();
            }
        } else {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data'] = [
                'username' => $username,
                'email' => $email,
                'role' => $role
            ];
            // Store the edit ID in session so we stay in edit mode
            $_SESSION['edit_id'] = $admin_id;
        }
    }
    redirect('admin_users.php');
}

$admins = $_db->query("SELECT * FROM user WHERE usertype IN ('super_admin', 'admin', 'product_admin') ORDER BY usertype, username")->fetchAll();

$edit_admin = null;
$edit_id = null;

// Check for edit ID in both GET parameter and session
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
} elseif (isset($_SESSION['edit_id'])) {
    $edit_id = $_SESSION['edit_id'];
}

if ($edit_id) {
    $stmt = $_db->prepare("SELECT * FROM user WHERE id = ? AND usertype IN ('super_admin', 'admin', 'product_admin')");
    $stmt->execute([$edit_id]);
    $edit_admin = $stmt->fetch();
}

include '../admin_header.php';
?>

<div class="form-container">
    <h1 class="admin-title">Admin Management</h1>
    
    <div style="display: flex; gap: 15px; margin-bottom: 30px;">
        <a href="../admin_dashboard.php" class="btn-submit btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i> <?= $_SESSION['success'] ?>
            <?php unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['error'] ?>
            <?php unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <div class="card" style="margin-bottom: 30px;">
        <h2>
            <i class="fas fa-user-plus"></i> 
            <?= $edit_admin ? 'Edit Admin Profile' : 'Add New Admin' ?>
            <?php if ($edit_admin): ?>
                <a href="admin_users.php" class="btn-submit btn-secondary" style="float: right; font-size: 0.8em;">
                    <i class="fas fa-times"></i> Cancel Edit
                </a>
            <?php endif; ?>
        </h2>
        <form method="post" class="form-row" id="adminForm">
            <input type="hidden" name="action" value="<?= $edit_admin ? 'edit_admin' : 'add_admin' ?>">
            <?php if ($edit_admin): ?>
                <input type="hidden" name="admin_id" value="<?= $edit_admin['id'] ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="input-field" 
                    value="<?= 
                        $edit_admin ? htmlspecialchars($edit_admin['username']) : 
                        (isset($_SESSION['form_data']['username']) ? htmlspecialchars($_SESSION['form_data']['username']) : '')
                    ?>"
                    placeholder="Enter Username"
                    autocomplete="off">
                <?php if (isset($_SESSION['form_errors']['username'])): ?>
                    <div class="field-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['form_errors']['username'] ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="input-field" 
                    value="<?= 
                        $edit_admin ? htmlspecialchars($edit_admin['email']) : 
                        (isset($_SESSION['form_data']['email']) ? htmlspecialchars($_SESSION['form_data']['email']) : '')
                    ?>"
                    placeholder="Enter Email"
                    autocomplete="off">
                <?php if (isset($_SESSION['form_errors']['email'])): ?>
                    <div class="field-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['form_errors']['email'] ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="input-field" id="password"
                    placeholder="<?= $edit_admin ? 'Enter new password (optional)' : 'Enter Password' ?>"
                    autocomplete="new-password">
                <?php if ($edit_admin): ?>
                    <small style="color: #666; font-size: 0.7em;">Leave blank to keep current password</small>
                <?php endif; ?>
                <?php if (isset($_SESSION['form_errors']['password'])): ?>
                    <div class="field-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['form_errors']['password'] ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label>Role</label>
                <select name="role" class="input-field" id="roleSelect">
                    <option value="">Select Role</option>
                    <option value="product_admin" 
                        <?= ($edit_admin && $edit_admin['usertype'] === 'product_admin') || 
                            (isset($_SESSION['form_data']['role']) && $_SESSION['form_data']['role'] === 'product_admin') ? 'selected' : '' ?>>
                        Product Admin
                    </option>
                    <option value="super_admin" 
                        <?= ($edit_admin && $edit_admin['usertype'] === 'super_admin') || 
                            (isset($_SESSION['form_data']['role']) && $_SESSION['form_data']['role'] === 'super_admin') ? 'selected' : '' ?>>
                        Super Admin
                    </option>
                    <?php if ($edit_admin && !in_array($edit_admin['usertype'], ['super_admin', 'admin', 'product_admin'])): ?>
                        <option value="<?= $edit_admin['usertype'] ?>" selected>
                            <?= ucfirst(str_replace('_', ' ', $edit_admin['usertype'])) ?>
                        </option>
                    <?php endif; ?>
                </select>
                <?php if (isset($_SESSION['form_errors']['role'])): ?>
                    <div class="field-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['form_errors']['role'] ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="form-group" id="superAdminPasswordField" style="display: none;">
                <label>Super Admin Verification Password</label>
                <input type="password" name="super_admin_password" class="input-field"
                    placeholder="Enter your super admin password"
                    autocomplete="off">
                <?php if (isset($_SESSION['form_errors']['super_admin_password'])): ?>
                    <div class="field-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['form_errors']['super_admin_password'] ?>
                    </div>
                <?php endif; ?>
                <small style="color: #666;">
                    You need to enter <strong>YOUR OWN</strong> super admin password to create/edit a super admin
                </small>
            </div>
            
            <div class="form-group" style="align-self: flex-end;">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-<?= $edit_admin ? 'save' : 'plus' ?>"></i> 
                    <?= $edit_admin ? 'Update Admin' : 'Add Admin' ?>
                </button>
            </div>
        </form>
    </div>
    
    <div class="admin-table-container">
        <h2><i class="fas fa-users-cog"></i> Existing Admins</h2>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($admins)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 30px;">
                            No admins found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($admins as $admin): ?>
                        <?php
                        $is_current_user = $admin['id'] == current_user()['id'];
                        $is_super = $admin['usertype'] === 'super_admin' || $admin['usertype'] === 'admin';
                        ?>
                        <tr>
                            <td>#<?= $admin['id'] ?></td>
                            <td>
                                <?= htmlspecialchars($admin['username']) ?>
                                <?php if ($is_current_user): ?>
                                    <span class="badge badge-primary">You</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($admin['email']) ?></td>
                            <td>
                                <span class="role-badge <?= $is_super ? 'role-super' : 'role-product' ?>">
                                    <?= get_admin_role_display($admin['usertype']) ?>
                                </span>
                            </td>
                            <td><?= date('Y-m-d H:i', strtotime($admin['created_at'])) ?></td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <a href="?edit_id=<?= $admin['id'] ?>" class="btn-submit btn-edit">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    
                                    <?php if (!$is_current_user): ?>
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_admin">
                                            <input type="hidden" name="admin_id" value="<?= $admin['id'] ?>">
                                            <button type="submit" class="btn-submit btn-delete" 
                                                    onclick="return confirm('Are you sure you want to delete this admin?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php 
// Clear form errors and data after displaying
unset($_SESSION['form_errors']);
unset($_SESSION['form_data']);
?>

<?php include '../admin_footer.php'; ?>