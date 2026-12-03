<?php include 'app/views/layouts/header.php'; ?>
<div class="container">
<?php include 'app/views/layouts/sidebar.php'; ?>
<div class="content">

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 25px;">
        <div>
            <h1>Expenses Records</h1>
            <p style="color:#7A869A; font-size:14px; margin:0;">Chronological financial outlays and material acquisition logs.</p>
        </div>
        <a href="expenses.php?action=create" class="btn">+ New Expense Item</a>
    </div>

    

<form method="GET" action="expenses.php" class="card" style="padding: 20px; margin-bottom: 20px;">

    <input type="hidden" name="action" value="">

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px;">

        <div>
            <label for="search">Search Expense</label>
            <input
                type="text"
                id="search"
                name="search"
                placeholder="Enter expense name or description"
                value="<?= htmlspecialchars($filters['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                style="width: 100%; padding: 10px;"
            >
        </div>

        <div>
            <label for="category">Expense Category</label>
            <select id="category" name="category" style="width: 100%; padding: 10px;">
                <option value="">All Categories</option>
                <?php
                $categories = [
                    'Raw Materials',
                    'Packaging Materials',
                    'Labor Cost',
                    'Utilities',
                    'Fuel',
                    'Repair and Maintenance',
                    'Taxes and Licenses',
                    'Employee Contributions',
                    'Office Supplies'
                ];

                foreach ($categories as $category) {
                ?>
                    <option value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>"
                        <?= ($filters['category'] ?? '') === $category ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($category); ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div>
            <label for="date_from">Date From</label>
            <input
                type="date"
                id="date_from"
                name="date_from"
                value="<?= htmlspecialchars($filters['date_from'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                style="width: 100%; padding: 10px;"
            >
        </div>

        <div>
            <label for="date_to">Date To</label>
            <input
                type="date"
                id="date_to"
                name="date_to"
                value="<?= htmlspecialchars($filters['date_to'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                style="width: 100%; padding: 10px;"
            >
        </div>

    </div>

    <div style="display: flex; gap: 10px; margin-top: 15px;">
        <button type="submit" class="btn btn-primary">
            Apply Filters
        </button>

        <a href="expenses.php" class="btn btn-secondary"
       style="background: #757575; color: white;">
            Reset
        </a>
    </div>

</form>



    
    <div class="card" style="padding:0; overflow:hidden; border-radius:12px;">
        <table>
            <tr>
                <th>Date Logged</th>
                <th>Expense Reference</th>
                <th>Category</th>
                <th>Description</th>
                <th>Outlay Amount</th>
                <th>Account Encoder</th>
            </tr>
            <?php if (empty($expenses)) { ?>
                <tr><td colspan="6" style="text-align:center; color:#7A869A; padding:30px;">No operational outflows logged inside system tracking points.</td></tr>
            <?php } else {
                foreach($expenses as $e){ ?>
                <tr>
                    <td><?= date('M d, Y', strtotime($e['expense_date'])); ?></td>
                    <td><b><?= htmlspecialchars($e['expense_name']); ?></b></td>
                    <td><?= htmlspecialchars($e['category']); ?></td>
                    <td><small style="color:#555;"><?= htmlspecialchars($e['description'] ?: 'None.'); ?></small></td>
                    <td style="color:#C62828; font-weight:700;">₱<?= number_format($e['amount'], 2); ?></td>
                    <td><?= htmlspecialchars($e['full_name']); ?></td>
                </tr>
            <?php } } ?>
        </table>
    </div>

</div>
</div>
<?php include 'app/views/layouts/footer.php'; ?>
