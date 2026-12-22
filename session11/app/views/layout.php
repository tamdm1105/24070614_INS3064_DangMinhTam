<?php
/* Shared layout: header, one-time flash message, the page's $content, footer. */
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Contact Manager') ?> · Contact Manager</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="topbar">
    <a href="<?= e(url()) ?>" class="brand">Contact Manager</a>
    <a href="<?= e(url('/create')) ?>" class="btn">+ Add New Contact</a>
</header>
<main class="container">
<?php if ($flash): ?>
    <div class="flash flash-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?= $content ?>
</main>
<footer class="footer">INS3064 · Homework 11 (MVC) · Dang Minh Tam (24070614)</footer>
</body>
</html>
