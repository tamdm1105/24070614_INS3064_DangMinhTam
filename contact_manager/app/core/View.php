<?php
declare(strict_types=1);

namespace App\Core;

/** Renders app/views/<name>.php inside app/views/layout.php. */
final class View
{
    public static function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require self::path($view);
        $content = ob_get_clean();   // the page body, printed by the layout
        require self::path('layout');
    }

    private static function path(string $view): string
    {
        return dirname(__DIR__) . '/views/' . $view . '.php';
    }
}
