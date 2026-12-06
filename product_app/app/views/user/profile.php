<?php /* Profile. Expects: $user, $email (form value), $error. */ ?>
<h1>My Profile</h1>
<div class="card">
    <dl class="details">
        <dt>Username</dt><dd><?= e($user['username']) ?></dd>
        <dt>Email</dt><dd><?= e($user['email']) ?></dd>
        <dt>Registered</dt><dd><?= e(date('Y-m-d H:i', strtotime($user['created_at']))) ?></dd>
    </dl>
</div>

<h2>Change email</h2>
<form method="post" action="<?= e(url('/profile/email')) ?>" class="card form" novalidate>
    <?= csrf_field() ?>
    <label for="email">New email</label>
    <input type="email" id="email" name="email" maxlength="100" value="<?= e($email) ?>"<?= $error ? ' class="invalid"' : '' ?>>
    <?php if ($error): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
    <div class="actions">
        <button type="submit" class="btn">Update email</button>
        <a href="<?= e(url('/password')) ?>" class="btn btn-secondary">Change password</a>
    </div>
</form>
