<?php include 'app/views/layouts/header.php'; ?>

<div class="container">

    <?php include 'app/views/layouts/sidebar.php'; ?>

    <div class="content">

        <?php
        $success = $_SESSION['raw_material_success'] ?? '';
        $error = $_SESSION['raw_material_error'] ?? '';

        unset($_SESSION['raw_material_success']);
        unset($_SESSION['raw_material_error']);
        ?>


        <!-- PAGE HEADER -->

       <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
        <h1>Raw Materials</h1>
        <p>
            Manage raw materials and monitor available stock.
        </p>
    </div>

    <a href="raw_materials.php?action=create" class="btn">
        + Add Raw Material
    </a>
</div>


        <!-- SUCCESS MESSAGE -->

        <?php if ($success): ?>

            <div
                class="login-error"
                style="
                    background:#E8F5E9;
                    color:#2E7D32;
                    border-left-color:#2E7D32;
                "
            >
                <?= htmlspecialchars($success); ?>
            </div>

        <?php endif; ?>


        <!-- ERROR MESSAGE -->

        <?php if ($error): ?>

            <div class="login-error">

                <?= htmlspecialchars($error); ?>

            </div>

        <?php endif; ?>


        <!-- INVENTORY TABLE -->

<form method="GET" action="raw_materials.php"
      style="display: flex; flex-wrap: wrap; align-items: end; gap: 15px; margin-bottom: 20px;">

    <input type="hidden" name="action" value="index">

    <div>
        <label for="search">Search Material:</label>
        <input
            type="text"
            id="search"
            name="search"
            placeholder="Enter material name"
            value="<?= htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
            style="padding: 10px; border: 1px solid #ccc; border-radius: 6px;"
        >
    </div>

    <div>
        <label for="status">Material Status:</label>
        <select name="status" id="status"
                style="padding: 10px; border: 1px solid #ccc; border-radius: 6px;">
            <option value="">All Materials</option>
            <option value="Active" <?= (($_GET['status'] ?? '') === 'Active') ? 'selected' : ''; ?>>Active</option>
            <option value="Inactive" <?= (($_GET['status'] ?? '') === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
        </select>
    </div>

    <div>
        <label for="stock_status">Stock Status:</label>
        <select name="stock_status" id="stock_status"
                style="padding: 10px; border: 1px solid #ccc; border-radius: 6px;">
            <option value="">All Stock Levels</option>
            <option value="low" <?= (($_GET['stock_status'] ?? '') === 'low') ? 'selected' : ''; ?>>Low Stock</option>
            <option value="in_stock" <?= (($_GET['stock_status'] ?? '') === 'in_stock') ? 'selected' : ''; ?>>In Stock</option>
        </select>
    </div>

    <button type="submit" class="btn">Apply Filters</button>

    <a href="raw_materials.php#raw-material-inventory" class="btn"
       style="background: #757575; color: white;">
        Reset
    </a>
</form>

        <br>


        <table>

            <thead>

                <tr>

                    <th>Material</th>

                    <th>Description</th>

                    <th>Unit</th>

                    <th>Quantity</th>

                    <th>Reorder Level</th>

                    <th>Status</th>

                    <th>Action</th>

                </tr>

            </thead>


            <tbody>

                <?php if (empty($rawMaterials)): ?>

                    <tr>

                        <td
                            colspan="7"
                            style="text-align:center;"
                        >
                            No raw materials found.
                        </td>

                    </tr>

                <?php else: ?>

                    <?php foreach ($rawMaterials as $material): ?>

                        <tr>


                            <!-- MATERIAL -->

                            <td>

                                <strong>
                                    <?= htmlspecialchars(
                                        $material['material_name']
                                    ); ?>
                                </strong>

                            </td>


                            <!-- DESCRIPTION -->

                            <td>

                                <?= !empty(
                                    $material['description']
                                )
                                    ? htmlspecialchars(
                                        $material['description']
                                    )
                                    : '—'; ?>

                            </td>


                            <!-- UNIT -->

                            <td>

                                <?= htmlspecialchars(
                                    $material['unit']
                                ); ?>

                            </td>

<!-- QUANTITY -->

<td>
    <?= htmlspecialchars(
        rtrim(
            rtrim(number_format((float) $material['quantity'], 2, '.', ''), '0'),
            '.'
        )
    ); ?>

    <?php if (
        $material['quantity'] <= $material['reorder_level']
        && $material['status'] === 'Active'
    ): ?>
        <span style="
            display:inline-block;
            margin-left:6px;
            padding:3px 7px;
            border-radius:4px;
            background:#FFEBEE;
            color:#C62828;
            font-size:11px;
            font-weight:600;
        ">LOW STOCK</span>
    <?php endif; ?>
</td>
                            
     <!-- REORDER LEVEL -->

<td>
    <?= htmlspecialchars(
        rtrim(
            rtrim(number_format((float) $material['reorder_level'], 2, '.', ''), '0'),
            '.'
        )
    ); ?>
</td>
                            
                            
                            <!-- STATUS -->

                            <td>

                                <?php if (
                                    $material['status'] === 'Active'
                                ): ?>

                                    <span
                                        style="
                                            color:#2E7D32;
                                            font-weight:600;
                                        "
                                    >
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span
                                        style="
                                            color:#757575;
                                            font-weight:600;
                                        "
                                    >
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- ACTIONS -->

                            <td>

                                <a
                                    href="raw_materials.php?action=stock_in&id=<?= intval($material['raw_material_id']); ?>"
                                    class="btn"
                                    style="
                                        background:#2E7D32;
                                        margin:2px;
                                    "
                                >
                                    Stock In
                                </a>


                                <a
                                    href="raw_materials.php?action=stock_out&id=<?= intval($material['raw_material_id']); ?>"
                                    class="btn"
                                    style="
                                        background:#EF6C00;
                                        margin:2px;
                                    "
                                >
                                    Stock Out
                                </a>


                                <a
                                    href="raw_materials.php?action=adjustment&id=<?= intval($material['raw_material_id']); ?>"
                                    class="btn"
                                    style="
                                        background:#757575;
                                        margin:2px;
                                    "
                                >
                                    Adjust
                                </a>


                                <a
                                    href="raw_materials.php?action=history&id=<?= intval($material['raw_material_id']); ?>"
                                    class="btn"
                                    style="
                                        background:#1976D2;
                                        margin:2px;
                                    "
                                >
                                    History
                                </a>


                                <a
                                    href="raw_materials.php?action=edit&id=<?= intval($material['raw_material_id']); ?>"
                                    class="btn"
                                    style="
                                        margin:2px;
                                    "
                                >
                                    Edit
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php include 'app/views/layouts/footer.php'; ?>

