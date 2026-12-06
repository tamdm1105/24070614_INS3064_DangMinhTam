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

/**
 * Sends a JSON response (Homework 15 API): status code, Content-Type header and the encoded body.
 * JSON_HEX_* turns < > & ' " into \u escapes, so the JSON is also safe if a browser ever renders it as HTML.
 */
function json_response(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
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

/** Hidden CSRF field for forms (see App\Core\Csrf). */
function csrf_field(): string
{
    return \App\Core\Csrf::field();
}

/** Formats a price in Vietnamese đồng, e.g. 15990000 => "15.990.000 ₫" (decimals only when present). */
function money(string|int|float $amount): string
{
    $amount = (float) $amount;
    return number_format($amount, floor($amount) == $amount ? 0 : 2, ',', '.') . ' ₫';
}
