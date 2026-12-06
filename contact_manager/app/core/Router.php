<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Maps "METHOD /path" to [Controller class, action]. The path comes from ?route=
 * (e.g. index.php?route=/edit&id=3), so it works on XAMPP without mod_rewrite.
 */
final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, string $controller, string $action): void
    {
        $this->routes['GET'][$path] = [$controller, $action];
    }

    public function post(string $path, string $controller, string $action): void
    {
        $this->routes['POST'][$path] = [$controller, $action];
    }

    /** The requested route, normalised to "/" or "/edit" style. */
    public static function currentPath(): string
    {
        $route = filter_input(INPUT_GET, 'route', FILTER_UNSAFE_RAW);
        return '/' . trim(is_string($route) ? $route : '', '/');
    }

    public function dispatch(string $method, string $path): void
    {
        $handler = $this->routes[$method][$path] ?? null;
        if ($handler === null) {
            $otherMethod = $method === 'GET' ? 'POST' : 'GET';
            $status = isset($this->routes[$otherMethod][$path]) ? 405 : 404;   // known path, wrong method
            http_response_code($status);
            View::render('errors/not_found', [
                'pageTitle' => $status === 405 ? 'Method not allowed' : 'Page not found',
                'message'   => $status === 405 ? 'This page cannot be opened that way.' : 'The page you asked for does not exist.',
            ]);
            return;
        }
        [$controller, $action] = $handler;
        (new $controller())->$action();
    }
}
