<?php

require_once __DIR__ . '/../../config/database.php';

class OrderModel
{
    private $pdo;

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;
    }

    /**
     * Fetch all orders with customer and encoder information.
     */

public function getAllOrders($filters = [])
{
    $sql = "
        SELECT
            o.*,
            COALESCE(NULLIF(o.customer_name, ''), c.customer_name) AS customer_name,
            COALESCE(NULLIF(o.contact_number, ''), c.contact_number) AS contact_number,
            u.full_name AS encoder_name
        FROM orders o
        JOIN customers c
            ON o.customer_id = c.customer_id
        LEFT JOIN users u
            ON o.encoded_by = u.user_id
        WHERE 1=1
    ";

    $params = [];

    // Search by Order ID or Customer Name
    if (!empty($filters['search'])) {

        $search = trim($filters['search']);
        $orderSearch = preg_replace('/^(#?ORD-)/i', '', $search);

        $sql .= "
            AND (
                COALESCE(NULLIF(o.customer_name, ''), c.customer_name) LIKE ?
                OR CAST(o.order_id AS CHAR) LIKE ?
            )
        ";

        $params[] = '%' . $search . '%';
        $params[] = '%' . $orderSearch . '%';
    }

    // Filter by order status
    if (!empty($filters['status'])) {
        $sql .= " AND o.status = ?";
        $params[] = $filters['status'];
    }

    // Filter by order source
    if (!empty($filters['source'])) {
        $sql .= " AND o.order_source = ?";
        $params[] = $filters['source'];
    }

    // Filter by starting date
    if (!empty($filters['date_from'])) {
        $sql .= " AND o.created_at >= ?";
        $params[] = $filters['date_from'] . ' 00:00:00';
    }

    // Filter by ending date
    if (!empty($filters['date_to'])) {
        $sql .= " AND o.created_at <= ?";
        $params[] = $filters['date_to'] . ' 23:59:59';
    }

    $sql .= " ORDER BY o.created_at DESC";

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

    /**
     * Fetch one order by ID.
     */
    public function getOrderById($order_id)
    {
       $sql = "
    SELECT
        o.*,
        c.customer_name,
        c.contact_number,
        c.email,
        c.address AS customer_address,
        u.full_name AS encoder_name
    FROM orders o
    JOIN customers c
        ON o.customer_id = c.customer_id
    LEFT JOIN users u
        ON o.encoded_by = u.user_id
    WHERE o.order_id = ?
";
        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            $order_id
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch all items belonging to an order.
     */
    public function getOrderItems($order_id)
    {
        $sql = "
            SELECT
                od.order_detail_id,
                od.order_id,
                od.product_id,
                od.quantity,
                od.unit_price,
                od.subtotal,
                p.product_name,
                p.unit
            FROM order_details od
            JOIN products p
                ON od.product_id = p.product_id
            WHERE od.order_id = ?
            ORDER BY od.order_detail_id ASC
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            $order_id
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new order and its order details.
     */
   public function createOrder(
    $customer_id,
    $order_source,
    $remarks,
    $product_ids,
    $quantities,
    $encoded_by,
    $customer_name = null,
    $contact_number = null
)
   {
        $allowedSources = [
            'Website',
            'Messenger',
            'Viber',
            'Phone',
            'Email',
            'Walk-in'
        ];

        if (!in_array($order_source, $allowedSources)) {
            throw new Exception(
                "Invalid order source."
            );
        }

        if (empty($product_ids) || empty($quantities)) {
            throw new Exception(
                "Please add at least one product."
            );
        }

        try {

            $this->pdo->beginTransaction();

            /*
             * Validate customer.
             */
            $customerStmt = $this->pdo->prepare("
                SELECT customer_id
                FROM customers
                WHERE customer_id = ?
            ");

            $customerStmt->execute([
                $customer_id
            ]);

            if (!$customerStmt->fetchColumn()) {

                throw new Exception(
                    "Selected customer does not exist."
                );
            }

            /*
             * Create the main order.
             */
   $sql = "
    INSERT INTO orders
    (
        customer_id,
        customer_name,
        contact_number,
        order_source,
        remarks,
        status,
        total_amount,
        encoded_by
    )
    VALUES (?, ?, ?, ?, ?, 'Pending', 0.00, ?)
";

$stmt = $this->pdo->prepare($sql);

$stmt->execute([
    $customer_id,
    $customer_name,
    $contact_number,
    $order_source,
    $remarks,
    $encoded_by
]);

$order_id = $this->pdo->lastInsertId();
            
            $total_amount = 0;
            $item_count = 0;

            /*
             * Track products already added to prevent
             * duplicate product lines.
             */
            $addedProducts = [];

            /*
             * Add each product to order_details.
             */
            foreach ($product_ids as $index => $product_id) {

    // Skip rows where no product was selected.
    if ($product_id === '' || $product_id === null) {
        continue;
    }

    // Product ID must be a valid positive integer.
    $validatedProductId = filter_var(
        $product_id,
        FILTER_VALIDATE_INT
    );

    if ($validatedProductId === false || $validatedProductId <= 0) {
        throw new Exception("Please select a valid product.");
    }

    $product_id = $validatedProductId;

    // Quantity must be a whole number greater than zero.
    $rawQty = $quantities[$index] ?? '';

    if (
        !is_scalar($rawQty) ||
        !preg_match('/^[1-9][0-9]*$/', (string)$rawQty)
    ) {
        throw new Exception(
            "Product quantities must be whole boxes greater than zero."
        );
    }

    $qty = (int)$rawQty;
                
                /*
                 * Prevent duplicate product entries.
                 */
                if (in_array($product_id, $addedProducts)) {

                    throw new Exception(
                        "A product cannot be selected more than once in the same order."
                    );
                }

                /*
                 * Get the active product and current selling price.
                 */
               
                $pStmt = $this->pdo->prepare("
                    SELECT
                        p.selling_price,
                        (
                            SELECT COALESCE(SUM(ib.quantity_remaining), 0)
                            FROM inventory_batches ib
                            WHERE ib.product_id = p.product_id
                              AND ib.status = 'Available'
                        ) AS current_stock
                    FROM products p
                    WHERE p.product_id = ?
                      AND p.status = 'Active'
                ");

                $pStmt->execute([$product_id]);

                $product = $pStmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new Exception(
                        "Selected product does not exist or is inactive."
                    );
                }

                $unit_price = (float) $product['selling_price'];
                $current_stock = (float) $product['current_stock'];

                if ($qty > $current_stock) {
                    throw new Exception(
                        "Insufficient stock for " .
                        "Product ID: " . $product_id .
                        ". Available: " . $current_stock .
                        ", requested: " . $qty . "."
                    );
                }


                $subtotal = $qty * (float)$unit_price;

                $total_amount += $subtotal;

                $item_count++;

                $dStmt = $this->pdo->prepare("
                    INSERT INTO order_details
                    (
                        order_id,
                        product_id,
                        quantity,
                        unit_price,
                        subtotal
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                $dStmt->execute([
                    $order_id,
                    $product_id,
                    $qty,
                    $unit_price,
                    $subtotal
                ]);

                $addedProducts[] = $product_id;
            }

            /*
             * Prevent empty orders.
             */
            if ($item_count === 0) {

                throw new Exception(
                    "Please add at least one valid product with a quantity greater than zero."
                );
            }

            /*
             * Update final order total.
             */
            $uStmt = $this->pdo->prepare("
                UPDATE orders
                SET total_amount = ?
                WHERE order_id = ?
            ");

            $uStmt->execute([
                $total_amount,
                $order_id
            ]);

            $this->pdo->commit();

            return $order_id;

        } catch (Exception $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }
    
        /**
     * Move a Pending order to Processing.
     */
    public function updateStatus($order_id, $status)
    {
        if ($status !== 'Processing') {
            throw new Exception("Invalid order status update.");
        }

        $stmt = $this->pdo->prepare("
            UPDATE orders
            SET status = ?
            WHERE order_id = ?
              AND status = 'Pending'
        ");

        $stmt->execute([
            $status,
            $order_id
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception(
                "Order could not be moved to Processing. Please check its current status."
            );
        }

        return true;
    }
}