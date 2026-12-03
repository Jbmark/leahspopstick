<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';

$loggedInCustomer = $_SESSION['customer'] ?? null;

if (!is_array($loggedInCustomer)) {
    $loggedInCustomer = null;
}

require_once '../../app/models/Product.php';

$product = new Product($pdo);

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$item = $product->getById($productId);

// Redirect if product does not exist or is inactive.
if (!$item || $item['status'] !== 'Active') {
    header('Location: index.php');
    exit;
}

// Get available stock.
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(quantity_remaining), 0) AS current_stock
    FROM inventory_batches
    WHERE product_id = ?
    AND status = 'Available'
");

$stmt->execute([$productId]);

$stock = (float) $stmt->fetchColumn();

// Get additional product images.
$additionalImages = $product->getAdditionalImages($productId);

$isOutOfStock = $stock <= 0;

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8'); ?>
        - Leah's Popstick
    </title>

    <link rel="stylesheet" href="../css/shop.css?v=product-fix2">
</head>

<body>

<!-- CUSTOMER NAVIGATION -->
<nav class="shop-navbar">

    <a href="index.php" class="nav-brand">
        <img src="images/leah-logo.png"
             alt="Leah Wooden Products"
             class="brand-logo">
        <span class="brand-name">Leah Wooden Products</span>
    </a>

    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="index.php#catalog">Products</a>
        <a href="order.php" class="nav-track-btn">Place an Order</a>
        <a href="track.php">Track Order</a>

        <?php if ($loggedInCustomer !== null) { ?>
            <span class="customer-welcome">
                Hi, <?= htmlspecialchars(
                    $loggedInCustomer['customer_name'] ?? 'Customer',
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </span>
            <a href="profile.php">My Profile</a>
            <a href="logout.php">Log Out</a>
        <?php } else { ?>
            <a href="login.php">Customer Login</a>
            <a href="register.php">Register</a>
        <?php } ?>
    </div>

</nav>

<!-- PRODUCT DETAILS -->
<main class="catalog-section">

<div class="back-navigation">
    <a href="index.php#catalog" class="back-to-products">
        ← Back to Products
    </a>
</div>

    <div class="product-details-container">

       
<!-- Prepare Product Images -->
<?php
$productImages = [];

if (!empty($item['image'])) {
    $productImages[] = $item['image'];
}

foreach ($additionalImages as $galleryImage) {
    $productImages[] = $galleryImage['image_path'];
}
?>

<!-- Main Product Image and Gallery -->
<div class="product-details-image">

    <?php if (!empty($productImages)) { ?>

        <div class="product-main-image">

            <img
                id="mainProductImage"
                src="/public/<?= htmlspecialchars(
                    ltrim($productImages[0], '/'),
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                alt="<?= htmlspecialchars(
                    $item['product_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
            >

            <?php if (count($productImages) > 1) { ?>

                <button
                    type="button"
                    class="gallery-arrow gallery-prev"
                    onclick="changeProductImage(-1)"
                >
                    &#10094;
                </button>

                <button
                    type="button"
                    class="gallery-arrow gallery-next"
                    onclick="changeProductImage(1)"
                >
                    &#10095;
                </button>

            <?php } ?>

        </div>

        <?php if (count($productImages) > 1) { ?>

            <div class="product-image-thumbnails">

                <?php foreach ($productImages as $index => $image) { ?>

                    <img
                        src="/public/<?= htmlspecialchars(
                            ltrim($image, '/'),
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                        class="product-thumbnail <?= $index === 0 ? 'active' : ''; ?>"
                        onclick="selectProductImage(<?= $index; ?>)"
                        alt="Product photo <?= $index + 1; ?>"
                    >

                <?php } ?>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div>🪵 Wooden Product</div>

    <?php } ?>

</div>

<script>
const productImages = <?= json_encode(array_map(function ($image) {
    return '/public/' . ltrim($image, '/');
}, $productImages)); ?>;

let currentImageIndex = 0;

function selectProductImage(index) {
    currentImageIndex = index;
    updateProductImage();
}

function changeProductImage(direction) {
    currentImageIndex += direction;

    if (currentImageIndex >= productImages.length) {
        currentImageIndex = 0;
    }

    if (currentImageIndex < 0) {
        currentImageIndex = productImages.length - 1;
    }

    updateProductImage();
}

function updateProductImage() {
    document.getElementById('mainProductImage').src =
        productImages[currentImageIndex];

    const thumbnails = document.querySelectorAll('.product-thumbnail');

    thumbnails.forEach(function (thumbnail, index) {
        thumbnail.classList.toggle(
            'active',
            index === currentImageIndex
        );
    });
}
</script>

        <!-- Product Information -->
        <div class="product-details-info">

            <span class="product-category">
                <?= htmlspecialchars($item['category']); ?>
            </span>

            <h1>
                <?= htmlspecialchars($item['product_name']); ?>
            </h1>

            <p>
                <?= nl2br(htmlspecialchars(
                    $item['description'] ?: 'Quality wooden product for food and business use.',
                    ENT_QUOTES,
                    'UTF-8'
                )); ?>
            </p>

            <h2>
                ₱<?= number_format((float) $item['selling_price'], 2); ?>
            </h2>

            <p>
                Unit: <?= htmlspecialchars($item['unit']); ?>
            </p>
            
            
<?php if (!empty($item['pieces_per_box'])) { ?>
    <p>
        Pieces per Box:
        <?= number_format((int) $item['pieces_per_box']); ?> pieces
    </p>
<?php } ?>


            <p>
                Available Stock:
                <?= number_format($stock, 0); ?>
                <?= htmlspecialchars($item['unit']); ?>
            </p>

            <?php if ($isOutOfStock) { ?>

                <button type="button" class="btn-card" disabled>
                    Out of Stock
                </button>

            <?php } else { ?>

                <a
                    href="order.php?product_id=<?= (int) $productId; ?>"
                    class="btn-card"
                >
                    Order This Product
                </a>

            <?php } ?>

        </div>

    </div>

</main>

<!-- FOOTER -->
<footer class="shop-footer">
    <p>
        © <?= date('Y'); ?>
        Leah's Popstick Wood Products Manufacturing.
    </p>
</footer>

</body>
</html>
