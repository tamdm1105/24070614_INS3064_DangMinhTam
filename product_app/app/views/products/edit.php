<?php
/* Edit product. Expects: $values, $errors, $categories, $product. */
$formAction  = url('/products/update');
$submitLabel = 'Update Product';
?>
<h1>Edit Product</h1>
<?php require __DIR__ . '/_form.php'; ?>
