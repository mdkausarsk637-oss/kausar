<?php
/** @var callable $e */
$isEdit = $id !== null;
$action = $isEdit ? "/admin/products/$id/update" : '/admin/products';
$p = $product;
?>
<div class="page-head">
    <h1><?= $isEdit ? 'Edit Product' : 'Add Product' ?></h1>
    <a class="btn btn-outline" href="/admin/products">&larr; All products</a>
</div>

<?php if ($errors !== []): ?>
    <ul class="alert alert-error">
        <?php foreach ($errors as $err): ?><li><?= $e($err) ?></li><?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="<?= $e($action) ?>" class="card-form product-form">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label class="wide">Name <input name="name" value="<?= $e($p['name'] ?? '') ?>" maxlength="200" required></label>
    <label>SKU <input name="sku" value="<?= $e($p['sku'] ?? '') ?>" maxlength="60" required></label>
    <label>Slug <input name="slug" value="<?= $e($p['slug'] ?? '') ?>" maxlength="220" placeholder="auto from name"></label>
    <label>Category
        <select name="category_id" required>
            <option value="">Choose…</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $e($c['id']) ?>" <?= (string) ($p['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= $e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Brand
        <select name="brand_id">
            <option value="">None</option>
            <?php foreach ($brands as $b): ?>
                <option value="<?= $e($b['id']) ?>" <?= (string) ($p['brand_id'] ?? '') === (string) $b['id'] ? 'selected' : '' ?>><?= $e($b['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Service type
        <select name="service_type" required>
            <?php foreach ($serviceTypes as $t): ?>
                <option value="<?= $e($t) ?>" <?= ($p['service_type'] ?? '') === $t ? 'selected' : '' ?>><?= $e(ucwords(str_replace('_', ' ', $t))) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Delivery
        <select name="delivery_type">
            <?php foreach (['automatic', 'manual', 'rental'] as $d): ?>
                <option value="<?= $d ?>" <?= ($p['delivery_type'] ?? '') === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Regular price (₹) <input type="number" name="regular_price" step="0.01" min="0" value="<?= $e($p['regular_price'] ?? '') ?>" required></label>
    <label>Discount price (₹) <input type="number" name="discount_price" step="0.01" min="0" value="<?= $e($p['discount_price'] ?? '') ?>"></label>
    <label>Reseller price (₹) <input type="number" name="reseller_price" step="0.01" min="0" value="<?= $e($p['reseller_price'] ?? '') ?>"></label>
    <label>Processing time <input name="processing_time" maxlength="80" value="<?= $e($p['processing_time'] ?? '') ?>" placeholder="e.g. 1–24 hours"></label>
    <label>Stock status
        <select name="stock_status">
            <?php foreach (['in_stock' => 'In stock', 'limited' => 'Limited', 'out_of_stock' => 'Out of stock'] as $val => $label): ?>
                <option value="<?= $val ?>" <?= ($p['stock_status'] ?? '') === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Display order <input type="number" name="display_order" min="0" max="9999" value="<?= $e($p['display_order'] ?? 0) ?>"></label>
    <label class="wide">Description <textarea name="description" rows="4" maxlength="5000"><?= $e($p['description'] ?? '') ?></textarea></label>
    <label class="check"><input type="checkbox" name="is_active" <?= !empty($p['is_active']) ? 'checked' : '' ?>> Active (visible on storefront)</label>
    <label class="check"><input type="checkbox" name="is_featured" <?= !empty($p['is_featured']) ? 'checked' : '' ?>> Featured</label>
    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save Changes' : 'Create Product' ?></button>
</form>

<?php if ($isEdit): ?>
    <h2>Images</h2>
    <?php if ($images === []): ?>
        <p class="empty-state">No images yet.</p>
    <?php else: ?>
        <div class="image-grid">
            <?php foreach ($images as $img): ?>
                <figure>
                    <img src="<?= $e($img['path']) ?>" alt="">
                    <form method="post" action="/admin/products/<?= $e($id) ?>/images/<?= $e($img['id']) ?>/delete" class="inline-form">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                        <button class="btn btn-danger" type="submit" onclick="return confirm('Remove this image?')">Remove</button>
                    </form>
                </figure>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form method="post" action="/admin/products/<?= $e($id) ?>/images" enctype="multipart/form-data" class="card-form">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <label>Upload image (JPG, PNG or WebP, 2 MB max)
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
        </label>
        <button class="btn btn-primary" type="submit">Upload</button>
    </form>

    <h2>Actions</h2>
    <div class="page-actions">
        <form method="post" action="/admin/products/<?= $e($id) ?>/duplicate" class="inline-form">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <button class="btn btn-outline" type="submit">Duplicate</button>
        </form>
        <form method="post" action="/admin/products/<?= $e($id) ?>/delete" class="inline-form">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <button class="btn btn-danger" type="submit" onclick="return confirm('Delete this product? This cannot be undone.')">Delete</button>
        </form>
    </div>
<?php endif; ?>
