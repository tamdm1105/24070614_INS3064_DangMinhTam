<?php
/*
 * Small global helpers used by views and controllers (functions, not classes, so they are loaded once
 * by public/index.php; every class is autoloaded).
 */
declare(strict_types=1);

/** Escapes a value for HTML output. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Builds a link through the front controller, e.g. url('/edit', ['id' => 3]) => index.php?route=/edit&id=3 */
function url(string $route = '/', array $params = []): string
{
    $query = $route === '/' ? $params : ['route' => $route] + $params;
    return 'index.php' . ($query ? '?' . http_build_query($query) : '');
}

/** Stores a one-time message shown on the next page. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Returns the pending flash message (and removes it), or null. */
function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = filter_input(INPUT_POST, 'csrf', FILTER_UNSAFE_RAW);
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}

/** Formats a price in Vietnamese đồng, e.g. 15990000 => "15.990.000 ₫" (decimals only when present). */
function money(string|int|float $amount): string
{
    $amount = (float) $amount;
    return number_format($amount, floor($amount) == $amount ? 0 : 2, ',', '.') . ' ₫';
}
