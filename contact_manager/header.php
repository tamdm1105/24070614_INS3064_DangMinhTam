<?php
/* Shared page header: expects $pageTitle; shows the pending flash message once. */
if (!defined('DB_HOST')) { http_response_code(403); exit; }   // partial: only usable via config.php pages
$flash = takeFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Contact Manager') ?> · Contact Manager</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <a href="index.php" class="brand">Contact Manager</a>
    <a href="add.php" class="btn">+ Add New Contact</a>
</header>
<main class="container">
<?php if ($flash): ?>
    <div class="flash flash-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
