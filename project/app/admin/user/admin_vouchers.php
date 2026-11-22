<?php
$path_to_root = '..';
require_once '../../base.php';
require_admin();

require_specific_admin(['super_admin']);

global $_db;



// Handle create voucher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_voucher'])) {
    $code = strtoupper(trim($_POST['code']));
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $discount_amount = (float)$_POST['discount_amount'];
    $min_spend = (float)$_POST['min_spend'];
    $valid_from = $_POST['valid_from'] ? $_POST['valid_from'] : null;
    $valid_until = $_POST['valid_until'] ? $_POST['valid_until'] : null;
    
    // 1. Code Validation (Server-side)
    // Must be Alphanumeric (Letters + Numbers), no spaces
    if (!preg_match('/^(?=.*[A-Z])(?=.*\d)[A-Z0-9]+$/', $code)) {
        temp('danger', "Voucher Code must contain BOTH letters and numbers (e.g. SAVE50), and no spaces/symbols.");
        redirect('admin_vouchers.php');
    }

    //  2. Amount Validation (Server-side)
    // Integers Only
    if (floor($min_spend) != $min_spend || floor($discount_amount) != $discount_amount) {
         temp('danger', "Minimum Spend and Discount Amount must be whole numbers (Integers).");
         redirect('admin_vouchers.php');
    }
    // Min Values
    if ($min_spend < 50) {
         temp('danger', "Minimum Spend must be at least RM 50.");
         redirect('admin_vouchers.php');
    }
    if ($discount_amount < 1) {
         temp('danger', "Discount Amount must be at least RM 1.");
         redirect('admin_vouchers.php');
    }

    // 3. Date Validation
    if ($valid_from && $valid_until && strtotime($valid_until) <= strtotime($valid_from)) {
         temp('danger', "Valid Until date must be later than Valid From date.");
         redirect('admin_vouchers.php');
    }

    // 4. Ratio Validation
    // Validation: Discount cannot exceed 20% of Minimum Spend
    $max_allowed_discount = $min_spend * 0.2;
    if ($discount_amount > $max_allowed_discount) {
        temp('danger', "Discount Amount (RM$discount_amount) cannot exceed 20% of Minimum Spend (RM$min_spend). Max allowed: RM" . number_format($max_allowed_discount, 2));
        redirect('admin_vouchers.php');
    }
    
    try {
        // Generate new voucher ID
        $stmt = $_db->query("SELECT id FROM vouchers WHERE id LIKE 'VOU%' ORDER BY id DESC LIMIT 1");
        $highest = $stmt->fetchColumn();
        
        if ($highest) {
            // Extract number from VOU003 -> 3, then increment
            $num = (int)substr($highest, 3) + 1;
        } else {
            $num = 1;
        }
        
        $voucher_id = 'VOU' . str_pad($num, 3, '0', STR_PAD_LEFT);
        
        // Insert with generated ID
        $stmt = $_db->prepare("
            INSERT INTO vouchers (id, code, name, description, discount_amount, min_spend, valid_from, valid_until)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$voucher_id, $code, $name, $description, $discount_amount, $min_spend, $valid_from, $valid_until]);
        temp('success', "Voucher created successfully with ID: $voucher_id");
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            temp('danger', 'Voucher code already exists');
        } else {
            temp('danger', 'Error creating voucher: ' . $e->getMessage());
        }
    }
    redirect('admin_vouchers.php');
}

// Handle delete voucher
if (isset($_GET['delete'])) {
    $id = trim($_GET['delete']);
    
    // Log for debugging
    error_log("Delete request received. ID: '$id', Empty: " . (empty($id) ? 'YES' : 'NO'));
    
    if (empty($id)) {
        temp('danger', 'Invalid voucher ID');
        redirect('admin_vouchers.php');
        exit;
    }
    
    try {
        // Check if voucher exists first
        $check_stmt = $_db->prepare("SELECT code, id FROM vouchers WHERE id = ?");
        $check_stmt->execute([$id]);
        $voucher = $check_stmt->fetch();
        
        if (!$voucher) {
            temp('danger', "Voucher with ID '$id' not found");
            redirect('admin_vouchers.php');
            exit;
        }
        
        // Delete all user_vouchers associated with this voucher
        $stmt = $_db->prepare("DELETE FROM user_vouchers WHERE voucher_id = ?");
        $deleted_users = $stmt->execute([$id]);
        
        // Delete the voucher itself
        $stmt = $_db->prepare("DELETE FROM vouchers WHERE id = ?");
        $result = $stmt->execute([$id]);
        
        if ($result && $stmt->rowCount() > 0) {
            temp('success', "Voucher '{$voucher['code']}' (ID: {$voucher['id']}) deleted successfully");
        } else {
            temp('danger', "Voucher could not be deleted. Rows affected: " . $stmt->rowCount());
        }
    } catch (PDOException $e) {
        temp('danger', 'Error deleting voucher: ' . $e->getMessage());
    }
    
    redirect('admin_vouchers.php');
    exit;
}

// Handle assign voucher to users only (non-members)
if (isset($_POST['assign_to_users'])) {
    $voucher_id = trim($_POST['voucher_id']);
    
    // Verify voucher exists
    $voucher_check = $_db->prepare("SELECT id, code FROM vouchers WHERE id = ?");
    $voucher_check->execute([$voucher_id]);
    $voucher = $voucher_check->fetch();
    
    if (!$voucher) {
        temp('danger', 'Voucher not found');
        redirect('admin_vouchers.php');
    }
    
// Get all users who are NOT deleted (Including Members)
    $users = $_db->query("
        SELECT id 
        FROM user 
        WHERE usertype = 'user' AND deleted_at IS NULL
    ")->fetchAll();
    
    $assigned = 0;
    foreach ($users as $user) {
        // Check if user already has this voucher
        $check = $_db->prepare("SELECT id FROM user_vouchers WHERE user_id = ? AND voucher_id = ?");
        $check->execute([$user['id'], $voucher_id]);
        
        if (!$check->fetch()) {
            $stmt = $_db->prepare("INSERT INTO user_vouchers (user_id, voucher_id, status) VALUES (?, ?, 'active')");
            $stmt->execute([$user['id'], $voucher_id]);
            $assigned++;
        }
    }
    
    temp('success', "✅ Voucher '{$voucher['code']}' assigned to $assigned user(s)");
    redirect('admin_vouchers.php');
}

// Handle assign voucher to members only
if (isset($_POST['assign_to_members'])) {
    $voucher_id = trim($_POST['voucher_id']);
    
    // Verify voucher exists
    $voucher_check = $_db->prepare("SELECT id, code FROM vouchers WHERE id = ?");
    $voucher_check->execute([$voucher_id]);
    $voucher = $voucher_check->fetch();
    
    if (!$voucher) {
        temp('danger', 'Voucher not found');
        redirect('admin_vouchers.php');
    }
    
    // Get all users who ARE members AND NOT deleted
    $users = $_db->query("
        SELECT u.id 
        FROM user u 
        INNER JOIN members m ON u.id = m.user_id 
        WHERE u.usertype = 'user' AND u.deleted_at IS NULL
    ")->fetchAll();
    
    $assigned = 0;
    foreach ($users as $user) {
        // Check if user already has this voucher
        $check = $_db->prepare("SELECT id FROM user_vouchers WHERE user_id = ? AND voucher_id = ?");
        $check->execute([$user['id'], $voucher_id]);
        
        if (!$check->fetch()) {
            $stmt = $_db->prepare("INSERT INTO user_vouchers (user_id, voucher_id, status) VALUES (?, ?, 'active')");
            $stmt->execute([$user['id'], $voucher_id]);
            $assigned++;
        }
    }
    
    temp('success', "✅ Voucher '{$voucher['code']}' assigned to $assigned member(s)");
    redirect('admin_vouchers.php');
}

// Fetch all vouchers
$stmt = $_db->query("
    SELECT 
        v.id,
        v.code,
        v.name,
        v.description,
        v.discount_amount,
        v.min_spend,
        v.valid_from,
        v.valid_until,
        COUNT(DISTINCT uv.user_id) as total_users,
        COUNT(CASE WHEN uv.status = 'used' THEN 1 END) as times_used
    FROM vouchers v
    LEFT JOIN user_vouchers uv ON v.id = uv.voucher_id
    GROUP BY v.id, v.code, v.name, v.description, v.discount_amount, v.min_spend, v.valid_from, v.valid_until
    ORDER BY v.id DESC
");
$vouchers = $stmt->fetchAll();

include '../admin_header.php';
?>

<style>
.vouchers-container {
    max-width: 1400px;
    margin: 0 auto;
}

.create-voucher-form {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-weight: 600;
    margin-bottom: 5px;
    color: #333;
}

.form-group input,
.form-group textarea {
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.form-group textarea {
    resize: vertical;
    min-height: 80px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.btn-create {
    padding: 12px 30px;
    background: #33397d;
    color: white;
    border: none;
    border-radius: 6px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-create:hover {
    background: #252a5a;
}

.vouchers-table {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    overflow: hidden;
}

.vouchers-table table {
    width: 100%;
    border-collapse: collapse;
}

.vouchers-table th {
    background: #33397d;
    color: white;
    padding: 15px;
    text-align: left;
    font-weight: 600;
}

.vouchers-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
}

.voucher-code {
    font-family: 'Courier New', monospace;
    font-weight: bold;
    color: #33397d;
    font-size: 16px;
}

.status-badge {
    padding: 5px 12px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
}

.status-active {
    background: #d4edda;
    color: #155724;
}

.status-expired {
    background: #f8d7da;
    color: #721c24;
}

.status-upcoming {
    background: #d1ecf1;
    color: #0c5460;
}

.btn-delete {
    padding: 6px 12px;
    background: #dc3545;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
}

.btn-delete:hover {
    background: #c82333;
}

.btn-assign {
    padding: 6px 12px;
    background: #28a745;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
    margin-right: 5px;
}

.btn-assign:hover {
    background: #218838;
}
</style>

<div class="vouchers-container">
    <h1 class="admin-title">Manage Vouchers</h1>

    <!-- Create Voucher Form -->
    <div class="create-voucher-form">
        <h2 style="margin-top: 0; color: #33397d;">Create New Voucher</h2>
        <form method="POST" id="createVoucherForm">
            <div class="form-grid">
                <div class="form-group">
                    <label>Voucher Code *</label>
                    <input type="text" id="voucherCode" name="code" required placeholder="e.g., SAVE50" style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase()">
                </div>
                
                <div class="form-group">
                    <label>Voucher Name *</label>
                    <input type="text" name="name" required placeholder="e.g., RM50 Off">
                </div>
                
                <div class="form-group full-width">
                    <label>Description</label>
                    <textarea name="description" placeholder="Save big on orders over RM100"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Discount Amount (RM) *</label>
                    <input type="number" name="discount_amount" step="1" min="1" required placeholder="50" inputmode="numeric">
                </div>
                
                <div class="form-group">
                    <label>Minimum Spend (RM)</label>
                    <input type="number" name="min_spend" step="1" min="50" value="50" placeholder="50" inputmode="numeric">
                </div>
                
                <div class="form-group">
                    <label>Valid From</label>
                    <input type="datetime-local" name="valid_from">
                </div>
                
                <div class="form-group">
                    <label>Valid Until</label>
                    <input type="datetime-local" name="valid_until">
                </div>
            </div>
            
            <!-- Validation Warning Message -->
            <div id="discountWarning" style="display:none; padding: 10px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 5px; margin-top: 10px; color: #856404;">
                ⚠️ <strong>Warning:</strong> <span id="warningText"></span>
            </div>
            
            <button type="submit" name="create_voucher" class="btn-create" id="submitBtn">
                <i class="fas fa-plus"></i> Create Voucher
            </button>
        </form>
        

    </div>

    <!-- Vouchers List -->
    <div class="vouchers-table">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Discount</th>
                    <th>Min Spend</th>
                    <th>Valid Period</th>
                    <th>Status</th>
                    <th>Usage</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($vouchers)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px; color: #999;">
                            No vouchers created yet
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($vouchers as $voucher): ?>
                        <?php
                        // Determine status
                        $now = new DateTime();
                        $status = 'active';
                        $status_text = 'Active';
                        
                        if ($voucher['valid_from'] && new DateTime($voucher['valid_from']) > $now) {
                            $status = 'upcoming';
                            $status_text = 'Upcoming';
                        } elseif ($voucher['valid_until'] && new DateTime($voucher['valid_until']) < $now) {
                            $status = 'expired';
                            $status_text = 'Expired';
                        }
                        ?>
                        <tr>
                            <td><span class="voucher-code"><?= htmlspecialchars($voucher['code']) ?></span></td>
                            <td><?= htmlspecialchars($voucher['name']) ?></td>
                            <td><strong>RM <?= number_format($voucher['discount_amount'], 2) ?></strong></td>
                            <td>RM <?= number_format($voucher['min_spend'], 2) ?></td>
                            <td>
                                <?php if ($voucher['valid_from'] || $voucher['valid_until']): ?>
                                    <?php if ($voucher['valid_from']): ?>
                                        <?= date('d M Y', strtotime($voucher['valid_from'])) ?><br>
                                        <small style="color: #666;"><?= date('H:i:s', strtotime($voucher['valid_from'])) ?></small>
                                    <?php else: ?>
                                        Anytime
                                    <?php endif; ?>
                                    <br><span style="color: #999;">to</span><br>
                                    <?php if ($voucher['valid_until']): ?>
                                        <?= date('d M Y', strtotime($voucher['valid_until'])) ?><br>
                                        <small style="color: #666;"><?= date('H:i:s', strtotime($voucher['valid_until'])) ?></small>
                                    <?php else: ?>
                                        No expiry
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color: #999;">No time limit</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?= $status ?>">
                                    <?= $status_text ?>
                                </span>
                            </td>
                            <td>
                                <?= $voucher['total_users'] ?> user(s)<br>
                                <small style="color: #666;"><?= $voucher['times_used'] ?> times used</small>
                            </td>
                            <td>
                                <form method="POST" style="display: inline-block; margin-right: 5px;">
                                    <input type="hidden" name="voucher_id" value="<?= htmlspecialchars($voucher['id']) ?>">
                                    <button type="submit" name="assign_to_users" class="btn-assign" style="background: #17a2b8;" onclick="return confirm('Assign voucher <?= htmlspecialchars($voucher['code']) ?> to ALL users (including Members)?');" title="Assign to all users">
                                        <i class="fas fa-user"></i> Assign to Users
                                    </button>
                                </form>
                                <form method="POST" style="display: inline-block; margin-right: 5px;">
                                    <input type="hidden" name="voucher_id" value="<?= htmlspecialchars($voucher['id']) ?>">
                                    <button type="submit" name="assign_to_members" class="btn-assign" style="background: #ffc107; color: #333;" onclick="return confirm('Assign voucher <?= htmlspecialchars($voucher['code']) ?> to all MEMBERS?');" title="Assign to members only">
                                        <i class="fas fa-crown"></i> Assign to Members
                                    </button>
                                </form>
                                <button type="button" class="btn-delete" 
                                        onclick="if(confirm('Delete voucher <?= htmlspecialchars($voucher['code']) ?>? This will remove it from all users.')) { window.location.href='admin_vouchers.php?delete=<?= urlencode($voucher['id']) ?>'; }">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../admin_footer.php'; ?>