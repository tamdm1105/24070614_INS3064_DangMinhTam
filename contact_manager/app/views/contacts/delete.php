<?php /* Delete confirmation. Expects: $contact. Only the POST form below deletes. */ ?>
<div class="card">
    <h1>Delete this contact?</h1>
    <dl class="details">
        <dt>Name</dt><dd><?= e($contact['name']) ?></dd>
        <dt>Email</dt><dd><?= e($contact['email']) ?: '—' ?></dd>
        <dt>Phone</dt><dd><?= e($contact['phone']) ?: '—' ?></dd>
        <dt>Group</dt><dd><?= e($contact['group_name']) ?></dd>
        <dt>Created</dt><dd><?= e($contact['created_at']) ?></dd>
    </dl>
    <p class="warning-text">This cannot be undone.</p>
    <form method="post" action="<?= e(url('/delete')) ?>" class="actions">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $contact['id'] ?>">
        <button type="submit" class="btn btn-danger">Yes, delete</button>
        <a href="<?= e(url()) ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>
