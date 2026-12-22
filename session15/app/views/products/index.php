<?php
/*
 * Product list. Expects: $result (items,total,page,pages), $categories (id => name), $q, $categoryId.
 * Without JavaScript this is a normal PHP page (GET filter form, links). With JavaScript, public/js/app.js
 * takes over: rows are (re)loaded from /api/products, live search, category filter, add-in-a-modal and delete via AJAX.
 */
$filters = array_filter(['q' => $q, 'category_id' => $categoryId], static fn($v) => $v !== '' && $v !== null);   // kept on every pagination link
$pageUrl = static fn(int $p): string => url('/products', $filters + ['page' => $p]);
?>
<div class="page-head">
    <h1>Products</h1>
    <a href="<?= e(url('/products/create')) ?>" class="btn" id="add-product-btn">+ Add Product</a>
</div>

<form method="get" action="index.php" class="filters" id="filter-form">
    <input type="hidden" name="route" value="/products">
    <input type="search" name="q" id="search-input" value="<?= e($q) ?>" placeholder="Search by name" aria-label="Search by name" autocomplete="off">
    <select name="category_id" id="category-filter" aria-label="Category">
        <option value="">All categories</option>
        <?php foreach ($categories as $id => $name): ?>
            <option value="<?= (int) $id ?>"<?= $categoryId === (int) $id ? ' selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn">Filter</button>
    <a href="<?= e(url('/products')) ?>" class="btn btn-secondary" id="reset-filters"<?= $filters ? '' : ' hidden' ?>>Reset</a>
</form>

<p class="count" id="product-count"><strong><?= $result['total'] ?></strong> product(s) · page <?= $result['page'] ?> of <?= $result['pages'] ?></p>

<div class="table-wrap">
    <table class="data products-table" id="product-table">
        <thead>
            <tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($result['items'] as $p): ?>
                <?php require __DIR__ . '/_product_row.php'; ?>
            <?php endforeach; ?>
            <?php if ($result['items'] === []): ?>
                <tr class="empty-row"><td colspan="5">No products found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<nav class="pagination" id="pagination" aria-label="Pages">
    <?php if ($result['pages'] > 1): ?>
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
    <?php endif; ?>
</nav>

<?php /* "Add product" modal (opened by app.js; the link above goes to the normal create page without JavaScript). */
$values = ['name' => '', 'description' => '', 'price' => '', 'category_id' => ''];
$errors = [];
$product = null;
$formAction = url('/products/store');
$submitLabel = 'Create Product';
?>
<dialog id="product-modal" class="modal" aria-labelledby="product-modal-title">
    <div class="modal-head">
        <h2 id="product-modal-title">Add Product</h2>
        <button type="button" class="modal-close" aria-label="Close">&times;</button>
    </div>
    <?php require __DIR__ . '/_form.php'; ?>
</dialog>
