<?php

require_once __DIR__ . '/../../config/database.php';

class InventoryBatch
{
    private $pdo;

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;
    }

    /**
     * Get all inventory batches.
     * Oldest batches appear first for easy FIFO monitoring.
     */
   
public function getAllBatches($filters = [])
{
    $sql = "
        SELECT
            ib.*,
            p.product_name
        FROM inventory_batches ib
        JOIN products p
            ON ib.product_id = p.product_id
        WHERE 1 = 1
    ";

    $params = [];

    // Search batch number or product name.
    if (!empty($filters['search'])) {
        $sql .= "
            AND (
                ib.batch_number LIKE ?
                OR p.product_name LIKE ?
            )
        ";

        $search = '%' . $filters['search'] . '%';
        $params[] = $search;
        $params[] = $search;
    }

    // Filter by batch status.
    if (!empty($filters['status'])) {
        $sql .= " AND ib.status = ?";
        $params[] = $filters['status'];
    }

    // Filter by received date.
    if (!empty($filters['date_from'])) {
        $sql .= " AND ib.date_received >= ?";
        $params[] = $filters['date_from'];
    }

    if (!empty($filters['date_to'])) {
        $sql .= " AND ib.date_received <= ?";
        $params[] = $filters['date_to'];
    }

    // Preserve oldest-first batch ordering.
    $sql .= "
        ORDER BY ib.date_received ASC, ib.batch_id ASC
    ";

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    /**
     * Add a new inventory batch.
     */
    public function addBatch(
        $product_id,
        $batch_number,
        $qty,
        $date_received
    ) {
        $qty = (float)$qty;

        if ($qty <= 0) {
            throw new Exception(
                "Quantity received must be greater than zero."
            );
        }

        $sql = "
            INSERT INTO inventory_batches
            (
                product_id,
                batch_number,
                quantity_received,
                quantity_remaining,
                date_received,
                status
            )
            VALUES (?, ?, ?, ?, ?, 'Available')
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            $product_id,
            $batch_number,
            $qty,
            $qty,
            $date_received
        ]);
    }

    /**
     * Get available batches for FIFO deduction.
     *
     * Oldest date_received is consumed first.
     */
    public function getAvailableBatches($product_id)
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM inventory_batches
            WHERE product_id = ?
            AND quantity_remaining > 0
            AND status = 'Available'
            ORDER BY date_received ASC, batch_id ASC
        ");

        $stmt->execute([
            $product_id
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get current stock per active finished product.
     */
    
public function getCurrentStock($filters = [])
{
    $sql = "
        SELECT
            p.product_id,
            p.product_name,
            p.description,
            p.image,
            p.selling_price,
            p.reorder_level,
            p.unit,
            COALESCE(SUM(ib.quantity_remaining), 0) AS current_stock
        FROM products p
        LEFT JOIN inventory_batches ib
            ON p.product_id = ib.product_id
            AND ib.status = 'Available'
        WHERE p.status = 'Active'
    ";

    $params = [];

    // Search by product name.
    if (!empty($filters['search'])) {
        $sql .= " AND p.product_name LIKE ?";
        $params[] = '%' . $filters['search'] . '%';
    }

    $sql .= "
        GROUP BY
            p.product_id,
            p.product_name,
            p.description,
            p.image,
            p.selling_price,
            p.reorder_level,
            p.unit
    ";

    // Filter by stock status after calculating current stock.
    if (!empty($filters['stock_status'])) {

        if ($filters['stock_status'] === 'low') {
            $sql .= "
                HAVING current_stock <= p.reorder_level
            ";
        } elseif ($filters['stock_status'] === 'in_stock') {
            $sql .= "
                HAVING current_stock > p.reorder_level
            ";
        }
    }

    $sql .= " ORDER BY p.product_name ASC";

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

}