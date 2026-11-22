<?php
$path_to_root = '.';
require_once '../base.php';
require_admin();
require_specific_admin(['super_admin']);

global $_db;

// Get totals
$total_sales = $_db->query("SELECT SUM(total_amount) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$total_orders = $_db->query("SELECT COUNT(*) FROM orders WHERE status != 'cancelled'")->fetchColumn();

// 1. Top 5 Selling Products
$top_products = $_db->query("
    SELECT p.name, SUM(op.quantity) as total_sold
    FROM order_products op
    JOIN product p ON op.product_id = p.id
    JOIN orders o ON op.order_id = o.id
    WHERE o.status != 'cancelled'
    GROUP BY op.product_id, p.name
    ORDER BY total_sold DESC
    LIMIT 5
")->fetchAll();

// 2. Monthly Orders (Last 6 months)
$monthly_orders = $_db->query("
    SELECT 
        DATE_FORMAT(created_at, '%b') as month,
        DATE_FORMAT(created_at, '%Y-%m') as month_num,
        COUNT(*) as order_count
    FROM orders 
    WHERE status != 'cancelled'
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month_num DESC
    LIMIT 6
")->fetchAll();

include 'admin_header.php';
?>

<div class="form-container">
    <h1 class="admin-title">Sales Reports</h1>
    
    <div style="margin: 20px 0;">
        <a href="admin_dashboard.php" class="btn-submit">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 30px; text-align: center;">
        <h3><i class="fas fa-chart-line"></i> Total Stats</h3>
        <div style="display: flex; justify-content: center; gap: 50px; margin-top: 15px;">
            <div style="padding: 15px;">
                <div style="font-size: 2em; font-weight: bold; color: #000000ff;"><?= $total_orders ?: 0 ?></div>
                <div style="color: #666;">Total Orders</div>
            </div>
            <div style="padding: 15px;">
                <div style="font-size: 2em; font-weight: bold; color: #0c195aff;">RM <?= number_format($total_sales ?: 0, 2) ?></div>
                <div style="color: #666;">Total Revenue</div>
            </div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <div style="background: white; padding: 20px; border-radius: 10px; border: 1px solid #ddd;">
            <h3><i class="fas fa-trophy"></i> Top 5 Products</h3>
            <div style="height: 300px; position: relative;">
                <canvas id="topProductsChart"></canvas>
                <?php if (empty($top_products)): ?>
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: #999; text-align: center;">
                    <i class="fas fa-chart-pie fa-2x"></i><br>
                    No sales data
                </div>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: 20px;">
                <h4 style="margin-bottom: 10px; color: #666;">Product Sales List</h4>
                <?php if (empty($top_products)): ?>
                    <p style="color: #999; text-align: center;">No sales data</p>
                <?php else: ?>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
                        <?php foreach ($top_products as $index => $product): ?>
                        <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee;">
                            <div>
                                <span style="font-weight: bold; color: #333;"><?= $index + 1 ?>. </span>
                                <span><?= htmlspecialchars($product['name']) ?></span>
                            </div>
                            <div style="font-weight: bold; color: #000000ff;">
                                <?= $product['total_sold'] ?> 
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div style="background: white; padding: 20px; border-radius: 10px; border: 1px solid #ddd;">
            <h3><i class="fas fa-calendar-alt"></i> Monthly Orders</h3>
            <div style="height: 300px; position: relative;">
                <canvas id="monthlyOrdersChart"></canvas>
                <?php if (empty($monthly_orders)): ?>
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: #999; text-align: center;">
                    <i class="fas fa-chart-line fa-2x"></i><br>
                    No monthly data
                </div>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: 20px;">
                <h4 style="margin-bottom: 10px; color: #666;">Monthly Orders List</h4>
                <?php if (empty($monthly_orders)): ?>
                    <p style="color: #999; text-align: center;">No monthly data</p>
                <?php else: ?>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
                        <?php foreach (array_reverse($monthly_orders) as $month): ?>
                        <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee;">
                            <div style="font-weight: bold; color: #333;">
                                <?= htmlspecialchars($month['month']) ?>
                            </div>
                            <div style="font-weight: bold; color: #000000ff;">
                                <?= $month['order_count'] ?> orders
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Pass PHP data to JS
    window.salesReportData = {
        topProducts: <?= json_encode($top_products) ?>,
        monthlyOrders: <?= json_encode($monthly_orders) ?>
    };
</script>

<?php include 'admin_footer.php'; ?>