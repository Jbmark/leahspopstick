<?php include 'app/views/layouts/header.php'; ?>

<div class="container">

    <?php include 'app/views/layouts/sidebar.php'; ?>

    <div class="content">

      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
        <h1>Customer Management</h1>
        <p>
            View customer information and add customer records for manually recorded orders.
        </p>
    </div>

    <a href="customers.php?action=create" class="btn">
        + Add Customer
    </a>
</div>


        <!-- SUCCESS MESSAGE -->

        <?php if (isset($_SESSION['success'])): ?>

            <div
                class="login-error"
                style="
                    background:#E8F5E9;
                    color:#2E7D32;
                    border-left-color:#2E7D32;
                "
            >
                <?= htmlspecialchars($_SESSION['success']); ?>
            </div>

            <?php unset($_SESSION['success']); ?>

        <?php endif; ?>


        <!-- ERROR MESSAGE -->

        <?php if (isset($_SESSION['error'])): ?>

            <div class="login-error">

                <?= htmlspecialchars($_SESSION['error']); ?>

            </div>

            <?php unset($_SESSION['error']); ?>

        <?php endif; ?>
        

    <form method="GET" action="customers.php"
          style="display: flex; flex-wrap: wrap; align-items: end; gap: 10px;">

        <div>
            <label for="search">Search Customer:</label>
            <input
                type="text"
                id="search"
                name="search"
                placeholder="Name, contact, or email"
                value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                style="padding: 10px; border: 1px solid #ccc; border-radius: 6px;"
            >
        </div>

        <button type="submit" class="btn">
            Search
        </button>

        <a href="customers.php"
           class="btn"
           style="background: #757575; color: white;">
            Reset
        </a>

    </form>

        <!-- CUSTOMER TABLE -->

        <table>

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Customer Name</th>

                    <th>Contact Number</th>

                    <th>Email</th>

                    <th>Customer Address</th>

                </tr>

            </thead>


            <tbody>

                <?php if (empty($customers)): ?>

                    <tr>

                        <td colspan="5">
                            No customers found.
                        </td>

                    </tr>

                <?php else: ?>

                    <?php foreach ($customers as $customer): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars(
                                    $customer['customer_id']
                                ); ?>
                            </td>


                            <td>

                                <strong>
                                    <?= htmlspecialchars(
                                        $customer['customer_name']
                                    ); ?>
                                </strong>

                            </td>


                            <td>

                                <?= !empty($customer['contact_number'])
                                    ? htmlspecialchars(
                                        $customer['contact_number']
                                    )
                                    : '—'; ?>

                            </td>


                            <td>

                                <?= !empty($customer['email'])
                                    ? htmlspecialchars(
                                        $customer['email']
                                    )
                                    : '—'; ?>

                            </td>


                            <td>

                                <?= !empty($customer['address'])
                                    ? htmlspecialchars(
                                        $customer['address']
                                    )
                                    : '—'; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php include 'app/views/layouts/footer.php'; ?>

