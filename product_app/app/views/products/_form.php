<?php
/*
 * Shared product form. Expects: $values, $errors, $categories (id => name), $product (null when adding),
 * $formAction, $submitLabel. multipart/form-data so the image can be uploaded.
 */
$fieldError = static fn(string $f): string => isset($errors[$f]) ? '<p class="field-error">' . e($errors[$f]) . '</p>' : '';
$invalid    = static fn(string $f): string => isset($errors[$f]) ? ' class="invalid"' : '';
?>
<?php if ($errors): ?>
    <div class="flash flash-error">Please fix the highlighted fields below.</div>
<?php endif; ?>
<form method="post" action="<?= e($formAction) ?>" enctype="multipart/form-data" class="card form" novalidate>
    <?= csrf_field() ?>
    <?php if ($product): ?><input type="hidden" name="id" value="<?= (int) $product['id'] ?>"><?php endif; ?>

    <label for="name">Name <span class="req">*</span></label>
    <input type="text" id="name" name="name" maxlength="200" value="<?= e($values['name']) ?>"<?= $invalid('name') ?>>
    <?= $fieldError('name') ?>

    <label for="price">Price (₫) <span class="req">*</span></label>
    <input type="text" id="price" name="price" inputmode="decimal" placeholder="e.g. 199000" value="<?= e($values['price']) ?>"<?= $invalid('price') ?>>
    <?= $fieldError('price') ?>

    <label for="category_id">Category</label>
    <select id="category_id" name="category_id"<?= $invalid('category_id') ?>>
        <option value="">— Uncategorized —</option>
        <?php foreach ($categories as $id => $name): ?>
            <option value="<?= (int) $id ?>"<?= (string) $values['category_id'] === (string) $id ? ' selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
    </select>
    <?= $fieldError('category_id') ?>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="4" maxlength="5000"<?= $invalid('description') ?>><?= e($values['description']) ?></textarea>
    <?= $fieldError('description') ?>

    <label for="image">Image (JPEG, PNG or GIF, max 2 MB)<?= $product && $product['image'] ? ' — leave empty to keep the current one' : '' ?></label>
    <?php if ($product && $product['image']): ?>
        <img src="uploads/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" class="current-image">
    <?php endif; ?>
    <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif"<?= $invalid('image') ?>>
    <?= $fieldError('image') ?>

    <div class="actions">
        <button type="submit" class="btn"><?= e($submitLabel) ?></button>
        <a href="<?= e(url('/products')) ?>" class="btn btn-secondary">Cancel</a>
    </div>
</form>
