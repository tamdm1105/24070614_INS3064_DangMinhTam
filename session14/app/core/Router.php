<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Maps "METHOD /path" to [Controller class, action, access]. The path comes from ?route=
 * (e.g. index.php?route=/products/edit&id=3), so it works on XAMPP without mod_rewrite.
 *
 * Every POST must carry a valid CSRF token (Csrf) or it is answered with 403 Forbidden before any controller runs.
 * Access: AUTH routes need a logged-in user (others are sent to /login), GUEST routes (login, register)
 * are only for visitors (logged-in users are sent to /products).
 */
final class Router
{
    public const AUTH = 'auth';
    public const GUEST = 'guest';

    /** @var array<string, array<string, array{0: class-string, 1: string, 2: string}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, string $controller, string $action, string $access = self::AUTH): void
    {
        $this->routes['GET'][$path] = [$controller, $action, $access];
    }

    public function post(string $path, string $controller, string $action, string $access = self::AUTH): void
    {
        $this->routes['POST'][$path] = [$controller, $action, $access];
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
            View::render('errors/error', [
                'pageTitle' => $status === 405 ? 'Method not allowed' : 'Page not found',
                'message'   => $status === 405 ? 'This page cannot be opened that way.' : 'The page you asked for does not exist.',
            ]);
            return;
        }
        if ($method === 'POST' && $_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            http_response_code(413);   // body larger than post_max_size: PHP discarded every field
            View::render('errors/error', [
                'pageTitle' => 'Upload too large',
                'message'   => 'The request was too large (images may be at most 2 MB). Go back and choose a smaller file.',
            ]);
            return;
        }
        if ($method === 'POST' && !Csrf::validate(Csrf::fromRequest())) {
            http_response_code(403);
            View::render('errors/error', [
                'pageTitle' => '403 Forbidden',
                'message'   => 'The security token (CSRF) is missing or invalid. Go back, reload the page and try again.',
            ]);
            return;
        }
        [$controller, $action, $access] = $handler;
        if ($access === self::AUTH && !Auth::check()) {
            flash('error', 'Please log in to continue.');
            self::redirect('/login');
        }
        if ($access === self::GUEST && Auth::check()) {
            self::redirect('/products');
        }
        (new $controller())->$action();
    }

    private static function redirect(string $route): never
    {
        header('Location: ' . url($route));
        exit;
    }
}
