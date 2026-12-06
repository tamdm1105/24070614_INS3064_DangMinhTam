<?php
/* Registration form. Expects: $values (username, email), $errors. Passwords are never echoed back. */
$fieldError = static fn(string $f): string => isset($errors[$f]) ? '<p class="field-error">' . e($errors[$f]) . '</p>' : '';
$invalid    = static fn(string $f): string => isset($errors[$f]) ? ' class="invalid"' : '';
?>
<div class="auth-box">
    <h1>Create an account</h1>
    <?php if ($errors): ?><div class="flash flash-error">Please fix the highlighted fields below.</div><?php endif; ?>
    <form method="post" action="<?= e(url('/register')) ?>" class="card form" novalidate>
        <?= csrf_field() ?>
        <label for="username">Username</label>
        <input type="text" id="username" name="username" maxlength="50" value="<?= e($values['username']) ?>" autocomplete="username"<?= $invalid('username') ?>>
        <?= $fieldError('username') ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="100" value="<?= e($values['email']) ?>" autocomplete="email"<?= $invalid('email') ?>>
        <?= $fieldError('email') ?>

        <label for="password">Password (at least 8 characters)</label>
        <input type="password" id="password" name="password" autocomplete="new-password"<?= $invalid('password') ?>>
        <?= $fieldError('password') ?>

        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password"<?= $invalid('confirm_password') ?>>
        <?= $fieldError('confirm_password') ?>

        <div class="actions"><button type="submit" class="btn">Register</button></div>
        <p class="muted">Already registered? <a href="<?= e(url('/login')) ?>">Log in</a></p>
    </form>
</div>
