<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Maps "METHOD /path" to [Controller class, action, access]. The path comes from ?route=
 * (e.g. index.php?route=/products/edit&id=3), so it works on XAMPP without mod_rewrite.
 * A "{id}" segment (e.g. /api/products/{id}) matches a positive number, passed to the action as an int.
 *
 * Every POST/DELETE must carry a valid CSRF token (Csrf) or it is answered with 403 Forbidden before any controller runs.
 * Access: AUTH routes need a logged-in user (pages send visitors to /login, the JSON API answers 401), GUEST routes
 * (login, register) are only for visitors (logged-in users are sent to /products).
 * Errors under /api/ are JSON ({"success": false, "message": ...}); everywhere else they are HTML pages.
 */
final class Router
{
    public const AUTH = 'auth';
    public const GUEST = 'guest';

    /** @var array<string, array<string, array{0: class-string, 1: string, 2: string}>> */
    private array $routes = ['GET' => [], 'POST' => [], 'DELETE' => []];

    public function get(string $path, string $controller, string $action, string $access = self::AUTH): void
    {
        $this->routes['GET'][$path] = [$controller, $action, $access];
    }

    public function post(string $path, string $controller, string $action, string $access = self::AUTH): void
    {
        $this->routes['POST'][$path] = [$controller, $action, $access];
    }

    public function delete(string $path, string $controller, string $action, string $access = self::AUTH): void
    {
        $this->routes['DELETE'][$path] = [$controller, $action, $access];
    }

    /** The requested route, normalised to "/" or "/edit" style. */
    public static function currentPath(): string
    {
        $route = filter_input(INPUT_GET, 'route', FILTER_UNSAFE_RAW);
        return '/' . trim(is_string($route) ? $route : '', '/');
    }

    public static function isApi(string $path): bool
    {
        return str_starts_with($path, '/api/');
    }

    public function dispatch(string $method, string $path): void
    {
        $api = self::isApi($path);
        [$handler, $params] = $this->match($method, $path);
        if ($handler === null) {
            $knownPath = array_filter(array_keys($this->routes), fn($m) => $this->match($m, $path)[0] !== null);
            $knownPath
                ? self::fail($api, 405, 'Method not allowed', 'This page cannot be opened that way.')
                : self::fail($api, 404, 'Page not found', 'The page you asked for does not exist.');
            return;
        }
        if ($method === 'POST' && $_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            // body larger than post_max_size: PHP discarded every field
            self::fail($api, 413, 'Upload too large', 'The request was too large (images may be at most 2 MB). Go back and choose a smaller file.');
            return;
        }
        if ($method !== 'GET' && !Csrf::validate(Csrf::fromRequest())) {
            self::fail($api, 403, '403 Forbidden', 'The security token (CSRF) is missing or invalid. Go back, reload the page and try again.');
            return;
        }
        [$controller, $action, $access] = $handler;
        if ($access === self::AUTH && !Auth::check()) {
            if ($api) {
                self::fail(true, 401, 'Unauthorized', 'Your session has expired. Please log in again.');
                return;
            }
            flash('error', 'Please log in to continue.');
            self::redirect('/login');
        }
        if ($access === self::GUEST && Auth::check()) {
            self::redirect('/products');
        }
        (new $controller())->$action(...$params);
    }

    /**
     * The handler for this method + path and the values of its {id} segments.
     * @return array{0: ?array, 1: list<int>}
     */
    private function match(string $method, string $path): array
    {
        $routes = $this->routes[$method] ?? [];
        if (isset($routes[$path])) {
            return [$routes[$path], []];
        }
        foreach ($routes as $pattern => $handler) {
            if (str_contains($pattern, '{id}')) {
                $regex = '#^' . str_replace('\{id\}', '([1-9]\d{0,9})', preg_quote($pattern, '#')) . '$#D';
                if (preg_match($regex, $path, $m)) {
                    return [$handler, array_map('intval', array_slice($m, 1))];
                }
            }
        }
        return [null, []];
    }

    /** Error response: JSON for the API, the HTML error page otherwise. */
    private static function fail(bool $api, int $status, string $title, string $message): void
    {
        if ($api) {
            json_response($status, ['success' => false, 'errors' => (object) [], 'message' => $message]);
            return;
        }
        http_response_code($status);
        View::render('errors/error', ['pageTitle' => $title, 'message' => $message]);
    }

    private static function redirect(string $route): never
    {
        header('Location: ' . url($route));
        exit;
    }
}
