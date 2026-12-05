
<?php
if (!isset($batch) || !is_array($batch)) {
    header("Location: inventory.php");
    exit;
}

if (!isset($batchHistory) || !is_array($batchHistory)) {
    $batchHistory = [];
}

function batchEscape($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

include 'app/views/layouts/header.php';
?>

<div class="container" style="max-width:1000px;margin:30px auto;padding:20px;">

    <!-- Batch Details -->
    <div style="background:#fff;padding:25px;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.08);">

        <h2>Batch Details</h2>
        <p>View the batch information and its inventory transaction history.</p>

        <hr>

        <div style="line-height:1.9;">
            <p><strong>Batch ID:</strong>
                <?= (int)$batch['batch_id'] ?></p>

            <p><strong>Batch Number:</strong>
                <?= batchEscape($batch['batch_number']) ?></p>

            <p><strong>Product:</strong>
                <?= batchEscape($batch['product_name']) ?></p>

            <p><strong>Quantity Received:</strong>
                <?= (int)$batch['quantity_received'] ?>
                <?= batchEscape($batch['unit']) ?></p>

            <p><strong>Remaining Quantity:</strong>
                <?= (int)$batch['quantity_remaining'] ?>
                <?= batchEscape($batch['unit']) ?></p>

            <p><strong>Date Received:</strong>
                <?= batchEscape($batch['date_received']) ?></p>
            
            <p><strong>Manufacturing Date:</strong>
    <?= !empty($batch['manufacturing_date'])
        ? batchEscape($batch['manufacturing_date'])
        : 'Not recorded' ?>
</p>

            <p><strong>Status:</strong>
                <?= batchEscape($batch['status']) ?></p>
        </div>

        <div style="margin-top:25px;">
            <a href="inventory.php" class="btn btn-secondary">
                Back to Inventory
            </a>
        </div>
    </div>

    <!-- Batch Transaction History -->
    <div id="batch-history"
         style="background:#fff;padding:25px;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.08);margin-top:25px;">

        <h2>Batch Transaction History</h2>

        <p style="color:#666;">
            Records of stock received, deducted, returned, or adjusted
            for this batch.
        </p>

        <?php if (empty($batchHistory)): ?>

            <p style="padding:15px;background:#f8f9fa;border-radius:8px;">
                No transaction history found for this batch.
            </p>

        <?php else: ?>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;min-width:650px;">

                    <thead>
                        <tr style="background:#f3f4f6;text-align:left;">
                            <th style="padding:12px;border-bottom:1px solid #ddd;">Date</th>
                            <th style="padding:12px;border-bottom:1px solid #ddd;">Transaction</th>
                            <th style="padding:12px;border-bottom:1px solid #ddd;">Quantity</th>
                            <th style="padding:12px;border-bottom:1px solid #ddd;">Reference ID</th>
                            <th style="padding:12px;border-bottom:1px solid #ddd;">Remarks</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($batchHistory as $history): ?>
                            <tr>
                                <td style="padding:12px;border-bottom:1px solid #eee;">
                                    <?= batchEscape($history['transaction_date']) ?>
                                </td>

                                <td style="padding:12px;border-bottom:1px solid #eee;">
                                    <?php
                                    $type = $history['transaction_type'];

                                    $badgeColors = [
                                        'Stock In' => '#dcfce7',
                                        'Stock Out' => '#fee2e2',
                                        'Return' => '#dbeafe',
                                        'Adjustment' => '#fef3c7'
                                    ];

                                    $badgeColor = $badgeColors[$type] ?? '#e5e7eb';
                                    ?>

                                    <span style="display:inline-block;padding:5px 9px;border-radius:6px;background:<?= $badgeColor ?>;">
                                        <?= batchEscape($type) ?>
                                    </span>
                                </td>

                                <td style="padding:12px;border-bottom:1px solid #eee;">
                                    <?= (int)$history['quantity'] ?>
                                    <?= batchEscape($batch['unit']) ?>
                                </td>

                                <td style="padding:12px;border-bottom:1px solid #eee;">
                                    <?php if ($history['reference_id'] !== null): ?>
                                        <?= (int)$history['reference_id'] ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>

                                <td style="padding:12px;border-bottom:1px solid #eee;">
                                    <?= batchEscape($history['remarks'] ?? '') ?: '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

            <p style="margin-top:12px;color:#666;font-size:13px;">
                Showing <?= count($batchHistory) ?> transaction record(s).
                Newest transactions appear first.
            </p>

        <?php endif; ?>
    </div>
</div>

<?php include 'app/views/layouts/footer.php'; ?>
