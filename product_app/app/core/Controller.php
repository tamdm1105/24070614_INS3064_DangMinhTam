<?php
declare(strict_types=1);

namespace App\Core;

/** Base class for controllers: rendering, redirects, CSRF check and id parsing. */
abstract class Controller
{
    protected function view(string $view, array $data = []): void
    {
        View::render($view, $data);
    }

    protected function redirect(string $route = '/', array $params = []): never
    {
        header('Location: ' . url($route, $params));
        exit;
    }

    /** Rejects POSTs whose token doesn't match the session (cross-site form submits). */
    protected function requireCsrf(): void
    {
        if (!csrf_valid()) {
            flash('error', 'Your form expired. Please try again.');
            $this->redirect(Auth::check() ? '/' : '/login');
        }
    }

    /** Positive integer id from the query string (INPUT_GET) or form (INPUT_POST); null if missing/invalid. */
    protected function inputId(int $source): ?int
    {
        $id = filter_input($source, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return is_int($id) ? $id : null;
    }

    protected function notFound(string $what = 'Page'): void
    {
        http_response_code(404);
        $this->view('errors/not_found', ['pageTitle' => "$what not found", 'message' => 'No ' . strtolower($what) . ' matches this link.']);
    }
}
