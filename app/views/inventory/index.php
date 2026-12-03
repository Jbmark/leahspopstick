<?php include 'app/views/layouts/header.php'; ?>

<div class="container">

    <?php include 'app/views/layouts/sidebar.php'; ?>

    <div class="content">

        
<!-- PAGE HEADER -->
<div style="
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:12px;
    margin-bottom:20px;
">

    <h1 style="margin:0;">Inventory Dashboard</h1>

    <div style="
        display:flex;
        align-items:center;
        flex-wrap:wrap;
        gap:10px;
    ">

        <a href="inventory.php?action=add_batch" class="btn">
            + Add Batch
        </a>

    </div>

</div>


<section class="content-section">
    <div style="margin-bottom:16px;">
       <h2 id="product-stock-overview" style="margin:0 0 6px; font-size:20px; color:#334155;">
    Product Stock Overview
</h2>

        <p style="margin:0; color:#64748b; font-size:14px;">
            Monitor stock levels, reorder points, and projected sales value.
            Select a product for more details.
        </p>
    </div>
    
    

<form
    method="GET"
    action="inventory.php#product-stock-overview"
    style="
        display:flex;
        flex-wrap:wrap;
        align-items:end;
        gap:14px;
        padding:18px;
        margin-bottom:18px;
        background:#f8fafc;
        border:1px solid #e2e8f0;
        border-radius:10px;
    "
>
    <input type="hidden" name="action" value="index">

    <div style="flex:2; min-width:200px;">
        <label style="display:block; margin-bottom:6px; font-size:13px; font-weight:600;">
            Search Product
        </label>

        <input
            type="text"
            name="product_search"
            placeholder="Enter product name..."
            value="<?= htmlspecialchars($_GET['product_search'] ?? '') ?>"
            style="width:100%; box-sizing:border-box; padding:10px; border:1px solid #cbd5e1; border-radius:6px;"
        >
    </div>

    <div style="flex:1; min-width:170px;">
        <label style="display:block; margin-bottom:6px; font-size:13px; font-weight:600;">
            Stock Status
        </label>

        <select
            name="stock_status"
            style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:6px; background:white;"
        >
            <option value="">All Stock Status</option>

            <option value="in_stock"
                <?= ($_GET['stock_status'] ?? '') === 'in_stock' ? 'selected' : '' ?>>
                In Stock
            </option>

            <option value="low"
                <?= ($_GET['stock_status'] ?? '') === 'low' ? 'selected' : '' ?>>
                Low Stock
            </option>
        </select>
    </div>

    <div style="display:flex; gap:8px; align-items:center;">
        <button type="submit" class="btn btn-primary">
            Apply Filters
        </button>

        <a href="inventory.php#product-stock-overview" class="btn"
       style="background: #757575; color: white;">
            Reset
        </a>
    </div>
</form>

    <div class="inventory-product-grid">
        <?php foreach ($stocks as $s): ?>
            <?php
                $stock = (float) $s['current_stock'];
                $reorder = (float) $s['reorder_level'];
                $price = (float) ($s['selling_price'] ?? 0);
                $projectedValue = $stock * $price;
                $isLowStock = $stock <= $reorder;

                $imagePath = !empty($s['image'])
                    ? '../public/' . ltrim($s['image'], '/')
                    : '';
            ?>

            <details class="inventory-product-card">
    <summary class="inventory-product-summary">
                    <?php if ($imagePath): ?>
                        <img
    class="inventory-product-image"
    src="<?= htmlspecialchars($imagePath) ?>"
    alt="<?= htmlspecialchars($s['product_name']) ?>"
    loading="lazy"
    onerror="this.style.display='none';"
>
                    <?php else: ?>
                        <div class="inventory-no-image">
                            No product image
                        </div>
                    <?php endif; ?>

                    <div class="inventory-product-info">
                        <h3>
                            <?= htmlspecialchars($s['product_name']) ?>
                        </h3>

                        <p>
                            Remaining Stock:
                            <strong>
                                <?= number_format($stock, 0) ?>
                                <?= htmlspecialchars($s['unit']) ?>
                            </strong>
                        </p>

                        <span class="inventory-stock-badge <?= $isLowStock ? 'low' : 'normal' ?>">
                            <?= $isLowStock ? 'Low Stock' : 'In Stock' ?>
                        </span>

                        <p class="inventory-card-hint">
                            Click to view details
                        </p>
                    </div>
                </summary>

                <div class="inventory-product-details">
                    <p>
                        <strong>Reorder Level:</strong>
                        <?= number_format($reorder, 0) ?>
                        <?= htmlspecialchars($s['unit']) ?>
                    </p>

                    <p>
                        <strong>Selling Price:</strong>
                        ₱<?= number_format($price, 2) ?>
                    </p>

                    <p>
                        <strong>Projected Sales Value:</strong>
                        <span class="inventory-projected-value">
                            ₱<?= number_format($projectedValue, 2) ?>
                        </span>
                    </p>

                    <p class="inventory-value-note">
                        Estimated value if all remaining stock were sold
                        at the current selling price. This is not actual
                        sales revenue or profit.
                    </p>

                    <?php if (!empty($s['description'])): ?>
                        <p>
                            <strong>Description:</strong>
                            <?= htmlspecialchars($s['description']) ?>
                        </p>
                    <?php endif; ?>

                    <a
                        class="btn btn-primary"
                        href="inventory.php?action=add_batch"
                    >
                        Add Inventory Batch
                    </a>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
</section>



        <!-- INVENTORY BATCH LEDGER -->
     <h2 id="fifo-batches-ledger" style="font-size:20px; margin:28px 0 12px; color:#334155;">
    FIFO Batches Ledger
</h2>
<p style="margin:-4px 0 16px; color:#64748b; font-size:14px;">
    View received quantities, remaining stock, batch status, and batch details.
</p>

        
        <div class="card" style="padding:0; overflow:hidden;">
            
            
            
<form
    method="GET"
    action="inventory.php#fifo-batches-ledger"
    style="
        display:flex;
        flex-wrap:wrap;
        align-items:end;
        gap:14px;
        padding:18px;
        margin-bottom:16px;
        background:#f8fafc;
        border:1px solid #e2e8f0;
        border-radius:10px;
    "
>
    <input type="hidden" name="action" value="index">

    <div style="flex:2; min-width:200px;">
        <label style="display:block; margin-bottom:6px; font-size:13px; font-weight:600;">
            Search Batch
        </label>
        <input
            type="text"
            name="batch_search"
            placeholder="Batch number or product name"
            value="<?= htmlspecialchars($_GET['batch_search'] ?? '') ?>"
            style="width:100%; box-sizing:border-box; padding:10px; border:1px solid #cbd5e1; border-radius:6px;"
        >
    </div>

    <div style="flex:1; min-width:150px;">
        <label style="display:block; margin-bottom:6px; font-size:13px; font-weight:600;">
            Batch Status
        </label>
        <select
            name="batch_status"
            style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:6px; background:white;"
        >
            <option value="">All Status</option>
            <option value="Available" <?= ($_GET['batch_status'] ?? '') === 'Available' ? 'selected' : '' ?>>Available</option>
            <option value="Depleted" <?= ($_GET['batch_status'] ?? '') === 'Depleted' ? 'selected' : '' ?>>Depleted</option>
        </select>
    </div>

    <div style="flex:1; min-width:145px;">
        <label style="display:block; margin-bottom:6px; font-size:13px; font-weight:600;">
            Date From
        </label>
        <input
            type="date"
            name="date_from"
            value="<?= htmlspecialchars($_GET['date_from'] ?? '') ?>"
            style="width:100%; box-sizing:border-box; padding:9px; border:1px solid #cbd5e1; border-radius:6px;"
        >
    </div>

    <div style="flex:1; min-width:145px;">
        <label style="display:block; margin-bottom:6px; font-size:13px; font-weight:600;">
            Date To
        </label>
        <input
            type="date"
            name="date_to"
            value="<?= htmlspecialchars($_GET['date_to'] ?? '') ?>"
            style="width:100%; box-sizing:border-box; padding:9px; border:1px solid #cbd5e1; border-radius:6px;"
        >
    </div>

    <div style="display:flex; gap:8px; align-items:center;">
        <button type="submit" class="btn btn-primary">
            Apply Filters
        </button>

        <a href="inventory.php#fifo-batches-ledger" class="btn"
       style="background: #757575; color: white;">
            Reset
        </a>
    </div>
</form>


            <table>

                <tr>
                    <th>Batch</th>
                    <th>Product</th>
                    <th>Received</th>
                    <th>Remaining</th>
                    <th>Date Received</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

                <?php if (empty($batches)) { ?>

                    <tr>
                        <td colspan="7"
                            style="text-align:center; color:#7A869A; padding:25px;">
                            No inventory batches found.
                        </td>
                    </tr>

                <?php } else { ?>

                    <?php foreach ($batches as $b) { ?>
                
                        <tr style="
                            <?= $b['status'] === 'Depleted'
                                ? 'opacity:0.55; background:#FAFAFA;'
                                : ''; ?>
                        ">
                            

                            <!-- BATCH NUMBER -->
                            <td>

                                <code style="
                                    background:#ECEFF1;
                                    padding:4px 8px;
                                    border-radius:4px;
                                    font-weight:600;
                                ">
                                    <?= htmlspecialchars($b['batch_number']); ?>
                                </code>

                            </td>


                            <!-- PRODUCT -->
                            <td>

                                <b>
                                    <?= htmlspecialchars($b['product_name']); ?>
                                </b>

                            </td>


                            <!-- QUANTITY RECEIVED -->
                            <td>

                                <?= number_format(
                                (int)$b['quantity_received'],
                                0
                            ); ?>

                            </td>


                            <!-- QUANTITY REMAINING -->
                            <td>

                                <span class="role-tag"
                                      style="
                                      background:
                                      <?= $b['status'] === 'Available'
                                          ? '#E8F5E9'
                                          : '#CFD8DC'; ?>;

                                      color:
                                      <?= $b['status'] === 'Available'
                                          ? '#2E7D32'
                                          : '#37474F'; ?>;
                                      ">

                                    <?= number_format(
                                        (int)$b['quantity_remaining'],
                                        0
                                    ); ?>

                                    remaining

                                </span>

                            </td>


                            <!-- DATE RECEIVED -->
                            <td>

                                <?= date(
                                    'M d, Y',
                                    strtotime($b['date_received'])
                                ); ?>

                            </td>


                            <!-- BATCH STATUS -->
                            <td>

                                <?php if ($b['status'] === 'Available') { ?>

                                    <span class="role-tag"
                                          style="
                                          background:#E8F5E9;
                                          color:#2E7D32;
                                          ">
                                        Available
                                    </span>

                                <?php } else { ?>

                                    <span class="role-tag"
                                          style="
                                          background:#ECEFF1;
                                          color:#37474F;
                                          ">
                                        Depleted
                                    </span>

                                <?php } ?>

                            </td>
                            
                            <td style="padding:10px;">
    <a
        href="inventory.php?action=view_batch&id=<?= (int)$b['batch_id'] ?>"
        class="btn btn-primary"
        style="text-decoration:none; white-space:nowrap;"
    >
        View Details
    </a>
</td>

                        </tr>

                    <?php } ?>

                <?php } ?>

            </table>

        </div>

    </div>

</div>

<?php include 'app/views/layouts/footer.php'; ?>