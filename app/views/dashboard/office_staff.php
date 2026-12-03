<?php
require_once 'config/database.php';

$pendingOrders = $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE status = 'Pending'
")->fetchColumn();

$processingOrders = $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE status = 'Processing'
")->fetchColumn();

$completedOrders = $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE status = 'Completed'
")->fetchColumn();

$activeProducts = $pdo->query("
    SELECT COUNT(*)
    FROM products
    WHERE status = 'Active'
")->fetchColumn();

// Load Report Model
require_once 'app/models/ReportModel.php';

$reportModel = new ReportModel();

// Current month date range
$dashboardFromDate = date('Y-m-01');
$dashboardToDate = date('Y-m-t');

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

// Inventory Details
$dashboardInventory = $reportModel->getInventorySummary();

include 'app/views/layouts/header.php';
?>

<div class="container">

    <?php include 'app/views/layouts/sidebar.php'; ?>

    
<div class="content owner-dashboard">

    <div class="dashboard-heading">
        <div>
            <h1>Office Staff Dashboard</h1>
            <p>Manage customer orders and inventory.</p>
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

    <a href="orders.php" class="card dashboard-card">
        <h3>Pending Orders</h3>
        <p><?= $pendingOrders; ?></p>
        <span>View pending orders →</span>
    </a>

    <a href="orders.php" class="card dashboard-card">
        <h3>Processing Orders</h3>
        <p><?= $processingOrders; ?></p>
        <span>Manage orders →</span>
    </a>

    <a href="orders.php" class="card dashboard-card">
        <h3>Completed Orders</h3>
        <p><?= $completedOrders; ?></p>
        <span>View completed orders →</span>
    </a>

    <a href="products.php" class="card dashboard-card">
        <h3>Active Products</h3>
        <p><?= $activeProducts; ?></p>
        <span>View products →</span>
    </a>

</div>
    
  <div class="owner-two-column">

    <!-- TOP-SELLING PRODUCTS -->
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

    <!-- RECENT COMPLETED ORDERS -->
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

    <!-- INVENTORY OVERVIEW -->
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

    <div class="card dashboard-section">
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
</div>

<?php include 'app/views/layouts/footer.php'; ?>