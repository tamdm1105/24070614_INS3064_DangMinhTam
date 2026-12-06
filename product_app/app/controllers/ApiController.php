<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\ImageUploader;
use App\Models\CategoryModel;
use App\Models\ProductModel;

/**
 * JSON API for the jQuery front end (public/js/app.js). Every response has the same shape:
 *   success: {"success": true, "data": ..., "message": "..."}            (200 / 201)
 *   failure: {"success": false, "errors": {...}, "message": "..."}       (400 / 404; 401/403/405/500 come from Router / index.php)
 * Same models, validation and upload checks as the HTML pages (ProductController), so both paths behave alike.
 */
final class ApiController extends Controller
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

    /** GET /api/products?search=&category_id=&page= : one page (10) of matching products, newest first. */
    public function products(): void
    {
        $search = trim((string) filter_input(INPUT_GET, 'search', FILTER_UNSAFE_RAW));
        $cat    = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page   = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
        $result = $this->products->paginate($search, is_int($cat) ? $cat : null, $page);
        json_response(200, [
            'success' => true,
            'data'    => array_map(self::present(...), $result['items']),
            'meta'    => ['total' => $result['total'], 'page' => $result['page'], 'pages' => $result['pages'],
                          'per_page' => ProductModel::PER_PAGE],
            'message' => $result['total'] . ' product(s) found',
        ]);
    }

    /** POST /api/products (multipart FormData, optional "image" file) : 201 with the new product, or 400 with field errors. */
    public function store(): void
    {
        [$values, $errors] = $this->products->validate($_POST, $this->categories->options());
        if (!$errors) {
            [$image, $imageError] = $this->uploader->store($_FILES['image'] ?? null);
            if ($imageError === null) {
                $id = $this->products->create($values + ['image' => $image]);
                json_response(201, ['success' => true, 'data' => self::present($this->products->find($id)),
                                    'message' => 'Product created successfully.']);
                return;
            }
            $errors['image'] = $imageError;
        }
        json_response(400, ['success' => false, 'errors' => $errors, 'message' => 'Validation failed']);
    }

    /** DELETE /api/products/{id} : deletes the row and its image file. */
    public function destroy(int $id): void
    {
        $product = $this->products->find($id);
        if ($product === null || !$this->products->delete($id)) {
            json_response(404, ['success' => false, 'errors' => (object) [], 'message' => 'Product not found — nothing was deleted.']);
            return;
        }
        $this->uploader->delete($product['image']);
        json_response(200, ['success' => true, 'data' => ['id' => $id], 'message' => 'Product deleted successfully.']);
    }

    /** GET /api/categories : all categories with their product counts. */
    public function categories(): void
    {
        $data = array_map(static fn(array $c): array => [
            'id' => (int) $c['id'], 'name' => $c['name'], 'product_count' => (int) $c['product_count'],
        ], $this->categories->all());
        json_response(200, ['success' => true, 'data' => $data, 'message' => count($data) . ' category(ies)']);
    }

    /** The public JSON shape of a product row (typed values + ready-made links for the table). */
    private static function present(array $p): array
    {
        $id = (int) $p['id'];
        return [
            'id'              => $id,
            'name'            => $p['name'],
            'description'     => $p['description'],
            'price'           => (float) $p['price'],
            'price_formatted' => money($p['price']),
            'category_id'     => $p['category_id'] === null ? null : (int) $p['category_id'],
            'category_name'   => $p['category_name'],
            'image_url'       => $p['image'] ? 'uploads/' . $p['image'] : null,
            'created_at'      => $p['created_at'],
            'urls'            => [
                'show'   => url('/products/show', ['id' => $id]),
                'edit'   => url('/products/edit', ['id' => $id]),
                'delete' => url('/products/delete', ['id' => $id]),
            ],
        ];
    }
}
