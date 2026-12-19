<?php /* Product detail. Expects: $product. */ ?>
<article class="card detail">
    <div class="detail-image">
        <?php if ($product['image']): ?>
            <img src="uploads/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
        <?php else: ?>
            <span class="no-image">No image</span>
        <?php endif; ?>
    </div>
    <div>
        <h1><?= e($product['name']) ?></h1>
        <p class="tag"><?= e($product['category_name'] ?? 'Uncategorized') ?></p>
        <p class="price"><?= e(money($product['price'])) ?></p>
        <p><?= nl2br(e($product['description'] ?? '')) ?></p>
        <p class="muted">Added <?= e($product['created_at']) ?> · updated <?= e($product['updated_at']) ?></p>
        <div class="actions">
            <a href="<?= e(url('/products/edit', ['id' => $product['id']])) ?>" class="btn">Edit</a>
            <a href="<?= e(url('/products/delete', ['id' => $product['id']])) ?>" class="btn btn-danger">Delete</a>
            <a href="<?= e(url('/products')) ?>" class="btn btn-secondary">Back to list</a>
        </div>
    </div>
</article>
