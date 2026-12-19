<?php
/* Edit category. Expects: $id, $values, $errors. */
$formAction  = url('/categories/update');
$submitLabel = 'Update Category';
?>
<h1>Edit Category</h1>
<?php require __DIR__ . '/_form.php'; ?>
