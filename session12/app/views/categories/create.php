<?php
/* Add category. Expects: $values, $errors. */
$formAction  = url('/categories/store');
$submitLabel = 'Create Category';
?>
<h1>Add Category</h1>
<?php require __DIR__ . '/_form.php'; ?>
