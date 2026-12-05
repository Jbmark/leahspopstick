
<?php include 'app/views/layouts/header.php'; ?>

<div class="container">
    <?php include 'app/views/layouts/sidebar.php'; ?>

    <div class="content">
        <h1>Edit Product</h1>
        <p>Update product information, category, price, and image.</p>

        <div class="card" style="max-width: 600px;">

            <?php if (!empty($error_message)) { ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error_message); ?>
                </div>
            <?php } ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="form-group">
                    <label>Product Name</label>
                    <input
                        name="product_name"
                        value="<?= htmlspecialchars($item['product_name']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <input
                        name="description"
                        value="<?= htmlspecialchars($item['description'] ?? ''); ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Product Category</label>
                    <select name="category" required>
                        <option value="Wooden Utensils"
                            <?= ($item['category'] ?? '') === 'Wooden Utensils' ? 'selected' : ''; ?>>
                            Wooden Utensils
                        </option>

                        <option value="Wooden Sticks"
                            <?= ($item['category'] ?? '') === 'Wooden Sticks' ? 'selected' : ''; ?>>
                            Wooden Sticks
                        </option>

                        <option value="Food Accessories"
                            <?= ($item['category'] ?? '') === 'Food Accessories' ? 'selected' : ''; ?>>
                            Food Accessories
                        </option>

                        <option value="Uncategorized"
                            <?= ($item['category'] ?? '') === 'Uncategorized' ? 'selected' : ''; ?>>
                            Uncategorized
                        </option>
                    </select>
                </div>

               
<div class="form-group">
    <label>Unit Measurement</label>
    <input
        name="unit"
        value="<?= htmlspecialchars($item['unit']); ?>"
        required
    >
</div>


<div class="form-group">
    <label>Pieces per Pack</label>
    <input
        type="number"
        name="pieces_per_pack"
        min="1"
        step="1"
        value="<?= htmlspecialchars((string) ($item['pieces_per_pack'] ?? '')); ?>"
        placeholder="e.g., 100"
    >
</div>

<div class="form-group">
    <label>Packs per Box</label>
    <input
        type="number"
        name="packs_per_box"
        min="1"
        step="1"
        value="<?= htmlspecialchars((string) ($item['packs_per_box'] ?? '')); ?>"
        placeholder="e.g., 100"
    >
</div>

<div class="form-group">
    <label>Total Pieces per Box</label>
    <input
        type="number"
        value="<?= htmlspecialchars((string) ($item['pieces_per_box'] ?? '')); ?>"
        readonly
    >
    <small style="color: #666;">
        Automatically calculated from pieces per pack × packs per box.
    </small>
</div>


                
<div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">

    <div class="form-group">
        <label>Retail Price per Box (₱)</label>
        <input
            name="selling_price"
            type="number"
            min="0"
            step="0.01"
            value="<?= htmlspecialchars((string) $item['selling_price']); ?>"
            required
        >
    </div>

    <div class="form-group">
        <label>Bulk Price per Box (₱)</label>
        <input
            name="bulk_price"
            type="number"
            min="0"
            step="0.01"
            value="<?= htmlspecialchars((string) ($item['bulk_price'] ?? '')); ?>"
            placeholder="0.00"
        >
    </div>

    <div class="form-group">
        <label>Reorder Level</label>
        <input
            name="reorder_level"
            type="number"
            min="0"
            step="1"
            value="<?= htmlspecialchars((string) $item['reorder_level']); ?>"
            required
        >
    </div>

</div>

                
<div class="form-group">
    <label>Current Product Image</label>

    <?php if (!empty($item['image'])) { ?>
        <div style="margin-bottom: 12px;">
            <img
                src="/public/<?= htmlspecialchars(
                    ltrim($item['image'], '/'),
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                alt="<?= htmlspecialchars(
                    $item['product_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                style="
                    display: block;
                    width: 180px;
                    height: 140px;
                    object-fit: contain;
                    background: #f5f5f5;
                    border: 1px solid #ddd;
                    border-radius: 8px;
                    padding: 5px;
                "
            >
        </div>
    <?php } else { ?>
        <p>No image uploaded yet.</p>
    <?php } ?>
</div>

                <div class="form-group">
                    <label>Replace Product Image (optional)</label>
                    <input
                        type="file"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >
                    <small>JPG, PNG, or WEBP. Maximum size: 5 MB.</small>
                </div>
                
               
<div class="form-group">
    <label>Existing Additional Product Images</label>

    <?php if (!empty($additionalImages)) { ?>
        <div style="display:flex; flex-wrap:wrap; gap:12px;">

            <?php foreach ($additionalImages as $galleryImage) { ?>

                <div style="
                    width:120px;
                    display:flex;
                    flex-direction:column;
                    gap:6px;
                ">

                    <img
                        src="/public/<?= htmlspecialchars(
                            ltrim($galleryImage['image_path'], '/'),
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                        alt="Additional product image"
                        style="
                            width:120px;
                            height:120px;
                            object-fit:cover;
                            border-radius:8px;
                            border:1px solid #ddd;
                        "
                    >

                    <button
                        type="submit"
                        name="delete_additional_image"
                        value="<?= (int) $galleryImage['image_id']; ?>"
                        formnovalidate
                        onclick="return confirm('Are you sure you want to delete this image?');"
                        style="
                            background:#FFEBEE;
                            color:#C62828;
                            border:1px solid #FFCDD2;
                            border-radius:6px;
                            padding:7px;
                            cursor:pointer;
                            font-size:13px;
                            font-weight:600;
                        "
                    >
                        Delete
                    </button>

                </div>

            <?php } ?>

        </div>
    <?php } else { ?>
        <p>No additional images uploaded yet.</p>
    <?php } ?>
</div>


<div class="form-group">
    <label>Upload More Product Images (Optional)</label>

    <p style="font-size:13px; color:#666;">
        Existing gallery images will be retained.
        JPG, PNG, or WEBP; maximum 5 MB per image.
    </p>

    <input
        type="file"
        name="additional_images[]"
        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
        multiple
    >
</div>
                <button
                    type="submit"
                    class="btn-login"
                    style="margin-top: 10px;"
                >
                    Update Product
                </button>

            </form>
        </div>
    </div>
</div>

<?php include 'app/views/layouts/footer.php'; ?>
