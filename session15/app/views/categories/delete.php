<?php /* Delete confirmation. Expects: $category (with product_count). */ ?>
<div class="card">
    <h1>Delete category "<?= e($category['name']) ?>"?</h1>
    <?php if ((int) $category['product_count'] > 0): ?>
        <p class="warning-text"><?= (int) $category['product_count'] ?> product(s) in this category will be kept but become
            <strong>Uncategorized</strong> (the foreign key uses ON DELETE SET NULL).</p>
    <?php else: ?>
        <p>No products use this category.</p>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/categories/delete')) ?>" class="actions">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
        <button type="submit" class="btn btn-danger">Yes, delete</button>
        <a href="<?= e(url('/categories')) ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>
