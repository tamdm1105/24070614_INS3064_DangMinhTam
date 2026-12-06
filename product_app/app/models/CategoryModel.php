<?php
declare(strict_types=1);

namespace App\Models;

/** Queries on `categories` (prepared statements only) plus validation. */
final class CategoryModel extends Model
{
    /** All categories with how many products each has, alphabetically. */
    public function all(): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.name, c.description, c.created_at, COUNT(p.id) AS product_count
             FROM categories c LEFT JOIN products p ON p.category_id = c.id
             GROUP BY c.id, c.name, c.description, c.created_at
             ORDER BY c.name'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** id => name, for dropdowns. */
    public function options(): array
    {
        $stmt = $this->db->prepare('SELECT id, name FROM categories ORDER BY name');
        $stmt->execute();
        return array_column($stmt->fetchAll(), 'name', 'id');
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
             FROM categories c WHERE c.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $values): int
    {
        $stmt = $this->db->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
        $stmt->execute([$values['name'], $values['description'] !== '' ? $values['description'] : null]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $values): void
    {
        $stmt = $this->db->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
        $stmt->execute([$values['name'], $values['description'] !== '' ? $values['description'] : null, $id]);
    }

    /** Deletes the category; its products keep existing with category_id = NULL (FK ON DELETE SET NULL). */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    /** Returns [$values, $errors]. $ignoreId lets the category being edited keep its own name. */
    public function validate(array $input, ?int $ignoreId = null): array
    {
        $values = [
            'name'        => trim(is_string($input['name'] ?? null) ? $input['name'] : ''),
            'description' => trim(is_string($input['description'] ?? null) ? $input['description'] : ''),
        ];
        $errors = [];
        if ($values['name'] === '') {
            $errors['name'] = 'Name is required.';
        } elseif (mb_strlen($values['name']) > 100) {
            $errors['name'] = 'Name must be at most 100 characters.';
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM categories WHERE name = ? AND id <> ?');
            $stmt->execute([$values['name'], $ignoreId ?? 0]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors['name'] = 'A category with this name already exists.';
            }
        }
        if (mb_strlen($values['description']) > 2000) {
            $errors['description'] = 'Description must be at most 2000 characters.';
        }
        return [$values, $errors];
    }
}
