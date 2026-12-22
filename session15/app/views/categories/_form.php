<?php
/* Shared category form. Expects: $values, $errors, $formAction, $submitLabel; optional $id (edit). */
$fieldError = static fn(string $f): string => isset($errors[$f]) ? '<p class="field-error">' . e($errors[$f]) . '</p>' : '';
$invalid    = static fn(string $f): string => isset($errors[$f]) ? ' class="invalid"' : '';
?>
<?php if ($errors): ?>
    <div class="flash flash-error">Please fix the highlighted fields below.</div>
<?php endif; ?>
<form method="post" action="<?= e($formAction) ?>" class="card form" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($id)): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>

    <label for="name">Name <span class="req">*</span></label>
    <input type="text" id="name" name="name" maxlength="100" value="<?= e($values['name']) ?>"<?= $invalid('name') ?>>
    <?= $fieldError('name') ?>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="3" maxlength="2000"<?= $invalid('description') ?>><?= e($values['description']) ?></textarea>
    <?= $fieldError('description') ?>

    <div class="actions">
        <button type="submit" class="btn"><?= e($submitLabel) ?></button>
        <a href="<?= e(url('/categories')) ?>" class="btn btn-secondary">Cancel</a>
    </div>
</form>
