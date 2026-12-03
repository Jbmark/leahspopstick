
<?php
require_once 'config/database.php';

// Active Products
$totalProducts = $pdo->query("
    SELECT COUNT(*)
    FROM products
    WHERE status = 'Active'
")->fetchColumn();

// Total Orders
$totalOrders = $pdo->query("
    SELECT COUNT(*)
    FROM orders
")->fetchColumn();

// All-Time Completed Sales
$totalSales = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE status = 'Completed'
")->fetchColumn();

// Sales Today
$todaySales = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE status = 'Completed'
    AND DATE(completed_at) = CURDATE()
")->fetchColumn();

// Sales This Week (Monday to Sunday)
$weeklySales = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE status = 'Completed'
    AND completed_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
    AND completed_at < DATE_ADD(
        DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY),
        INTERVAL 7 DAY
    )
")->fetchColumn();

// Sales This Month
$monthlySales = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE status = 'Completed'
    AND completed_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    AND completed_at < DATE_ADD(
        DATE_FORMAT(CURDATE(), '%Y-%m-01'),
        INTERVAL 1 MONTH
    )
")->fetchColumn();

// Total Recorded Expenses
$totalExpenses = $pdo->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM expenses
")->fetchColumn();

// Sales Less Recorded Expenses
$salesLessExpenses = $totalSales - $totalExpenses;

// Inventory Summary
$inventorySummary = $pdo->query("
    SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(stock.current_stock), 0) AS total_stock,
        SUM(
            CASE
                WHEN COALESCE(stock.current_stock, 0) > 0
                AND COALESCE(stock.current_stock, 0) <= p.reorder_level
                THEN 1 ELSE 0
            END
        ) AS low_stock,
        SUM(
            CASE
                WHEN COALESCE(stock.current_stock, 0) = 0
                THEN 1 ELSE 0
            END
        ) AS out_of_stock,
        SUM(
            CASE
                WHEN COALESCE(stock.current_stock, 0) > p.reorder_level
                THEN 1 ELSE 0
            END
        ) AS in_stock
    FROM products p
    LEFT JOIN (
        SELECT
            product_id,
            SUM(quantity_remaining) AS current_stock
        FROM inventory_batches
        WHERE status = 'Available'
        GROUP BY product_id
    ) stock ON p.product_id = stock.product_id
    WHERE p.status = 'Active'
")->fetch(PDO::FETCH_ASSOC);

$totalStock = $inventorySummary['total_stock'];
$lowStock = $inventorySummary['low_stock'];
$outOfStock = $inventorySummary['out_of_stock'];
$inStock = $inventorySummary['in_stock'];

// Recent Completed Orders
$recentCompletedOrders = $pdo->query("
    SELECT
        order_id,
        customer_name,
        completed_at,
        total_amount
    FROM orders
    WHERE status = 'Completed'
    ORDER BY completed_at DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Load Report Model
require_once 'app/models/ReportModel.php';

$reportModel = new ReportModel();

// Current month date range
$dashboardFromDate = date('Y-m-01');
$dashboardToDate = date('Y-m-t');

// Sales Trend
$dashboardTrend = $reportModel->getTrendForPeriod(
    $dashboardFromDate,
    $dashboardToDate,
    'monthly'
);

// Top-Selling Products
$dashboardBestSelling = $reportModel->getBestSellingProducts(
    $dashboardFromDate,
    $dashboardToDate
);

// Orders Overview
$dashboardOrderSummary = $reportModel->getOrderStatusSummary(
    $dashboardFromDate,
    $dashboardToDate
);

// Recent Completed Orders
$dashboardRecentOrders = $reportModel->getRecentTransactions();

// Expenses This Month
$dashboardExpenses = $reportModel->getExpensesForPeriod(
    $dashboardFromDate,
    $dashboardToDate
);

// Inventory Details
$dashboardInventory = $reportModel->getInventorySummary();

include 'app/views/layouts/header.php';

?>

<div class="container">
    <?php include 'app/views/layouts/sidebar.php'; ?>

    <div class="content owner-dashboard">

    <div class="dashboard-heading">
        <div>
            <h1>Owner Dashboard</h1>

            <p>
                Welcome, <?= htmlspecialchars($_SESSION['user']['full_name']); ?>
            </p>
        </div>

        <a
            href="/public/shop/index.php"
            class="visit-shop-btn dashboard-visit-shop"
            target="_blank"
            rel="noopener noreferrer"
        >
            <span aria-hidden="true">🛍</span>
            <span>Visit Shop</span>
        </a>
    </div>
        
      
<div class="cards quick-overview-grid owner-summary-grid">

    <a href="products.php" class="card dashboard-card">
        <h3>Active Products</h3>
        <p><?= $totalProducts; ?></p>
        <span>View products →</span>
    </a>

    <a href="orders.php" class="card dashboard-card">
        <h3>Total Orders</h3>
        <p><?= $totalOrders; ?></p>
        <span>Manage orders →</span>
    </a>

    <a href="reports.php" class="card dashboard-card">
        <h3>Today's Sales</h3>
        <p>₱<?= number_format($todaySales, 2); ?></p>
        <span>View reports →</span>
    </a>
    
    <a href="reports.php" class="card dashboard-card">
        <h3>This Month's Sales</h3>
        <p>₱<?= number_format($monthlySales, 2); ?></p>
        <span>View reports →</span>
    </a>

    <a href="expenses.php" class="card dashboard-card">
        <h3>Total Recorded Expenses</h3>
        <p>₱<?= number_format($totalExpenses, 2); ?></p>
        <span>View expenses →</span>
    </a>

</div>
        
        <div class="card dashboard-section owner-chart-card">
    <h2>Sales Trend</h2>
    <p>Completed sales for the current month</p>

    <div style="height: 300px;">
        <canvas id="ownerSalesChart"></canvas>
    </div>
</div>
        
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const ownerSalesLabels = <?= json_encode(array_column($dashboardTrend, 'sale_date')); ?>;
const ownerSalesData = <?= json_encode(array_map('floatval', array_column($dashboardTrend, 'total'))); ?>;

const ownerSalesCanvas = document.getElementById('ownerSalesChart');

new Chart(ownerSalesCanvas, {
    type: 'line',
    data: {
        labels: ownerSalesLabels,
        datasets: [{
            label: 'Sales (₱)',
            data: ownerSalesData,
            borderWidth: 2,
            tension: 0.3,
            fill: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>
        
        <div class="owner-two-column">
        
     <div class="card dashboard-section">
    <h2>Top-Selling Products</h2>
    <p>Product sales for the current month</p>

    <div style="overflow-x: auto;">
        <table class="owner-data-table">
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Unit</th>
                    <th>Quantity Sold</th>
                    <th>Total Sales</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($dashboardBestSelling)): ?>
                    <?php foreach ($dashboardBestSelling as $product): ?>
                        <tr>
                            <td><?= htmlspecialchars($product['product_name']); ?></td>
                            <td><?= htmlspecialchars($product['unit']); ?></td>
                            <td><?= number_format($product['total_quantity_sold']); ?></td>
                            <td>₱<?= number_format($product['total_sales'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">No product sales recorded this month.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
        
        <!-- ORDERS OVERVIEW -->
<div class="card dashboard-section owner-orders-card">

    <div class="owner-orders-header">
        <h3>Orders Overview</h3>
        <p>Order status summary for the current month</p>
    </div>

    <div class="owner-kpi-grid order-status-grid">

        <div class="card">
            <h3>Total Orders</h3>
            <p><?= number_format((int) $dashboardOrderSummary['total_orders']); ?></p>
        </div>

        <div class="card">
            <h3>Pending</h3>
            <p style="color: #F9A825;">
                <?= number_format((int) $dashboardOrderSummary['pending_orders']); ?>
            </p>
        </div>

        <div class="card">
            <h3>Processing</h3>
            <p style="color: #0288D1;">
                <?= number_format((int) $dashboardOrderSummary['processing_orders']); ?>
            </p>
        </div>

        <div class="card">
            <h3>Completed</h3>
            <p style="color: #2E7D32;">
                <?= number_format((int) $dashboardOrderSummary['completed_orders']); ?>
            </p>
        </div>

        <div class="card">
            <h3>Cancelled</h3>
            <p style="color: #C62828;">
                <?= number_format((int) $dashboardOrderSummary['cancelled_orders']); ?>
            </p>
        </div>

    </div>
</div>
            </div>
        
        <div class="owner-two-column">
        
        <div class="card dashboard-section">
    <h2>Recent Completed Orders</h2>
    <p>Latest completed customer orders</p>

    <div style="overflow-x: auto;">
        <table class="owner-data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Completed Date</th>
                    <th>Total Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($dashboardRecentOrders)): ?>
                    <?php foreach ($dashboardRecentOrders as $order): ?>
                        <tr>
                            <td>#<?= htmlspecialchars($order['order_id']); ?></td>
                            <td><?= htmlspecialchars($order['customer_name']); ?></td>
                            <td><?= htmlspecialchars($order['completed_at']); ?></td>
                            <td>₱<?= number_format($order['total_amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">No completed orders found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
        
        
        <div class="card dashboard-section">
    <h2>Expense Monitoring</h2>
    <p>Recorded expenses for the current month</p>

    <div style="overflow-x: auto;">
        <table class="owner-data-table">
            <thead>
                <tr>
                    <th>Expense Name</th>
                    <th>Category</th>
                    <th>Expense Date</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($dashboardExpenses)): ?>
                    <?php foreach ($dashboardExpenses as $expense): ?>
                        <tr>
                            <td><?= htmlspecialchars($expense['expense_name']); ?></td>
                            <td><?= htmlspecialchars($expense['category']); ?></td>
                            <td><?= htmlspecialchars($expense['expense_date']); ?></td>
                            <td>₱<?= number_format($expense['amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">No recorded expenses this month.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
            
            </div>
        
        
        <?php
$totalInventoryProducts = count($dashboardInventory);
$totalInventoryStock = 0;
$inventoryInStock = 0;
$inventoryLowStock = 0;
$inventoryOutOfStock = 0;

foreach ($dashboardInventory as $item) {
    $stock = (int) $item['current_stock'];
    $reorder = (int) $item['reorder_level'];

    $totalInventoryStock += $stock;

    if ($stock === 0) {
        $inventoryOutOfStock++;
    } elseif ($stock <= $reorder) {
        $inventoryLowStock++;
    } else {
        $inventoryInStock++;
    }
}
?>

<div class="card dashboard-section" style="display: block; width: 100%; grid-column: 1 / -1; clear: both; box-sizing: border-box;">
    <h2>Inventory Overview</h2>
    <p>Current stock levels of active products</p>

  <div class="owner-kpi-grid">
        <div class="card">
            <h3>Active Products</h3>
            <p><?= number_format($totalInventoryProducts); ?></p>
        </div>

        <div class="card">
            <h3>Total Stock</h3>
            <p><?= number_format($totalInventoryStock); ?></p>
        </div>

        <div class="card">
            <h3>In Stock</h3>
            <p><?= number_format($inventoryInStock); ?></p>
        </div>

        <div class="card">
            <h3>Low Stock</h3>
            <p><?= number_format($inventoryLowStock); ?></p>
        </div>

        <div class="card">
            <h3>Out of Stock</h3>
            <p><?= number_format($inventoryOutOfStock); ?></p>
        </div>
    </div>

    <div style="overflow-x: auto;">
        <table class="owner-data-table">
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Unit</th>
                    <th>Current Stock</th>
                    <th>Reorder Level</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($dashboardInventory)): ?>
                    <?php foreach ($dashboardInventory as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['product_name']); ?></td>
                            <td><?= htmlspecialchars($item['unit']); ?></td>
                            <td><?= number_format($item['current_stock']); ?></td>
                            <td><?= number_format($item['reorder_level']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">No inventory records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
        

    </div>
</div>

<?php include 'app/views/layouts/footer.php'; ?>