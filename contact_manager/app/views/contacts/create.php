<?php
/* Add form. Expects: $values, $errors. */
$formAction  = url('/store');
$submitLabel = 'Save Contact';
?>
<h1>Add New Contact</h1>
<?php require __DIR__ . '/_form.php'; ?>
