<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/** Queries on `products` (prepared statements only): pagination, search, filter, CRUD, validation. */
final class ProductModel extends Model
{
    public const PER_PAGE = 10;
    private const SELECT = 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id';

    /**
     * One page of products matching the name search and/or category filter, newest first.
     * Returns ['items' => rows, 'total' => matching rows, 'page' => current page, 'pages' => page count].
     */
    public function paginate(string $search, ?int $categoryId, int $page): array
    {
        // Static SQL: an empty search / NULL category simply disables that condition.
        $filter = ' WHERE (? = \'\' OR p.name LIKE ?) AND (? IS NULL OR p.category_id = ?)';
        $like   = '%' . addcslashes($search, '%_\\') . '%';   // user's % and _ are literal
        $params = [[$search, PDO::PARAM_STR], [$like, PDO::PARAM_STR],
                   [$categoryId, $categoryId === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
                   [$categoryId, $categoryId === null ? PDO::PARAM_NULL : PDO::PARAM_INT]];

        $count = $this->db->prepare('SELECT COUNT(*) FROM products p' . $filter);
        $this->bind($count, $params)->execute();
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, $page), $pages);   // clamp out-of-range page numbers

        $stmt = $this->db->prepare(self::SELECT . $filter . ' ORDER BY p.created_at DESC, p.id DESC LIMIT ? OFFSET ?');
        $this->bind($stmt, [...$params, [self::PER_PAGE, PDO::PARAM_INT], [($page - 1) * self::PER_PAGE, PDO::PARAM_INT]])->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /** Binds [value, PDO::PARAM_*] pairs to the ? placeholders in order. */
    private function bind(\PDOStatement $stmt, array $params): \PDOStatement
    {
        foreach ($params as $i => [$value, $type]) {
            $stmt->bindValue($i + 1, $value, $type);
        }
        return $stmt;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $values): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (name, description, price, category_id, image) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute($this->params($values));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $values): void
    {
        $stmt = $this->db->prepare(
            'UPDATE products SET name = ?, description = ?, price = ?, category_id = ?, image = ? WHERE id = ?'
        );
        $stmt->execute([...$this->params($values), $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Validates text fields (the image is checked by ImageUploader). Returns [$values, $errors].
     * @param array<int, string> $categories valid category id => name
     */
    public function validate(array $input, array $categories): array
    {
        $field = static fn(string $k): string => trim(is_string($input[$k] ?? null) ? $input[$k] : '');
        $values = [
            'name'        => $field('name'),
            'description' => $field('description'),
            'price'       => $field('price'),
            'category_id' => $field('category_id'),
        ];
        $errors = [];
        if ($values['name'] === '') {
            $errors['name'] = 'Name is required.';
        } elseif (mb_strlen($values['name']) > 200) {
            $errors['name'] = 'Name must be at most 200 characters.';
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $values['price'])) {
            $errors['price'] = 'Price must be a number ≥ 0 with at most 2 decimals (max 99,999,999.99).';
        }
        if ($values['category_id'] !== '' && !isset($categories[(int) $values['category_id']])) {
            $errors['category_id'] = 'Please choose a category from the list.';
        }
        if (mb_strlen($values['description']) > 5000) {
            $errors['description'] = 'Description must be at most 5000 characters.';
        }
        return [$values, $errors];
    }

    private function params(array $values): array
    {
        return [
            $values['name'],
            $values['description'] !== '' ? $values['description'] : null,
            $values['price'],
            $values['category_id'] !== '' ? (int) $values['category_id'] : null,
            $values['image'] ?? null,
        ];
    }
}
