<?php /* Error page. Expects: $pageTitle, $message. */ ?>
<div class="card">
    <h1><?= e($pageTitle) ?></h1>
    <p><?= e($message) ?></p>
    <a href="<?= e(url()) ?>" class="btn">Back to contacts</a>
</div>
