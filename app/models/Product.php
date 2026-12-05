<?php

class Product
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }
///////////////////////////////////////
   
public function getAll($filters = [])
{
    $sql = "
        SELECT p.*,
            COALESCE(SUM(ib.quantity_remaining), 0) AS current_stock
        FROM products p
        LEFT JOIN inventory_batches ib
            ON p.product_id = ib.product_id
            AND ib.status = 'Available'
        WHERE 1=1
    ";

    $params = [];

    // Search by product name
    if (!empty($filters['search'])) {
        $sql .= " AND p.product_name LIKE ?";
        $params[] = '%' . trim($filters['search']) . '%';
    }

    // Filter by category
    if (!empty($filters['category'])) {
        $sql .= " AND p.category = ?";
        $params[] = $filters['category'];
    }

    // Filter by product status
    if (!empty($filters['status'])) {
        $sql .= " AND p.status = ?";
        $params[] = $filters['status'];
    }

    $sql .= "
        GROUP BY p.product_id
        ORDER BY p.product_name
    ";

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

//////////////////////////////////////////////
    

public function create($data)
{
    $piecesPerPack = (
        isset($data['pieces_per_pack']) &&
        $data['pieces_per_pack'] !== ''
    ) ? (int) $data['pieces_per_pack'] : null;

    $packsPerBox = (
        isset($data['packs_per_box']) &&
        $data['packs_per_box'] !== ''
    ) ? (int) $data['packs_per_box'] : null;

    // Calculate total pieces per box automatically.
    $piecesPerBox = (
        $piecesPerPack !== null &&
        $packsPerBox !== null
    ) ? $piecesPerPack * $packsPerBox : null;

    $bulkPrice = (
        isset($data['bulk_price']) &&
        $data['bulk_price'] !== ''
    ) ? $data['bulk_price'] : null;

    $stmt = $this->pdo->prepare("
        INSERT INTO products
            (
                product_name,
                description,
                unit,
                pieces_per_pack,
                packs_per_box,
                pieces_per_box,
                selling_price,
                bulk_price,
                reorder_level,
                category,
                image
            )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    return $stmt->execute([
        $data['product_name'],
        $data['description'] ?? '',
        $data['unit'],
        $piecesPerPack,
        $packsPerBox,
        $piecesPerBox,
        $data['selling_price'],
        $bulkPrice,
        $data['reorder_level'],
        $data['category'] ?? 'Uncategorized',
        $data['image'] ?? null
    ]);
}

    public function getById($id)
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM products WHERE product_id = ?
        ");

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Save additional product images
public function addAdditionalImages($productId, $images)
{
    if (empty($images)) {
        return true;
    }

    $stmt = $this->pdo->prepare("
        INSERT INTO product_images
            (product_id, image_path)
        VALUES (?, ?)
    ");

    foreach ($images as $imagePath) {
        $stmt->execute([
            $productId,
            $imagePath
        ]);
    }

    return true;
}

// Get additional product images
public function getAdditionalImages($productId)
{
    $stmt = $this->pdo->prepare("
        SELECT image_id, image_path
        FROM product_images
        WHERE product_id = ?
        ORDER BY image_id ASC
    ");

    $stmt->execute([$productId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
    
    // Delete one additional product image
public function deleteAdditionalImage($imageId, $productId)
{
    $stmt = $this->pdo->prepare("
        DELETE FROM product_images
        WHERE image_id = ?
        AND product_id = ?
    ");

    return $stmt->execute([
        $imageId,
        $productId
    ]);
}

    

public function update($id, $data)
{
    $piecesPerPack = (
        isset($data['pieces_per_pack']) &&
        $data['pieces_per_pack'] !== ''
    ) ? (int) $data['pieces_per_pack'] : null;

    $packsPerBox = (
        isset($data['packs_per_box']) &&
        $data['packs_per_box'] !== ''
    ) ? (int) $data['packs_per_box'] : null;

    // Calculate total pieces per box automatically.
    $piecesPerBox = (
        $piecesPerPack !== null &&
        $packsPerBox !== null
    ) ? $piecesPerPack * $packsPerBox : null;

    $bulkPrice = (
        isset($data['bulk_price']) &&
        $data['bulk_price'] !== ''
    ) ? $data['bulk_price'] : null;

    $stmt = $this->pdo->prepare("
        UPDATE products
        SET product_name = ?,
            description = ?,
            unit = ?,
            pieces_per_pack = ?,
            packs_per_box = ?,
            pieces_per_box = ?,
            selling_price = ?,
            bulk_price = ?,
            reorder_level = ?,
            category = ?,
            image = ?
        WHERE product_id = ?
    ");

    return $stmt->execute([
        $data['product_name'],
        $data['description'] ?? '',
        $data['unit'],
        $piecesPerPack,
        $packsPerBox,
        $piecesPerBox,
        $data['selling_price'],
        $bulkPrice,
        $data['reorder_level'],
        $data['category'] ?? 'Uncategorized',
        $data['image'] ?? null,
        $id
    ]);
}

    public function deactivate($id)
    {
        $stmt = $this->pdo->prepare("
            UPDATE products
            SET status = 'Inactive'
            WHERE product_id = ?
        ");

        return $stmt->execute([$id]);
    }
    
    public function activate($id)
    {
        $stmt = $this->pdo->prepare("
            UPDATE products
            SET status = 'Active'
            WHERE product_id = ?
        ");

        return $stmt->execute([$id]);
    }

}
