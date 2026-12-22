<?php
declare(strict_types=1);

namespace App\Models;

/** Queries on `users` (prepared statements only) plus registration / profile validation. */
final class UserModel extends Model
{
    public const MIN_PASSWORD = 8;
    /** Every lookup is a fixed SQL string; nothing is ever concatenated into SQL. */
    private const FIND = [
        'id'       => 'SELECT * FROM users WHERE id = ?',
        'username' => 'SELECT * FROM users WHERE username = ?',
        'email'    => 'SELECT * FROM users WHERE email = ?',
    ];

    public function create(string $username, string $email, string $passwordHash): int
    {
        $stmt = $this->db->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
        $stmt->execute([$username, $email, $passwordHash]);
        return (int) $this->db->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        return $this->findBy('id', $id);
    }

    public function findByUsername(string $username): ?array
    {
        return $this->findBy('username', $username);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->findBy('email', $email);
    }

    /** Login accepts either the username or the email. */
    public function findByLogin(string $login): ?array
    {
        return str_contains($login, '@') ? $this->findByEmail($login) : $this->findByUsername($login);
    }

    public function updateEmail(int $id, string $email): void
    {
        $stmt = $this->db->prepare('UPDATE users SET email = ? WHERE id = ?');
        $stmt->execute([$email, $id]);
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([$passwordHash, $id]);
    }

    /** Stores the SHA-256 of the remember-me token (never the token itself); null clears it. */
    public function setRememberToken(int $id, ?string $tokenHash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET remember_token = ? WHERE id = ?');
        $stmt->execute([$tokenHash, $id]);
    }

    public function emailTaken(string $email, int $ignoreId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $ignoreId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Validates the registration form. Returns [$values (username, email), $errors]. */
    public function validateRegistration(array $input): array
    {
        $username = trim(self::str($input, 'username'));
        $email    = trim(self::str($input, 'email'));
        $errors   = [];

        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $errors['username'] = 'Username must be 3–50 characters: letters, digits, _ . -';
        } elseif ($this->findByUsername($username) !== null) {
            $errors['username'] = 'This username is already taken.';
        }
        if ($error = $this->emailError($email)) {
            $errors['email'] = $error;
        }
        $errors += $this->passwordErrors(self::str($input, 'password'), self::str($input, 'confirm_password'));
        return [['username' => $username, 'email' => $email], $errors];
    }

    /** Error message for an email (format, length, uniqueness) or null when it is fine. */
    public function emailError(string $email, int $ignoreId = 0): ?string
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 100) {
            return 'Please enter a valid email address (max 100 characters).';
        }
        return $this->emailTaken($email, $ignoreId) ? 'This email is already registered.' : null;
    }

    /** Errors for a new password + its confirmation, keyed by field. */
    public function passwordErrors(string $password, string $confirm, string $field = 'password'): array
    {
        if (strlen($password) < self::MIN_PASSWORD) {
            return [$field => 'Password must be at least ' . self::MIN_PASSWORD . ' characters.'];
        }
        if (strlen($password) > 72) {   // bcrypt only uses the first 72 bytes
            return [$field => 'Password must be at most 72 characters.'];
        }
        return $password === $confirm ? [] : ['confirm_password' => 'Passwords do not match.'];
    }

    private function findBy(string $column, int|string $value): ?array
    {
        $stmt = $this->db->prepare(self::FIND[$column]);
        $stmt->execute([$value]);
        return $stmt->fetch() ?: null;
    }

    private static function str(array $input, string $key): string
    {
        return is_string($input[$key] ?? null) ? $input[$key] : '';
    }
}
