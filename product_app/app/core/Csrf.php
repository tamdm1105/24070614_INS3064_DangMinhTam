<?php
declare(strict_types=1);

namespace App\Core;

/**
 * CSRF protection: one random token per session, embedded in every form as the hidden field "csrf_token"
 * (or sent as the X-CSRF-Token header by JavaScript). The Router checks it on EVERY POST before any
 * controller runs; a missing or wrong token gets 403 Forbidden.
 */
final class Csrf
{
    public const FIELD = 'csrf_token';
    public const HEADER = 'HTTP_X_CSRF_TOKEN';

    public static function token(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    /** Hidden input to put inside every <form method="post">. */
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . self::token() . '">';
    }

    /** Constant-time comparison of the submitted token with the session's token. */
    public static function validate(mixed $submitted): bool
    {
        return is_string($submitted) && $submitted !== '' && hash_equals(self::token(), $submitted);
    }

    /** Token sent with the current request: form field first, then the AJAX header. */
    public static function fromRequest(): mixed
    {
        return $_POST[self::FIELD] ?? $_SERVER[self::HEADER] ?? null;
    }
}
