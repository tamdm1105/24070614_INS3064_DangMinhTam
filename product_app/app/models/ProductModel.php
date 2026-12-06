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
        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = 'p.name LIKE ?';
            $params[] = '%' . addcslashes($search, '%_\\') . '%';   // user's % and _ are literal
        }
        if ($categoryId !== null) {
            $where[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare("SELECT COUNT(*) FROM products p$whereSql");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, $page), $pages);   // clamp out-of-range page numbers

        $stmt = $this->db->prepare(self::SELECT . "$whereSql ORDER BY p.created_at DESC, p.id DESC LIMIT ? OFFSET ?");
        foreach ($params as $i => $value) {
            $stmt->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(count($params) + 1, self::PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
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
