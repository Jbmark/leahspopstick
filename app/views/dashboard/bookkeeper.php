<?php
require_once 'config/database.php';

$totalExpenses = $pdo->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM expenses
")->fetchColumn();

$totalSales = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM orders
    WHERE status = 'Completed'
")->fetchColumn();

$completedOrders = $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE status = 'Completed'
")->fetchColumn();

$pendingOrders = $pdo->query("
    SELECT COUNT(*)
    FROM orders
    WHERE status = 'Pending'
")->fetchColumn();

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

// Recent Completed Orders
$dashboardRecentOrders = $reportModel->getRecentTransactions();

// Expenses This Month
$dashboardExpenses = $reportModel->getExpensesForPeriod(
    $dashboardFromDate,
    $dashboardToDate
);

// Orders Overview
$dashboardOrderSummary = $reportModel->getOrderStatusSummary(
    $dashboardFromDate,
    $dashboardToDate
);

include 'app/views/layouts/header.php';
?>

<div class="container">

    <?php include 'app/views/layouts/sidebar.php'; ?>

<div class="content owner-dashboard">

    <div class="dashboard-heading">
        <div>
            <h1>Bookkeeper Dashboard</h1>
            <p>Manage expenses and reports.</p>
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

    <a href="reports.php" class="card dashboard-card">
        <h3>Total Sales</h3>
        <p>₱<?= number_format($totalSales, 2); ?></p>
        <span>View financial reports →</span>
    </a>

    <a href="expenses.php" class="card dashboard-card">
        <h3>Total Expenses</h3>
        <p>₱<?= number_format($totalExpenses, 2); ?></p>
        <span>View expenses ledger →</span>
    </a>

    <a href="reports.php" class="card dashboard-card">
        <h3>Completed Orders</h3>
        <p><?= $completedOrders; ?></p>
        <span>View reports →</span>
    </a>

    <a href="reports.php" class="card dashboard-card">
        <h3>Pending Orders</h3>
        <p><?= $pendingOrders; ?></p>
        <span>View reports →</span>
    </a>

</div>
    
   <div class="owner-two-column">

    <!-- SALES TREND -->
    <div class="card dashboard-section owner-chart-card">
        <h2>Sales Trend</h2>
        <p>Completed sales for the current month</p>

        <div style="height: 300px;">
            <canvas id="bookkeeperSalesChart"></canvas>
        </div>
    </div>

    <!-- EXPENSE MONITORING -->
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

</div> <!-- CLOSE FIRST ROW -->

<div class="owner-two-column"> <!-- OPEN SECOND ROW -->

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
       
</div>

</div>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const bookkeeperSalesLabels = <?= json_encode(array_column($dashboardTrend, 'sale_date')); ?>;
const bookkeeperSalesData = <?= json_encode(array_map('floatval', array_column($dashboardTrend, 'total'))); ?>;

const bookkeeperSalesCanvas = document.getElementById('bookkeeperSalesChart');

new Chart(bookkeeperSalesCanvas, {
    type: 'line',
    data: {
        labels: bookkeeperSalesLabels,
        datasets: [{
            label: 'Sales (₱)',
            data: bookkeeperSalesData,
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

    </div>

</div>

<?php include 'app/views/layouts/footer.php'; ?>