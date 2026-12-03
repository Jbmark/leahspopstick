<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';

$loggedInCustomer = $_SESSION['customer'] ?? null;

if (!is_array($loggedInCustomer)) {
    $loggedInCustomer = null;
}

// Get the selected category from the URL
$category = $_GET['category'] ?? '';

// Allow only valid categories
$allowedCategories = [
    'Wooden Utensils',
    'Wooden Sticks',
    'Food Accessories'
];

if (!in_array($category, $allowedCategories, true)) {
    $category = '';
}

// Fetch active products and calculate available stock
$sql = "
    SELECT
        p.*,
        (
            SELECT COALESCE(SUM(ib.quantity_remaining), 0)
            FROM inventory_batches ib
            WHERE ib.product_id = p.product_id
              AND ib.status = 'Available'
        ) AS current_stock
    FROM products p
    WHERE p.status = 'Active'
";

$params = [];

// Filter by category if one is selected
if ($category !== '') {
    $sql .= " AND p.category = ?";
    $params[] = $category;
}

$sql .= " ORDER BY p.product_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>


<!DOCTYPE html>

<html lang="en">

<head>


<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Leah's Popstick - Wood Products Manufacturing
</title>

<link rel="stylesheet" href="../css/shop.css?v=logo-fix1">


</head>

<body>
<!-- CUSTOMER NAVIGATION -->

<nav class="shop-navbar">

    <a href="index.php" class="nav-brand">
        <img
            src="images/leah-logo.png"
            alt="Leah Wooden Products"
            class="brand-logo"
        >
        <span class="brand-name">Leah Wooden Products</span>
    </a>

    <div class="nav-links">

        <a href="index.php">
            Home
        </a>

        <a href="index.php#catalog">
            Products
        </a>

        <a href="order.php" class="nav-track-btn">
            Place an Order
        </a>

        <a href="track.php">
            Track Order
        </a>

        <?php if ($loggedInCustomer !== null) { ?>

            <span class="customer-welcome">
                Hi, <?= htmlspecialchars(
                    $loggedInCustomer['customer_name'] ?? 'Customer',
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </span>

            <a href="profile.php">
                My Profile
            </a>

            <a href="logout.php">
                Log Out
            </a>

        <?php } else { ?>

            <a href="login.php">
                Customer Login
            </a>

            <a href="register.php">
                Register
            </a>

        <?php } ?>

    </div>

</nav>

<!-- HERO -->

<header class="shop-hero">


<div class="hero-overlay">

    <span class="badge">
        Wooden Food Products
    </span>

    <h1>
        Quality Wooden Products for Your Business
    </h1>

    <p>
        Leah's Popstick Wood Products Manufacturing
        supplies wooden food products for businesses
        and bulk orders.
    </p>

    <div class="hero-actions">

        <a
            href="order.php"
            class="btn-primary"
        >
            Place an Order →
        </a>

        <a
            href="#catalog"
            class="btn-secondary"
        >
            View Products
        </a>

    </div>

</div>


</header>

<!-- BUSINESS INFORMATION -->

<section class="b2b-notice-bar">


<div class="notice-card">

    <h3>
        Bulk Orders
    </h3>

    <p>
        We accept orders for businesses and customers
        who need wooden food products in larger quantities.
    </p>

</div>


<div class="notice-card">

    <h3>
        Multiple Products
    </h3>

    <p>
        You can request different wooden products
        in the same order.
    </p>

</div>


<div class="notice-card">

    <h3>
        Easy Order Tracking
    </h3>

    <p>
        After submitting an order, use your Order ID
        and contact number to check its status.
    </p>

</div>


</section>

<!-- PRODUCT CATALOG -->

<main
    class="catalog-section"
    id="catalog"
>



<div class="section-title">

    <h2>
        <?= $category !== ''
            ? htmlspecialchars($category, ENT_QUOTES, 'UTF-8')
            : 'Our Products'; ?>
    </h2>

    <p>
        Browse our available wooden food products
        and submit an order request.
    </p>

    <p>
        Showing <?= count($products); ?>
        product<?= count($products) === 1 ? '' : 's'; ?>
    </p>

</div>



<div class="catalog-container">


    <!-- PRODUCT INFORMATION SIDEBAR -->

    
<aside class="categories-sidebar">

    <h3>Product Categories</h3>

    <ul>
        <li class="<?= $category === '' ? 'active' : ''; ?>">
            <a href="index.php#catalog">
                All Products
            </a>
        </li>

        <li class="<?= $category === 'Wooden Utensils' ? 'active' : ''; ?>">
            <a href="index.php?category=<?= urlencode('Wooden Utensils'); ?>#catalog">
                Wooden Utensils
            </a>
        </li>

        <li class="<?= $category === 'Wooden Sticks' ? 'active' : ''; ?>">
            <a href="index.php?category=<?= urlencode('Wooden Sticks'); ?>#catalog">
                Wooden Sticks
            </a>
        </li>

        <li class="<?= $category === 'Food Accessories' ? 'active' : ''; ?>">
            <a href="index.php?category=<?= urlencode('Food Accessories'); ?>#catalog">
                Food Accessories
            </a>
        </li>
    </ul>

    <div class="sidebar-help-box">

        <h4>Need Help?</h4>

        <p>
            For bulk orders or product inquiries,
            submit an order request and provide
            your details.
        </p>

    </div>

</aside>



    <!-- PRODUCT GRID -->

    
<div class="products-matrix">

    <?php if (empty($products)) { ?>

        <div class="product-item-card">
            <div class="card-details">
                <h3>No Products Available</h3>

                <p>
                    <?= $category !== ''
                        ? 'There are currently no products in this category.'
                        : 'There are currently no active products available.'; ?>
                </p>
            </div>
        </div>

    <?php } else { ?>

        <?php foreach ($products as $p) { ?>

            <?php
                $isOutOfStock = (float) $p['current_stock'] <= 0;
            ?>

            <div class="product-item-card" style="position: relative;">

                <a
                    href="product.php?id=<?= (int) $p['product_id']; ?>"
                    aria-label="View <?= htmlspecialchars($p['product_name'], ENT_QUOTES, 'UTF-8'); ?> details"
                    style="position: absolute; inset: 0; z-index: 1;"
                ></a>

                <a
                    href="product.php?id=<?= (int) $p['product_id']; ?>"
                    class="card-image-placeholder"
                    style="display:block; text-decoration:none; position:relative; z-index:2;"
                >
                    <?php if (!empty($p['image'])) { ?>
                        <img
                            src="/public/<?= htmlspecialchars(ltrim($p['image'], '/'), ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?= htmlspecialchars($p['product_name'], ENT_QUOTES, 'UTF-8'); ?>"
                        >
                    <?php } else { ?>
                        <span>🪵 Wooden Product</span>
                    <?php } ?>

                    <?php if ($isOutOfStock) { ?>
                        <span class="out-of-stock-badge">
                            OUT OF STOCK
                        </span>
                    <?php } ?>
                </a>

                <div class="card-details">

                    <?php if (!empty($p['category'])) { ?>
                        <span class="product-category">
                            <?= htmlspecialchars($p['category']); ?>
                        </span>
                    <?php } ?>

                    <h3>
                        <?= htmlspecialchars($p['product_name']); ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars(
                            $p['description']
                            ?: 'Quality wooden product for food and business use.'
                        ); ?>
                    </p>

                    <div class="card-price-row">
                        <div class="price-box">
                            <span class="label">Price</span>

                            <span class="price-val">
                                ₱<?= number_format($p['selling_price'], 2); ?>
                            </span>
                        </div>

                        <span class="unit-badge">
                            Per <?= htmlspecialchars($p['unit']); ?>
                        </span>
                    </div>

                    <div class="stock-info">
                        <span class="stock-label">Available Stock</span>

                        <span class="stock-value">
                            <?= number_format((float) $p['current_stock'], 0); ?>
                            <?= htmlspecialchars($p['unit']); ?>
                        </span>
                    </div>

                    <?php if ($isOutOfStock) { ?>

                        <button type="button" class="btn-card" disabled>
                            Out of Stock
                        </button>

                    <?php } else { ?>

                        <a
                            href="order.php?product_id=<?= (int) $p['product_id']; ?>"
                            class="btn-card"
                            style="position: relative; z-index: 2;"
                        >
                            Order This Product
                        </a>

                    <?php } ?>

                </div>

            </div>

        <?php } ?>

    <?php } ?>

</div>


</main>

<!-- ABOUT -->

<section class="plant-about">


<h2>
    About Leah's Popstick
</h2>

<p>
    Leah's Popstick Wood Products Manufacturing
    is located in Talacogon, Agusan del Sur.
    The business produces wooden food products
    such as popsicle sticks, spoons, forks,
    sporks, coffee stirrers, and other wooden items.
</p>


</section>

<!-- FOOTER -->

<footer class="shop-footer">

<p>
    © <?= date('Y'); ?>
    Leah's Popstick Wood Products Manufacturing.
</p>


</footer>

</body>

</html>

