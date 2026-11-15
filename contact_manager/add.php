<?php
/*
 * Dang Minh Tam (24070614) - Homework 10 - 2026-11-15
 * Add a contact: GET shows an empty form, POST validates and inserts.
 */
require __DIR__ . '/config.php';

$values = ['name' => '', 'email' => '', 'phone' => '', 'group_name' => 'General', 'notes' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    [$values, $errors] = validateContact();
    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO contacts (name, email, phone, group_name, notes) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute(contactParams($values));
            setFlash('success', "Contact \"{$values['name']}\" was added.");
            redirect('index.php');
        } catch (PDOException $ex) {
            // 23000 = integrity violation, e.g. the same email saved by a parallel request
            if ($ex->getCode() === '23000') {
                $errors['email'] = 'This email already belongs to another contact.';
            } else {
                $errors['_form'] = 'Could not save the contact. Please try again.';
            }
            error_log('Add contact failed: ' . $ex->getMessage());
        }
    }
}

$pageTitle   = 'Add Contact';
$formAction  = 'add.php';
$submitLabel = 'Save Contact';
require __DIR__ . '/header.php';
?>
<h1>Add New Contact</h1>
<?php require __DIR__ . '/form.php'; ?>
<?php require __DIR__ . '/footer.php'; ?>
