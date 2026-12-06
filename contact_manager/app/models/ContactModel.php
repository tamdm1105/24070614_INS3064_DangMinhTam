<?php
declare(strict_types=1);

namespace App\Models;

/** All queries on `contacts` (prepared statements only) plus form validation rules. */
final class ContactModel extends Model
{
    public const GROUPS = ['Family', 'Friends', 'Work', 'Other', 'General'];
    // Column names can't be bound as parameters, so ORDER BY only ever uses this whitelist.
    public const SORTABLE = ['name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'group_name' => 'Group', 'created_at' => 'Created At'];
    public const FIELDS = ['name', 'email', 'phone', 'group_name', 'notes'];

    /** Contacts matching $search (name or email), ordered by a whitelisted column. */
    public function all(string $search = '', string $sort = 'name', string $dir = 'asc'): array
    {
        $sort = array_key_exists($sort, self::SORTABLE) ? $sort : 'name';
        $dir  = $dir === 'desc' ? 'DESC' : 'ASC';
        $sql = 'SELECT id, name, email, phone, group_name, created_at FROM contacts';
        $params = [];
        if ($search !== '') {
            $like   = '%' . addcslashes($search, '%_\\') . '%';   // % and _ typed by the user are literal
            $sql   .= ' WHERE name LIKE ? OR email LIKE ?';
            $params = [$like, $like];
        }
        $stmt = $this->db->prepare("$sql ORDER BY $sort $dir, id ASC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM contacts');
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM contacts WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function emailTaken(string $email, ?int $ignoreId = null): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM contacts WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $ignoreId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $values): int
    {
        $stmt = $this->db->prepare('INSERT INTO contacts (name, email, phone, group_name, notes) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute($this->params($values));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $values): void
    {
        $stmt = $this->db->prepare('UPDATE contacts SET name = ?, email = ?, phone = ?, group_name = ?, notes = ? WHERE id = ?');
        $stmt->execute([...$this->params($values), $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM contacts WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Validates submitted form data. Returns [$values, $errors]; $errors is keyed by field.
     * $ignoreId lets the contact being edited keep its own email.
     */
    public function validate(array $input, ?int $ignoreId = null): array
    {
        $values = [];
        foreach (self::FIELDS as $field) {
            $values[$field] = trim(is_string($input[$field] ?? null) ? $input[$field] : '');
        }
        $errors = [];

        if ($values['name'] === '') {
            $errors['name'] = 'Name is required.';
        } elseif (mb_strlen($values['name']) > 100) {
            $errors['name'] = 'Name must be at most 100 characters.';
        }
        if ($values['email'] !== '') {
            if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false || strlen($values['email']) > 150) {
                $errors['email'] = 'Please enter a valid email address.';
            } elseif ($this->emailTaken($values['email'], $ignoreId)) {
                $errors['email'] = 'This email already belongs to another contact.';
            }
        }
        if ($values['phone'] !== '' && (strlen($values['phone']) > 20 || !preg_match('/^\+?[0-9 ().-]{6,}$/', $values['phone']))) {
            $errors['phone'] = 'Phone may contain digits, spaces, + ( ) . - (6–20 characters).';
        }
        if (mb_strlen($values['notes']) > 2000) {
            $errors['notes'] = 'Notes must be at most 2000 characters.';
        }
        if (!in_array($values['group_name'], self::GROUPS, true)) {
            $errors['group_name'] = 'Please choose a group from the list.';
        }
        return [$values, $errors];
    }

    /** Validated values as query parameters (empty optional fields become NULL). */
    private function params(array $values): array
    {
        $orNull = static fn(string $v): ?string => $v !== '' ? $v : null;
        return [$values['name'], $orNull($values['email']), $orNull($values['phone']), $values['group_name'], $orNull($values['notes'])];
    }
}
