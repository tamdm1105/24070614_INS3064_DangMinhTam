<?php
/* Change password. Expects: $errors. */
$fieldError = static fn(string $f): string => isset($errors[$f]) ? '<p class="field-error">' . e($errors[$f]) . '</p>' : '';
$invalid    = static fn(string $f): string => isset($errors[$f]) ? ' class="invalid"' : '';
?>
<h1>Change Password</h1>
<form method="post" action="<?= e(url('/password')) ?>" class="card form" novalidate>
    <?= csrf_field() ?>
    <label for="current_password">Current password</label>
    <input type="password" id="current_password" name="current_password" autocomplete="current-password"<?= $invalid('current_password') ?>>
    <?= $fieldError('current_password') ?>

    <label for="new_password">New password (at least 8 characters)</label>
    <input type="password" id="new_password" name="new_password" autocomplete="new-password"<?= $invalid('new_password') ?>>
    <?= $fieldError('new_password') ?>

    <label for="confirm_password">Confirm new password</label>
    <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password"<?= $invalid('confirm_password') ?>>
    <?= $fieldError('confirm_password') ?>

    <div class="actions">
        <button type="submit" class="btn">Change password</button>
        <a href="<?= e(url('/profile')) ?>" class="btn btn-secondary">Cancel</a>
    </div>
</form>
