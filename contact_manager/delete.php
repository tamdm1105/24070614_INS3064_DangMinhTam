<?php
/*
 * Dang Minh Tam (24070614) - Homework 10 - 2026-11-15
 * Delete a contact: GET shows a confirmation page, only POST actually deletes.
 */
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $id   = inputId(INPUT_POST);
    $stmt = db()->prepare('DELETE FROM contacts WHERE id = ?');
    $stmt->execute([$id ?? 0]);
    if ($stmt->rowCount() === 1) {
        setFlash('success', 'The contact was deleted.');
    } else {
        setFlash('error', 'Contact not found — nothing was deleted.');
    }
    redirect('index.php');
}

$id      = inputId(INPUT_GET);
$contact = $id !== null ? findContact($id) : null;
if ($contact === null) {
    notFoundPage();
}
$pageTitle = 'Delete Contact';
require __DIR__ . '/header.php';
?>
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
        <form method="post" action="delete.php" class="actions">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int) $contact['id'] ?>">
            <button type="submit" class="btn btn-danger">Yes, delete</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
<?php require __DIR__ . '/footer.php'; ?>
