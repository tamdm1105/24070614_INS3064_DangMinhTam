<?php /* Delete confirmation. Expects: $product. Only the POST form deletes. */ ?>
<div class="card">
    <h1>Delete this product?</h1>
    <dl class="details">
        <dt>Name</dt><dd><?= e($product['name']) ?></dd>
        <dt>Category</dt><dd><?= e($product['category_name'] ?? 'Uncategorized') ?></dd>
        <dt>Price</dt><dd><?= e(money($product['price'])) ?></dd>
    </dl>
    <p class="warning-text">The product and its image will be removed. This cannot be undone.</p>
    <form method="post" action="<?= e(url('/products/delete')) ?>" class="actions">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
        <button type="submit" class="btn btn-danger">Yes, delete</button>
        <a href="<?= e(url('/products')) ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>
