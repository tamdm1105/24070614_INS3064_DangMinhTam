<?php /* Error page (403 / 404 / 405). Expects: $pageTitle, $message. */ ?>
<div class="card">
    <h1><?= e($pageTitle) ?></h1>
    <p><?= e($message) ?></p>
    <a href="<?= e(url('/products')) ?>" class="btn">Back to products</a>
</div>
