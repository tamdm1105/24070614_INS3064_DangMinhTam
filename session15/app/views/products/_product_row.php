<?php
/*
 * One product row of the list table. Expects: $p (product row with category_name).
 * Used for the first, server-rendered page (works without JavaScript); public/js/app.js renderRow()
 * builds the same markup from the JSON API when the list is reloaded via AJAX.
 */
?>
<tr data-id="<?= (int) $p['id'] ?>">
    <td class="thumb-cell">
        <?php if ($p['image']): ?>
            <img src="uploads/<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
        <?php else: ?>
            <span class="no-image">No image</span>
        <?php endif; ?>
    </td>
    <td class="product-name"><a href="<?= e(url('/products/show', ['id' => $p['id']])) ?>"><?= e($p['name']) ?></a></td>
    <td><span class="tag"><?= e($p['category_name'] ?? 'Uncategorized') ?></span></td>
    <td class="price"><?= e(money($p['price'])) ?></td>
    <td class="row-actions">
        <a href="<?= e(url('/products/edit', ['id' => $p['id']])) ?>">Edit</a>
        <a href="<?= e(url('/products/delete', ['id' => $p['id']])) ?>" class="danger js-delete" data-id="<?= (int) $p['id'] ?>" data-name="<?= e($p['name']) ?>">Delete</a>
    </td>
</tr>
