<?php

require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/InventoryController.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../services/EmailService.php';

class OrderController
{
    private $orderModel;
    private $inventoryController;
    private $emailService;
    private $pdo;

    public function __construct()
    {
        global $pdo;

        $this->pdo = $pdo;
        $this->orderModel = new OrderModel();
        $this->inventoryController = new InventoryController();
        $this->emailService = new EmailService();
    }

    private function checkPermission($allowedRoles)
    {
        $role = $_SESSION['user']['role_name'] ?? '';

        if (!in_array($role, $allowedRoles)) {
            die("Unauthorized Operation: Your access profile restricts this action.");
        }
    }

    public function handleRequest()
    {
        $action = $_GET['action'] ?? 'index';

        switch ($action) {

            /*
            |--------------------------------------------------------------------------
            | CREATE ORDER
            |--------------------------------------------------------------------------
            */
            case 'create':

                $this->checkPermission(['Owner', 'Office Staff', 'Bookkeeper']);

                if ($_SERVER['REQUEST_METHOD'] == 'POST') {

                    $customer_id = intval($_POST['customer_id'] ?? 0);

                    if ($customer_id <= 0) {
                        $_SESSION['order_error'] = "Please select a customer.";
                        header("Location: orders.php?action=create");
                        exit;
                    }

                    $encoded_by = ($_POST['order_source'] == 'Website')
                        ? null
                        : ($_SESSION['user']['user_id'] ?? 1);

                    try {

                        $this->orderModel->createOrder(
                            $customer_id,
                            $_POST['order_source'],
                            $_POST['remarks'],
                            $_POST['product_id'],
                            $_POST['quantity'],
                            $encoded_by
                        );

                        header("Location: orders.php");
                        exit;

                    } catch (Exception $e) {

                        $_SESSION['order_error'] = $e->getMessage();
                    }
                }

                $products = $this->pdo->query("
                    SELECT *
                    FROM products
                    WHERE status='Active'
                ")->fetchAll(PDO::FETCH_ASSOC);

                $customers = $this->pdo->query("
                    SELECT *
                    FROM customers
                    ORDER BY customer_name ASC
                ")->fetchAll(PDO::FETCH_ASSOC);

                include 'app/views/orders/create.php';
                break;


            /*
            |--------------------------------------------------------------------------
            | VIEW ORDER
            |--------------------------------------------------------------------------
            */
            case 'view':

                $order_id = intval($_GET['id']);

                $order = $this->orderModel->getOrderById($order_id);

                if (!$order) {
                    die("Order not found.");
                }

                $items = $this->orderModel->getOrderItems($order_id);

                include 'app/views/orders/view.php';
                break;


            /*
            |--------------------------------------------------------------------------
            | PROCESS ORDER
            |--------------------------------------------------------------------------
            | Allowed transition:
            | Pending -> Processing
            |--------------------------------------------------------------------------
            */
            case 'processing':

                $this->checkPermission(['Owner', 'Office Staff', 'Bookkeeper']);

                $id = intval($_GET['id']);

                $order = $this->orderModel->getOrderById($id);

                if (!$order) {
                    die("Order not found.");
                }

                if ($order['status'] !== 'Pending') {

                    $_SESSION['order_error'] =
                        "Only Pending orders can be moved to Processing.";

                    header("Location: orders.php?action=view&id=" . $id);
                    exit;
                }

              $this->orderModel->updateStatus($id, 'Processing');

// Send customer email notification
$updatedOrder = $this->orderModel->getOrderById($id);

$emailSent = $this->emailService->sendStatusUpdate(
    $updatedOrder,
    'Processing'
);

$_SESSION['success'] =
    "Order has been moved to Processing.";

if (!$emailSent) {
    $_SESSION['success'] .=
        " However, the email notification could not be sent.";
}

                header("Location: orders.php?action=view&id=" . $id);
                exit;


            /*
            |--------------------------------------------------------------------------
            | COMPLETE ORDER
            |--------------------------------------------------------------------------
            | Allowed transition:
            | Processing -> Completed
            |
            | FIFO inventory deduction happens here.
            |--------------------------------------------------------------------------
            */
            case 'complete':

                $this->checkPermission(['Owner', 'Office Staff', 'Bookkeeper']);

                $id = intval($_GET['id']);

                $order = $this->orderModel->getOrderById($id);

                if (!$order) {
                    die("Order not found.");
                }

                /*
                 * Prevent double inventory deduction.
                 */
                if ($order['status'] === 'Completed') {

                    $_SESSION['order_error'] =
                        "This order has already been completed.";

                    header("Location: orders.php?action=view&id=" . $id);
                    exit;
                }

                /*
                 * Prevent skipping the Processing stage.
                 */
                if ($order['status'] !== 'Processing') {

                    $_SESSION['order_error'] =
                        "Only Processing orders can be completed.";

                    header("Location: orders.php?action=view&id=" . $id);
                    exit;
                }

                try {

                    /*
                     * FIFO deduction is performed first.
                     * If there is insufficient stock,
                     * consumeFIFO() throws an exception and
                     * automatically rolls back its transaction.
                     */
                    $this->inventoryController->consumeFIFO($id);
                    
                    // Send customer email notification after FIFO transaction commits
$updatedOrder = $this->orderModel->getOrderById($id);

$emailSent = $this->emailService->sendStatusUpdate(
    $updatedOrder,
    'Completed'
);


                    $_SESSION['success'] =
                        "Order completed successfully and inventory has been deducted using FIFO.";
                    
                    if (!$emailSent) {
    $_SESSION['success'] .=
        " However, the email notification could not be sent.";
}

                } catch (Exception $e) {

                    $_SESSION['order_error'] =
                        "FIFO Core Error: " . $e->getMessage();
                }

                header("Location: orders.php?action=view&id=" . $id);
                exit;


case 'cancel':

    $this->checkPermission(['Owner', 'Office Staff']);

    $id = isset($_GET['id'])
        ? (int) $_GET['id']
        : 0;

    if ($id <= 0) {
        $_SESSION['order_error'] = "Invalid order ID.";
        header("Location: orders.php");
        exit;
    }

    try {

        /*
         * This method now handles both inventory restoration
         * and the order status update in one transaction.
         */
        $originalStatus =
            $this->inventoryController
                ->cancelOrderAndRestoreInventory($id);
        
        // Send customer email notification after cancellation transaction commits
$updatedOrder = $this->orderModel->getOrderById($id);

$emailSent = $this->emailService->sendStatusUpdate(
    $updatedOrder,
    'Cancelled'
);

       if ($originalStatus === 'Completed') {

    $_SESSION['success'] =
        "Order cancelled successfully. "
        . "FIFO inventory has been restored.";

} else {

    $_SESSION['success'] =
        "Order cancelled successfully.";
}

if (!$emailSent) {
    $_SESSION['success'] .=
        " However, the email notification could not be sent.";
}

    } catch (Exception $e) {

        $_SESSION['order_error'] = $e->getMessage();
    }

    header("Location: orders.php?action=view&id=" . $id);
    exit;

            /*
            |--------------------------------------------------------------------------
            | DEFAULT
            |--------------------------------------------------------------------------
            */
           
default:
    $filters = [
        'search'    => $_GET['search'] ?? '',
        'status'    => $_GET['status'] ?? '',
        'source'    => $_GET['source'] ?? '',
        'date_from' => $_GET['date_from'] ?? '',
        'date_to'   => $_GET['date_to'] ?? ''
    ];

    $orders = $this->orderModel->getAllOrders($filters);

    include 'app/views/orders/index.php';
    break;

        }
    }
}