<?php
/*
 * Shared helpers: output escaping, flash messages, CSRF token, contact lookup and validation.
 * Loaded by config.php.
 */
declare(strict_types=1);

if (!defined('DB_HOST')) { http_response_code(403); exit; }   // partial: only usable via config.php pages

const GROUPS = ['Family', 'Friends', 'Work', 'Other', 'General'];

/** Escapes a value for HTML output. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Stores a one-time message shown on the next page load. */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Returns the pending flash message (and removes it), or null. */
function takeFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Rejects POST requests whose token doesn't match the session (cross-site form submits). */
function requireValidCsrf(): void
{
    $sent = (string) filter_input(INPUT_POST, 'csrf', FILTER_UNSAFE_RAW);
    if (!hash_equals(csrfToken(), $sent)) {
        setFlash('error', 'Your form expired. Please try again.');
        redirect('index.php');
    }
}

/** Reads a positive integer id from GET or POST; null when missing/invalid. */
function inputId(int $source): ?int
{
    $id = filter_input($source, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return is_int($id) ? $id : null;
}

/** Renders the shared "Contact not found" page (HTTP 404) and stops. */
function notFoundPage(): never
{
    http_response_code(404);
    $pageTitle = 'Contact not found';
    require __DIR__ . '/header.php';
    echo '<div class="card"><h1>Contact not found</h1><p>No contact matches this link.</p>'
        . '<a href="index.php" class="btn">Back to contacts</a></div>';
    require __DIR__ . '/footer.php';
    exit;
}

function findContact(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM contacts WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Validates the add/edit form. Returns [$values, $errors]; $errors is keyed by field.
 * $ignoreId lets the contact being edited keep its own email.
 */
function validateContact(?int $ignoreId = null): array
{
    $field  = static fn(string $name): string => trim((string) filter_input(INPUT_POST, $name, FILTER_UNSAFE_RAW));
    $values = [
        'name'       => $field('name'),
        'email'      => $field('email'),
        'phone'      => $field('phone'),
        'group_name' => $field('group_name'),
        'notes'      => $field('notes'),
    ];
    $errors = [];

    if ($values['name'] === '') {
        $errors['name'] = 'Name is required.';
    } elseif (mb_strlen($values['name']) > 100) {
        $errors['name'] = 'Name must be at most 100 characters.';
    }

    if ($values['email'] !== '') {
        if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false || strlen($values['email']) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        } else {
            $stmt = db()->prepare('SELECT COUNT(*) FROM contacts WHERE email = ? AND id <> ?');
            $stmt->execute([$values['email'], $ignoreId ?? 0]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors['email'] = 'This email already belongs to another contact.';
            }
        }
    }

    if ($values['phone'] !== '' && (strlen($values['phone']) > 20 || !preg_match('/^\+?[0-9 ().-]{6,}$/', $values['phone']))) {
        $errors['phone'] = 'Phone may contain digits, spaces, + ( ) . - (6–20 characters).';
    }

    if (mb_strlen($values['notes']) > 2000) {
        $errors['notes'] = 'Notes must be at most 2000 characters.';
    }

    if (!in_array($values['group_name'], GROUPS, true)) {
        $errors['group_name'] = 'Please choose a group from the list.';
    }

    return [$values, $errors];
}

/** Turns validated form values into query parameters (empty optional fields become NULL). */
function contactParams(array $values): array
{
    return [
        $values['name'],
        $values['email'] !== '' ? $values['email'] : null,
        $values['phone'] !== '' ? $values['phone'] : null,
        $values['group_name'],
        $values['notes'] !== '' ? $values['notes'] : null,
    ];
}
