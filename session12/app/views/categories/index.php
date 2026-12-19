<?php /* Category list. Expects: $categories (with product_count). */ ?>
<div class="page-head">
    <h1>Categories</h1>
    <a href="<?= e(url('/categories/create')) ?>" class="btn">+ Add Category</a>
</div>
<?php if ($categories === []): ?>
    <div class="card empty">No categories yet.</div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Name</th><th>Description</th><th>Products</th><th>Created At</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><a href="<?= e(url('/products', ['category_id' => $c['id']])) ?>"><?= e($c['name']) ?></a></td>
                    <td class="wrap"><?= e($c['description']) ?></td>
                    <td><?= (int) $c['product_count'] ?></td>
                    <td><?= e(date('Y-m-d', strtotime($c['created_at']))) ?></td>
                    <td class="row-actions">
                        <a href="<?= e(url('/categories/edit', ['id' => $c['id']])) ?>">Edit</a> |
                        <a href="<?= e(url('/categories/delete', ['id' => $c['id']])) ?>" class="danger">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
