<?php
/*
 * Shared add/edit form. Expects: $values (field => value), $errors (field => message),
 * $formAction (URL the form posts to), $submitLabel; optional $id (edit only).
 */
use App\Models\ContactModel;

$fieldError = static fn(string $f): string => isset($errors[$f]) ? '<p class="field-error">' . e($errors[$f]) . '</p>' : '';
$invalid    = static fn(string $f): string => isset($errors[$f]) ? ' class="invalid"' : '';
?>
<?php if ($errors): ?>
    <div class="flash flash-error"><?= e($errors['_form'] ?? 'Please fix the highlighted fields below.') ?></div>
<?php endif; ?>
<form method="post" action="<?= e($formAction) ?>" class="card form" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($id)): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>

    <label for="name">Name <span class="req">*</span></label>
    <input type="text" id="name" name="name" maxlength="100" value="<?= e($values['name']) ?>"<?= $invalid('name') ?>>
    <?= $fieldError('name') ?>

    <label for="email">Email</label>
    <input type="email" id="email" name="email" maxlength="150" value="<?= e($values['email']) ?>"<?= $invalid('email') ?>>
    <?= $fieldError('email') ?>

    <label for="phone">Phone</label>
    <input type="tel" id="phone" name="phone" maxlength="20" value="<?= e($values['phone']) ?>"<?= $invalid('phone') ?>>
    <?= $fieldError('phone') ?>

    <label for="group_name">Group</label>
    <select id="group_name" name="group_name"<?= $invalid('group_name') ?>>
        <?php foreach (ContactModel::GROUPS as $group): ?>
            <option value="<?= e($group) ?>"<?= $values['group_name'] === $group ? ' selected' : '' ?>><?= e($group) ?></option>
        <?php endforeach; ?>
    </select>
    <?= $fieldError('group_name') ?>

    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" rows="4" maxlength="2000"<?= $invalid('notes') ?>><?= e($values['notes']) ?></textarea>
    <?= $fieldError('notes') ?>

    <div class="actions">
        <button type="submit" class="btn"><?= e($submitLabel) ?></button>
        <a href="<?= e(url()) ?>" class="btn btn-secondary">Cancel</a>
    </div>
</form>
