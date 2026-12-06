<?php
/* Shared responsive layout: navigation, one-time flash message, the page's $content, footer. */
$flash = take_flash();
$current = \App\Core\Router::currentPath();
$navClass = static fn(string $prefix): string => str_starts_with($current, $prefix) ? ' class="active"' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Product Manager') ?> · Product Manager</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
    <a href="<?= e(url('/products')) ?>" class="brand">Product Manager</a>
    <nav class="nav">
        <?php if (\App\Core\Auth::check()): ?>
            <a href="<?= e(url('/products')) ?>"<?= $current === '/' ? ' class="active"' : $navClass('/products') ?>>Products</a>
            <a href="<?= e(url('/categories')) ?>"<?= $navClass('/categories') ?>>Categories</a>
            <a href="<?= e(url('/profile')) ?>"<?= $navClass('/profile') . $navClass('/password') ?>>👤 <?= e($_SESSION['username']) ?></a>
            <form method="post" action="<?= e(url('/logout')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="link">Log out</button>
            </form>
        <?php else: ?>
            <a href="<?= e(url('/login')) ?>"<?= $navClass('/login') ?>>Log in</a>
            <a href="<?= e(url('/register')) ?>"<?= $navClass('/register') ?>>Register</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
<?php if ($flash): ?>
    <div class="flash flash-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?= $content ?>
</main>
<footer class="footer">INS3064 · Homework 14 · Dang Minh Tam (24070614)</footer>
</body>
</html>
