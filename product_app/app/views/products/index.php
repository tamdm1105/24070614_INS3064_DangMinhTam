<?php
/* Product list. Expects: $result (items,total,page,pages), $categories (id => name), $q, $categoryId. */
$filters = array_filter(['q' => $q, 'category_id' => $categoryId], static fn($v) => $v !== '' && $v !== null);   // kept on every pagination link
$pageUrl = static fn(int $p): string => url('/products', $filters + ['page' => $p]);
?>
<div class="page-head">
    <h1>Products</h1>
    <a href="<?= e(url('/products/create')) ?>" class="btn">+ Add Product</a>
</div>

<form method="get" action="index.php" class="filters">
    <input type="hidden" name="route" value="/products">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name" aria-label="Search by name">
    <select name="category_id" aria-label="Category">
        <option value="">All categories</option>
        <?php foreach ($categories as $id => $name): ?>
            <option value="<?= (int) $id ?>"<?= $categoryId === (int) $id ? ' selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn">Filter</button>
    <?php if ($filters): ?><a href="<?= e(url('/products')) ?>" class="btn btn-secondary">Reset</a><?php endif; ?>
</form>

<p class="count"><strong><?= $result['total'] ?></strong> product(s) · page <?= $result['page'] ?> of <?= $result['pages'] ?></p>

<?php if ($result['items'] === []): ?>
    <div class="card empty">No products found.</div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($result['items'] as $p): ?>
            <article class="product-card">
                <a href="<?= e(url('/products/show', ['id' => $p['id']])) ?>" class="thumb">
                    <?php if ($p['image']): ?>
                        <img src="uploads/<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
                    <?php else: ?>
                        <span class="no-image">No image</span>
                    <?php endif; ?>
                </a>
                <div class="product-body">
                    <h2 class="product-name"><a href="<?= e(url('/products/show', ['id' => $p['id']])) ?>"><?= e($p['name']) ?></a></h2>
                    <p class="tag"><?= e($p['category_name'] ?? 'Uncategorized') ?></p>
                    <p class="price"><?= e(money($p['price'])) ?></p>
                    <p class="row-actions">
                        <a href="<?= e(url('/products/edit', ['id' => $p['id']])) ?>">Edit</a> |
                        <a href="<?= e(url('/products/delete', ['id' => $p['id']])) ?>" class="danger">Delete</a>
                    </p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($result['pages'] > 1): ?>
    <nav class="pagination" aria-label="Pages">
        <?php if ($result['page'] > 1): ?>
            <a href="<?= e($pageUrl($result['page'] - 1)) ?>">&laquo; Previous</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <?php if ($i === $result['page']): ?>
                <span class="current" aria-current="page"><?= $i ?></span>
            <?php else: ?>
                <a href="<?= e($pageUrl($i)) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($result['page'] < $result['pages']): ?>
            <a href="<?= e($pageUrl($result['page'] + 1)) ?>">Next &raquo;</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
