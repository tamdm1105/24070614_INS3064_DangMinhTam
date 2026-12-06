<?php
/* Edit form. Expects: $id, $values, $errors. */
$formAction  = url('/update');
$submitLabel = 'Update Contact';
?>
<h1>Edit Contact</h1>
<?php require __DIR__ . '/_form.php'; ?>
