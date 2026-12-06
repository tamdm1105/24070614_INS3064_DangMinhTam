<?php
declare(strict_types=1);

namespace App\Core;

/** HTTP security headers, sent on every response by public/index.php before any output. */
final class Security
{
    public const HEADERS = [
        'X-Content-Type-Options'  => 'nosniff',                         // no MIME sniffing (e.g. image run as script)
        'X-Frame-Options'         => 'DENY',                            // no framing => no clickjacking
        'X-XSS-Protection'        => '1; mode=block',                   // legacy browsers' XSS filter
        'Referrer-Policy'         => 'strict-origin-when-cross-origin', // don't leak full URLs to other sites
        'Content-Security-Policy' => "default-src 'self'; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
                                   . "script-src 'self' https://cdn.jsdelivr.net https://code.jquery.com",   // no inline scripts; jQuery CDN
    ];

    public static function sendHeaders(): void
    {
        header_remove('X-Powered-By');   // don't advertise the PHP version
        foreach (self::HEADERS as $name => $value) {
            header("$name: $value");
        }
    }
}
