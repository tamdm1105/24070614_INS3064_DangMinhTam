<?php /* Login form. Expects: $login (sticky), $remember, $error. */ ?>
<div class="auth-box">
    <h1>Log in</h1>
    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('/login')) ?>" class="card form" novalidate>
        <?= csrf_field() ?>
        <label for="login">Username or email</label>
        <input type="text" id="login" name="login" value="<?= e($login) ?>" autocomplete="username" required autofocus>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>

        <label class="checkbox"><input type="checkbox" name="remember" value="1"<?= $remember ? ' checked' : '' ?>> Remember me for 30 days</label>

        <div class="actions"><button type="submit" class="btn">Log in</button></div>
        <p class="muted">No account yet? <a href="<?= e(url('/register')) ?>">Register</a></p>
    </form>
</div>
