<?php
/*
 * Dang Minh Tam (24070614) - Homework 10 - 2026-11-15
 * Edit a contact: GET pre-fills the form from ?id=, POST validates and updates.
 */
require __DIR__ . '/config.php';

$id      = inputId(INPUT_GET);
$contact = $id !== null ? findContact($id) : null;

if ($contact === null) {
    notFoundPage();
}

$values = array_intersect_key($contact, array_flip(['name', 'email', 'phone', 'group_name', 'notes']));
$values = array_map(static fn($v) => (string) $v, $values);   // NULL columns -> '' for the form
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    [$values, $errors] = validateContact($id);
    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'UPDATE contacts SET name = ?, email = ?, phone = ?, group_name = ?, notes = ? WHERE id = ?'
            );
            $stmt->execute([...contactParams($values), $id]);
            setFlash('success', "Contact \"{$values['name']}\" was updated.");
            redirect('index.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors['email'] = 'This email already belongs to another contact.';
            } else {
                $errors['_form'] = 'Could not save the contact. Please try again.';
            }
            error_log('Edit contact failed: ' . $ex->getMessage());
        }
    }
}

$pageTitle   = 'Edit Contact';
$formAction  = 'edit.php?id=' . $id;
$submitLabel = 'Update Contact';
require __DIR__ . '/header.php';
?>
<h1>Edit Contact</h1>
<?php require __DIR__ . '/form.php'; ?>
<?php require __DIR__ . '/footer.php'; ?>
