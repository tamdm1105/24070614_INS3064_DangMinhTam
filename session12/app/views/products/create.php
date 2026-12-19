<?php
/* Add product. Expects: $values, $errors, $categories, $product (null). */
$formAction  = url('/products/store');
$submitLabel = 'Create Product';
?>
<h1>Add Product</h1>
<?php require __DIR__ . '/_form.php'; ?>
