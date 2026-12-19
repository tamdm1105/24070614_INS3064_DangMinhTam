<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\ImageUploader;
use App\Models\CategoryModel;
use App\Models\ProductModel;

/** Product pages: paginated list with search + category filter, detail, create/store, edit/update, delete. */
final class ProductController extends Controller
{
    private ProductModel $products;
    private CategoryModel $categories;
    private ImageUploader $uploader;

    public function __construct()
    {
        $this->products   = new ProductModel();
        $this->categories = new CategoryModel();
        $this->uploader   = new ImageUploader(BASE_PATH . '/public/uploads');
    }

    /** GET /products?q=&category_id=&page= */
    public function index(): void
    {
        $q    = trim((string) filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW));
        $cat  = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
        $this->view('products/index', [
            'pageTitle'  => 'Products',
            'result'     => $this->products->paginate($q, is_int($cat) ? $cat : null, $page),
            'categories' => $this->categories->options(),
            'q' => $q, 'categoryId' => is_int($cat) ? $cat : null,
        ]);
    }

    /** GET /products/show?id= */
    public function show(): void
    {
        $product = $this->findFromQuery();
        if ($product !== null) {
            $this->view('products/show', ['pageTitle' => $product['name'], 'product' => $product]);
        }
    }

    public function create(): void
    {
        $this->form('products/create', ['name' => '', 'description' => '', 'price' => '', 'category_id' => '']);
    }

    /** POST /products/store */
    public function store(): void
    {
        $this->requireCsrf();
        [$values, $errors] = $this->products->validate($_POST, $this->categories->options());
        if (!$errors) {
            [$image, $imageError] = $this->uploader->store($_FILES['image'] ?? null);
            if ($imageError === null) {
                $this->products->create($values + ['image' => $image]);
                flash('success', 'Product created successfully.');
                $this->redirect('/products');
            }
            $errors['image'] = $imageError;
        }
        $this->form('products/create', $values, $errors);
    }

    public function edit(): void
    {
        $product = $this->findFromQuery();
        if ($product !== null) {
            $values = array_map(static fn($v) => (string) $v, $product);
            $this->form('products/edit', $values, [], $product);
        }
    }

    /** POST /products/update : the new image (optional) replaces the old one. */
    public function update(): void
    {
        $this->requireCsrf();
        $id = $this->inputId(INPUT_POST);
        $product = $id !== null ? $this->products->find($id) : null;
        if ($product === null) {
            $this->notFound('Product');
            return;
        }
        [$values, $errors] = $this->products->validate($_POST, $this->categories->options());
        if (!$errors) {
            [$image, $imageError] = $this->uploader->store($_FILES['image'] ?? null);
            if ($imageError === null) {
                $this->products->update($id, $values + ['image' => $image ?? $product['image']]);
                if ($image !== null) {
                    $this->uploader->delete($product['image']);
                }
                flash('success', 'Product updated successfully.');
                $this->redirect('/products');
            }
            $errors['image'] = $imageError;
        }
        $this->form('products/edit', $values + ['id' => (string) $id], $errors, $product);
    }

    /** GET /products/delete?id= confirms; POST deletes the row and its image file. */
    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireCsrf();
            $id = $this->inputId(INPUT_POST);
            $product = $id !== null ? $this->products->find($id) : null;
            if ($product !== null && $this->products->delete($id)) {
                $this->uploader->delete($product['image']);
                flash('success', 'Product deleted successfully.');
            } else {
                flash('error', 'Product not found — nothing was deleted.');
            }
            $this->redirect('/products');
        }
        $product = $this->findFromQuery();
        if ($product !== null) {
            $this->view('products/delete', ['pageTitle' => 'Delete Product', 'product' => $product]);
        }
    }

    /** Product from ?id=, or renders the 404 page and returns null. */
    private function findFromQuery(): ?array
    {
        $id = $this->inputId(INPUT_GET);
        $product = $id !== null ? $this->products->find($id) : null;
        if ($product === null) {
            $this->notFound('Product');
        }
        return $product;
    }

    private function form(string $view, array $values, array $errors = [], ?array $product = null): void
    {
        $this->view($view, [
            'pageTitle'  => $product ? 'Edit Product' : 'Add Product',
            'values'     => $values,
            'errors'     => $errors,
            'product'    => $product,
            'categories' => $this->categories->options(),
        ]);
    }
}
